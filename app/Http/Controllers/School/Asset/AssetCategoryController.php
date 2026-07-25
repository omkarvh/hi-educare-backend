<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\AssetCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AssetCategoryController extends Controller
{
    public function index()
    {
        $categories = AssetCategory::withCount('assets')->latest()->get();

        return view('school.asset.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);

        try {
            AssetCategory::create($validated);

            return back()->with('success', 'Category created successfully.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to create category.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to create category. Please try again.');
        }
    }

    public function update(Request $request, AssetCategory $category)
    {
        $validated = $this->validateCategory($request, $category->id);

        try {
            $category->update($validated);

            return back()->with('success', 'Category updated successfully.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to update category.', ['id' => $category->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to update category. Please try again.');
        }
    }

    public function destroy(AssetCategory $category)
    {
        $assetCount = $category->assets()->count();
        if ($assetCount > 0) {
            return back()->with('error', "Cannot delete this category. It has {$assetCount} asset(s) assigned to it. Please reassign them first.");
        }

        try {
            $category->delete();

            return back()->with('success', 'Category deleted successfully.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to delete category.', ['id' => $category->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to delete category. Please try again.');
        }
    }

    private function validateCategory(Request $request, ?int $ignoreId = null): array
    {
        $schoolId = Auth::user()->school_id;

        return $request->validate([
            'name'                        => 'required|string|max:255',
            'code'                        => [
                'nullable', 'string', 'max:50',
                Rule::unique('asset_categories', 'code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($ignoreId),
            ],
            'description'                 => 'nullable|string|max:1000',
            'default_depreciation_method' => ['required', Rule::in(array_keys(config('asset.depreciation_methods')))],
            'default_useful_life_months'  => 'nullable|integer|min:1|max:1200',
            'default_salvage_value_pct'   => 'nullable|numeric|min:0|max:100',
            'default_depreciation_rate'   => 'nullable|numeric|min:0|max:100',
            'is_active'                   => 'nullable|boolean',
        ]);
    }
}
