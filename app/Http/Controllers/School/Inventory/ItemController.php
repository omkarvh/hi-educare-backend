<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = InventoryItem::with('category');

        if ($request->filled('category')) {
            $query->where('inventory_item_category_id', $request->category);
        }
        if ($request->filled('type')) {
            $query->where('item_type', $request->type);
        }
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->lowStock();
            } elseif ($request->stock_status === 'out') {
                $query->where('stock_quantity', '<=', 0);
            } elseif ($request->stock_status === 'expired') {
                $query->expired();
            }
        }

        $items = $query->latest()->get();
        $categories = InventoryItemCategory::orderBy('name')->get();

        return view('school.inventory.items.index', compact('items', 'categories'));
    }

    public function create()
    {
        $categories = InventoryItemCategory::orderBy('name')->get();
        $units = config('inventory.units', []);

        return view('school.inventory.items.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateItem($request);

        try {
            $validated['unit'] = $this->resolveUnit($request);

            if ($request->hasFile('image')) {
                $validated['image'] = $request->file('image')->store('inventory/items', 'public');
            }

            $item = InventoryItem::create($validated);

            // Auto-generate a SKU when none was supplied.
            if (empty($item->sku)) {
                $item->sku = 'INV' . str_pad((string) $item->id, 5, '0', STR_PAD_LEFT);
                $item->save();
            }

            return redirect()->route('school.inventory.items.index')->with('success', 'Item created successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to create item.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to create item. Please try again.');
        }
    }

    public function edit(InventoryItem $item)
    {
        $categories = InventoryItemCategory::orderBy('name')->get();
        $units = config('inventory.units', []);

        return view('school.inventory.items.edit', compact('item', 'categories', 'units'));
    }

    public function update(Request $request, InventoryItem $item)
    {
        $validated = $this->validateItem($request, $item->id);

        try {
            $validated['unit'] = $this->resolveUnit($request);

            // Stock quantity is only an opening balance set at creation time;
            // subsequent changes flow through Add Stock / Adjustments.
            unset($validated['stock_quantity']);

            if ($request->hasFile('image')) {
                if ($item->image) {
                    Storage::disk('public')->delete($item->image);
                }
                $validated['image'] = $request->file('image')->store('inventory/items', 'public');
            }

            $item->update($validated);

            return redirect()->route('school.inventory.items.index')->with('success', 'Item updated successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to update item.', ['id' => $item->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update item. Please try again.');
        }
    }

    public function destroy(InventoryItem $item)
    {
        // Prevent deletion if item has pending (issued) records
        $pendingIssues = $item->issues()->where('status', 'issued')->count();
        if ($pendingIssues > 0) {
            return back()->with('error', "Cannot delete this item. It has {$pendingIssues} pending issue(s). Please return them first.");
        }

        try {
            if ($item->image) {
                Storage::disk('public')->delete($item->image);
            }
            $item->delete();
            return back()->with('success', 'Item deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to delete item.', ['id' => $item->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete item. Please try again.');
        }
    }

    /**
     * Shared validation rules for store/update.
     */
    private function validateItem(Request $request, ?int $ignoreId = null): array
    {
        $schoolId = auth()->user()->school_id;

        return $request->validate([
            'name'                       => 'required|string|max:255',
            'inventory_item_category_id' => 'nullable|exists:inventory_item_categories,id',
            'sku'                        => [
                'nullable', 'string', 'max:100',
                Rule::unique('inventory_items', 'sku')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($ignoreId),
            ],
            'item_type'                  => 'required|in:consumable,saleable',
            'unit'                       => 'required|string|max:50',
            'unit_other'                 => 'nullable|string|max:50',
            'unit_price'                 => 'nullable|numeric|min:0',
            'selling_price'              => 'nullable|numeric|min:0',
            'stock_quantity'             => 'nullable|integer|min:0',
            'minimum_stock_level'        => 'nullable|integer|min:0',
            'expiry_date'                => 'nullable|date',
            'location'                   => 'nullable|string|max:255',
            'barcode'                    => 'nullable|string|max:100',
            'image'                      => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'description'                => 'nullable|string',
            'is_active'                  => 'nullable|boolean',
        ]);
    }

    /**
     * Resolve the chosen unit, allowing a free-text "Other" value.
     */
    private function resolveUnit(Request $request): string
    {
        if ($request->input('unit') === '__other__' && $request->filled('unit_other')) {
            return trim($request->input('unit_other'));
        }

        return $request->input('unit', 'pcs');
    }
}
