<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ItemCategoryController extends Controller
{
    public function index()
    {
        // withCount keeps the item tally in the list to a single query.
        $categories = InventoryItemCategory::withCount('items')->latest()->get();
        return view('school.inventory.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:consumable,saleable',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:100',
        ]);

        try {
            InventoryItemCategory::create($validated);
            return back()->with('success', 'Category created successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to create category.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to create category. Please try again.');
        }
    }

    public function update(Request $request, InventoryItemCategory $category)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:consumable,saleable',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:100',
        ]);

        try {
            $category->update($validated);
            return back()->with('success', 'Category updated successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to update category.', ['id' => $category->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update category. Please try again.');
        }
    }

    public function destroy(InventoryItemCategory $category)
    {
        // Check if any items are assigned to this category
        $itemCount = $category->items()->count();
        if ($itemCount > 0) {
            return back()->with('error', "Cannot delete this category. It has {$itemCount} item(s) assigned to it. Please reassign them first.");
        }

        try {
            $category->delete();
            return back()->with('success', 'Category deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to delete category.', ['id' => $category->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete category. Please try again.');
        }
    }
}