<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\InventorySupplier;
use App\Services\Asset\AssetMovementRecorder;
use App\Services\Asset\AssetTagService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function __construct(
        private readonly AssetTagService $tags,
        private readonly AssetMovementRecorder $movements,
    ) {
    }

    public function index(Request $request)
    {
        $query = Asset::with('category');

        if ($request->filled('category')) {
            $query->where('asset_category_id', $request->category);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }
        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('asset_tag', 'like', "%{$term}%")
                    ->orWhere('serial_number', 'like', "%{$term}%");
            });
        }

        $assets     = $query->latest()->paginate(25)->withQueryString();
        $categories = AssetCategory::orderBy('name')->get();

        return view('school.asset.assets.index', compact('assets', 'categories'));
    }

    public function create()
    {
        return view('school.asset.assets.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validateAsset($request);

        try {
            $asset = DB::transaction(function () use ($request, $validated) {
                $validated = $this->resolveDepreciationDefaults($validated);
                $validated = $this->applyUploads($request, $validated);

                // Opening book value baseline (no depreciation has run yet).
                $validated['current_book_value'] = $validated['opening_book_value']
                    ?? ($validated['purchase_cost'] ?? 0);
                $validated['created_by'] = Auth::id();

                /** @var Asset $asset */
                $asset = Asset::create($validated);

                // Auto-generate a tag when none was supplied.
                if (empty($asset->asset_tag)) {
                    $asset->asset_tag = $this->tags->generate($asset);
                    $asset->save();
                }

                // Seed the lifecycle ledger.
                $this->movements->record($asset, 'registered', [
                    'to_location' => $asset->location,
                    'remarks'     => 'Asset registered.',
                ]);

                return $asset;
            });

            return redirect()
                ->route('school.assets.assets.show', $asset)
                ->with('success', "Asset registered successfully. Tag: {$asset->asset_tag}");
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to register asset.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to register asset. Please try again.');
        }
    }

    public function show(Asset $asset)
    {
        $asset->load(['category', 'supplier', 'creator', 'movements.mover', 'currentAssignment']);
        $asset->loadMissing(['maintenances' => fn ($q) => $q->limit(5)]);

        return view('school.asset.assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        return view('school.asset.assets.edit', array_merge(['asset' => $asset], $this->formData()));
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $this->validateAsset($request, $asset->id);

        try {
            DB::transaction(function () use ($request, $validated, $asset) {
                $validated = $this->resolveDepreciationDefaults($validated);
                $validated = $this->applyUploads($request, $validated, $asset);

                $previousLocation = $asset->location;

                // Keep book value in step with cost only while depreciation hasn't started.
                if (is_null($asset->last_depreciated_on)) {
                    $validated['current_book_value'] = $validated['opening_book_value']
                        ?? ($validated['purchase_cost'] ?? 0);
                }

                $asset->update($validated);

                // Log a physical move when the location changed.
                if (array_key_exists('location', $validated) && $previousLocation !== $asset->location) {
                    $this->movements->record($asset, 'location_change', [
                        'from_location' => $previousLocation,
                        'to_location'   => $asset->location,
                        'remarks'       => 'Location updated.',
                    ]);
                }
            });

            return redirect()
                ->route('school.assets.assets.show', $asset)
                ->with('success', 'Asset updated successfully.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to update asset.', ['id' => $asset->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to update asset. Please try again.');
        }
    }

    public function destroy(Asset $asset)
    {
        // Disposed/retired/lost assets are part of the permanent record — they are
        // never deleted; their lifecycle is managed via status (Phase 5).
        if ($asset->is_locked) {
            return back()->with('error', 'This asset is ' . $asset->status_label . ' and cannot be deleted. Use the disposal workflow instead.');
        }

        try {
            $asset->delete(); // soft delete — recoverable for audit

            return redirect()
                ->route('school.assets.assets.index')
                ->with('success', 'Asset deleted successfully.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to delete asset.', ['id' => $asset->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to delete asset. Please try again.');
        }
    }

    // --- Helpers -------------------------------------------------------------

    private function formData(): array
    {
        return [
            'categories'   => AssetCategory::active()->orderBy('name')->get(),
            'suppliers'    => InventorySupplier::orderBy('name')->get(),
            'statuses'     => config('asset.statuses'),
            'conditions'   => config('asset.conditions'),
            'methods'      => config('asset.depreciation_methods'),
            'fundingTypes' => config('asset.funding_sources'),
        ];
    }

    private function validateAsset(Request $request, ?int $ignoreId = null): array
    {
        $schoolId = Auth::user()->school_id;
        $scoped   = fn (string $table) => fn ($q) => $q->where('school_id', $schoolId);

        return $request->validate([
            'asset_category_id'  => ['nullable', Rule::exists('asset_categories', 'id')->where($scoped('asset_categories'))],
            'asset_tag'          => [
                'nullable', 'string', 'max:100',
                Rule::unique('assets', 'asset_tag')->where($scoped('assets'))->ignore($ignoreId),
            ],
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string|max:2000',
            'brand'              => 'nullable|string|max:255',
            'model_number'       => 'nullable|string|max:255',
            'serial_number'      => 'nullable|string|max:255',
            'quantity'           => 'required|integer|min:1',
            'status'             => ['required', Rule::in(array_keys(config('asset.statuses')))],
            'condition'          => ['required', Rule::in(array_keys(config('asset.conditions')))],
            'location'           => 'nullable|string|max:255',

            'supplier_id'        => ['nullable', Rule::exists('inventory_suppliers', 'id')->where($scoped('inventory_suppliers'))],
            'purchase_date'      => 'nullable|date',
            'purchase_cost'      => 'nullable|numeric|min:0|max:99999999999',
            'invoice_number'     => 'nullable|string|max:255',
            'funding_source'     => ['nullable', Rule::in(array_keys(config('asset.funding_sources')))],

            'depreciation_method'     => ['required', Rule::in(array_keys(config('asset.depreciation_methods')))],
            'depreciation_start_date' => 'nullable|date',
            'useful_life_months'      => 'nullable|integer|min:1|max:1200',
            'salvage_value'           => 'nullable|numeric|min:0|max:99999999999',
            'depreciation_rate'       => 'nullable|numeric|min:0|max:100',
            'opening_book_value'      => 'nullable|numeric|min:0|max:99999999999',

            'warranty_provider'       => 'nullable|string|max:255',
            'warranty_expiry_date'    => 'nullable|date',
            'is_insured'              => 'nullable|boolean',
            'insurance_provider'      => 'nullable|string|max:255',
            'insurance_policy_number' => 'nullable|string|max:255',
            'insurance_expiry_date'   => 'nullable|date',

            'image'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'warranty_document' => 'nullable|mimes:pdf,jpg,jpeg,png|max:4096',
            'purchase_document' => 'nullable|mimes:pdf,jpg,jpeg,png|max:4096',
            'notes'             => 'nullable|string|max:2000',
        ]);
    }

    /** Fall back to the category's depreciation defaults when fields are blank. */
    private function resolveDepreciationDefaults(array $data): array
    {
        if (empty($data['asset_category_id'])) {
            return $data;
        }

        $category = AssetCategory::find($data['asset_category_id']);
        if (! $category) {
            return $data;
        }

        if (($data['depreciation_method'] ?? 'none') === 'none' && $category->default_depreciation_method !== 'none') {
            $data['depreciation_method'] = $category->default_depreciation_method;
        }
        $data['useful_life_months'] ??= $category->default_useful_life_months;
        $data['depreciation_rate']  ??= $category->default_depreciation_rate;

        // Derive salvage from the category percentage when not given explicitly.
        if (empty($data['salvage_value']) && $category->default_salvage_value_pct && ! empty($data['purchase_cost'])) {
            $data['salvage_value'] = round($data['purchase_cost'] * ($category->default_salvage_value_pct / 100), 2);
        }

        // Default the depreciation clock to the purchase date.
        if (($data['depreciation_method'] ?? 'none') !== 'none' && empty($data['depreciation_start_date'])) {
            $data['depreciation_start_date'] = $data['purchase_date'] ?? null;
        }

        return $data;
    }

    /** Store any uploaded files, deleting replaced ones. */
    private function applyUploads(Request $request, array $data, ?Asset $asset = null): array
    {
        foreach (['image' => 'assets/images', 'warranty_document' => 'assets/warranty', 'purchase_document' => 'assets/purchase'] as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($asset && $asset->{$field}) {
                    Storage::disk('public')->delete($asset->{$field});
                }
                $data[$field] = $request->file($field)->store($dir, 'public');
            }
        }

        return $data;
    }
}
