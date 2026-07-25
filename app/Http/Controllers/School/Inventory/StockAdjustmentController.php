<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryStockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        $items = InventoryItem::active()->orderBy('name')->get();
        $adjustments = InventoryStockAdjustment::with(['item', 'adjustedBy'])->latest()->get();
        $reasons = InventoryStockAdjustment::REASONS;

        return view('school.inventory.adjustments.index', compact('items', 'adjustments', 'reasons'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'direction'         => 'required|in:add,deduct',
            'quantity'          => 'required|integer|min:1',
            'reason'            => 'required|in:' . implode(',', InventoryStockAdjustment::REASONS),
            'notes'             => 'nullable|string|max:500',
        ]);

        $change = $validated['direction'] === 'deduct'
            ? -$validated['quantity']
            : $validated['quantity'];

        try {
            DB::beginTransaction();

            $item = InventoryItem::findOrFail($validated['inventory_item_id']);

            if ($item->stock_quantity + $change < 0) {
                DB::rollBack();
                return back()->withInput()->with('error', 'This adjustment would make stock negative. Current stock: ' . $item->stock_quantity . ' ' . $item->unit . '.');
            }

            InventoryStockAdjustment::create([
                'inventory_item_id' => $item->id,
                'quantity_change'   => $change,
                'reason'            => $validated['reason'],
                'notes'             => $validated['notes'] ?? null,
                'adjusted_by'       => auth()->id(),
            ]);

            $item->increment('stock_quantity', $change);

            DB::commit();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'The selected item could not be found.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inventory: Failed to record stock adjustment.', ['error' => $e->getMessage(), 'data' => $validated]);
            return back()->withInput()->with('error', 'Failed to record adjustment. Please try again.');
        }

        return back()->with('success', 'Stock adjustment recorded successfully.');
    }

    public function destroy(InventoryStockAdjustment $adjustment)
    {
        try {
            DB::beginTransaction();

            $item = $adjustment->item;

            // Reverse the original change before deleting.
            if ($item) {
                if ($item->stock_quantity - $adjustment->quantity_change < 0) {
                    DB::rollBack();
                    return back()->with('error', 'Cannot reverse this adjustment — it would make stock negative.');
                }
                $item->decrement('stock_quantity', $adjustment->quantity_change);
            }

            $adjustment->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inventory: Failed to delete stock adjustment.', ['id' => $adjustment->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete adjustment. Please try again.');
        }

        return back()->with('success', 'Adjustment reversed and deleted.');
    }
}
