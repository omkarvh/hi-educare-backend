<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAudit;
use App\Models\AssetCategory;
use App\Services\Asset\AssetException;
use App\Services\Asset\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AssetAuditController extends Controller
{
    public function __construct(private readonly AuditService $service)
    {
    }

    public function index()
    {
        $audits = AssetAudit::with('conductedBy')->withCount('lines')->latest('id')->paginate(20);

        return view('school.asset.audits.index', compact('audits'));
    }

    public function create()
    {
        $categories = AssetCategory::orderBy('name')->get(['id', 'name']);
        $locations  = Asset::whereNotNull('location')->where('location', '!=', '')
            ->distinct()->orderBy('location')->pluck('location');

        return view('school.asset.audits.create', compact('categories', 'locations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'             => 'required|string|max:255',
            'scope'             => ['required', Rule::in(['all', 'category', 'location'])],
            'asset_category_id' => 'nullable|required_if:scope,category|integer',
            'location'          => 'nullable|required_if:scope,location|string|max:255',
            'notes'             => 'nullable|string|max:1000',
        ]);

        try {
            $audit = $this->service->create($data);

            if ($audit->lines()->count() === 0) {
                $audit->delete();

                return back()->with('error', 'No assets matched that scope — nothing to audit.');
            }

            return redirect()->route('school.assets.audits.show', $audit)
                ->with('success', 'Audit session started with ' . $audit->lines()->count() . ' asset(s).');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to start audit.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to start audit. Please try again.');
        }
    }

    public function show(AssetAudit $audit)
    {
        $audit->load(['lines.asset', 'conductedBy']);
        $summary = $audit->resultSummary();

        return view('school.asset.audits.show', compact('audit', 'summary'));
    }

    public function verify(Request $request, AssetAudit $audit)
    {
        $results = $request->input('results', []);
        if (! is_array($results)) {
            $results = [];
        }
        // Cast line-id keys to int for the service.
        $clean = [];
        foreach ($results as $lineId => $row) {
            $clean[(int) $lineId] = [
                'result'         => $row['result'] ?? 'pending',
                'found_location' => $row['found_location'] ?? null,
                'remark'         => $row['remark'] ?? null,
            ];
        }

        try {
            $count = $this->service->recordResults($audit, $clean);

            return back()->with('success', "Saved {$count} verification result(s).");
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to save audit results.', ['id' => $audit->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to save results. Please try again.');
        }
    }

    public function complete(AssetAudit $audit)
    {
        try {
            $this->service->complete($audit);

            return redirect()->route('school.assets.audits.show', $audit)
                ->with('success', 'Audit completed and findings reconciled.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to complete audit.', ['id' => $audit->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to complete audit. Please try again.');
        }
    }
}
