<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryStockAdd;
use App\Models\InventorySupplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockController extends Controller
{
    public function create()
    {
        $items = InventoryItem::active()->orderBy('name')->get();
        $suppliers = InventorySupplier::active()->orderBy('name')->get();
        return view('school.inventory.stock.create', compact('items', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'inventory_supplier_id' => 'nullable|exists:inventory_suppliers,id',
            'quantity' => 'required|integer|min:1',
            'date' => 'required|date',
            'cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // 1. Log the stock addition
            InventoryStockAdd::create($validated);

            // 2. Increment the stock quantity in the main items table
            $item = InventoryItem::findOrFail($validated['inventory_item_id']);
            $item->increment('stock_quantity', $validated['quantity']);

            DB::commit();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'The selected item could not be found.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inventory: Failed to add stock.', ['error' => $e->getMessage(), 'data' => $validated]);
            return back()->withInput()->with('error', 'Failed to add stock. Please try again.');
        }

        return redirect()->route('school.inventory.items.index')->with('success', 'Stock added successfully.');
    }
}