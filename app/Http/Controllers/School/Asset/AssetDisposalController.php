<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Services\Asset\AssetDisposalService;
use App\Services\Asset\AssetException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AssetDisposalController extends Controller
{
    public function __construct(private readonly AssetDisposalService $service)
    {
    }

    public function index(Request $request)
    {
        $query = AssetDisposal::with(['asset', 'requestedBy', 'approvedBy']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $disposals = $query->latest('id')->paginate(20)->withQueryString();

        $disposableAssets = Asset::whereNotIn('status', Asset::TERMINAL_STATUSES)
            ->whereDoesntHave('assignments', fn ($q) => $q->where('status', 'active'))
            ->whereDoesntHave('disposals', fn ($q) => $q->whereIn('status', ['pending_approval', 'approved', 'completed']))
            ->orderBy('name')->get(['id', 'name', 'asset_tag']);

        $preselectAsset = $request->filled('asset') ? Asset::find((int) $request->asset) : null;

        return view('school.asset.disposals.index', compact('disposals', 'disposableAssets', 'preselectAsset')
            + ['methods' => AssetDisposal::METHODS]);
    }

    public function store(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $data = $request->validate([
            'asset_id'        => ['required', Rule::exists('assets', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'disposal_method' => ['required', Rule::in(array_keys(AssetDisposal::METHODS))],
            'disposal_date'   => 'required|date',
            'reason'          => 'required|string|max:2000',
            'realised_value'  => 'nullable|numeric|min:0|max:99999999999',
            'recipient'       => 'nullable|string|max:255',
            'document'        => 'nullable|mimes:pdf,jpg,jpeg,png|max:4096',
            'remarks'         => 'nullable|string|max:1000',
        ]);

        try {
            $asset = Asset::findOrFail($data['asset_id']);
            if ($request->hasFile('document')) {
                $data['document'] = $request->file('document')->store('assets/disposal', 'public');
            }
            $this->service->request($asset, $data);

            return back()->with('success', 'Disposal request raised and is pending approval.');
        } catch (AssetException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to raise disposal.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to raise disposal. Please try again.');
        }
    }

    public function approve(AssetDisposal $disposal)
    {
        try {
            $this->service->approve($disposal);

            return back()->with('success', 'Disposal approved and finalised. The asset has been retired.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to approve disposal.', ['id' => $disposal->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to approve disposal. Please try again.');
        }
    }

    public function reject(Request $request, AssetDisposal $disposal)
    {
        $data = $request->validate(['remarks' => 'nullable|string|max:1000']);

        try {
            $this->service->reject($disposal, $data['remarks'] ?? null);

            return back()->with('success', 'Disposal request rejected.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to reject disposal.', ['id' => $disposal->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to reject disposal. Please try again.');
        }
    }
}
