<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySupplier;
use App\Services\SequentialNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        $orders = InventoryPurchaseOrder::with('supplier')->withCount('items')->latest()->get();

        return view('school.inventory.purchase-orders.index', compact('orders'));
    }

    public function create()
    {
        $suppliers = InventorySupplier::active()->orderBy('name')->get(['id', 'name']);
        $items = InventoryItem::active()->orderBy('name')->get(['id', 'name', 'sku', 'unit', 'unit_price']);

        return view('school.inventory.purchase-orders.create', compact('suppliers', 'items'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePo($request);

        try {
            $order = DB::transaction(function () use ($validated, $request) {
                [$lines, $subTotal, $taxTotal] = $this->buildLines($validated['items']);

                $poNumber = app(SequentialNumberService::class)
                    ->generate($request->user()->school, 'PO', InventoryPurchaseOrder::class, 'po_number');

                $order = InventoryPurchaseOrder::create([
                    'po_number'              => $poNumber,
                    'inventory_supplier_id'  => $validated['inventory_supplier_id'],
                    'status'                 => 'draft',
                    'order_date'             => $validated['order_date'],
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                    'sub_total'              => $subTotal,
                    'tax_amount'             => $taxTotal,
                    'total_amount'           => round($subTotal + $taxTotal, 2),
                    'terms'                  => $validated['terms'] ?? null,
                    'notes'                  => $validated['notes'] ?? null,
                    'created_by'             => auth()->id(),
                ]);

                foreach ($lines as $line) {
                    $order->items()->create($line);
                }

                return $order;
            });
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to create purchase order.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to create purchase order. Please try again.');
        }

        return redirect()->route('school.inventory.purchase-orders.show', $order)->with('success', 'Purchase Order ' . $order->po_number . ' created.');
    }

    public function show(InventoryPurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['items.item', 'supplier', 'createdBy', 'approvedBy', 'grns.receivedBy', 'payments']);

        return view('school.inventory.purchase-orders.show', compact('purchaseOrder'));
    }

    public function edit(InventoryPurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->isEditable()) {
            return redirect()->route('school.inventory.purchase-orders.show', $purchaseOrder)
                ->with('error', 'Only draft purchase orders can be edited.');
        }

        $purchaseOrder->load('items');
        $suppliers = InventorySupplier::active()->orderBy('name')->get(['id', 'name']);
        $items = InventoryItem::active()->orderBy('name')->get(['id', 'name', 'sku', 'unit', 'unit_price']);

        return view('school.inventory.purchase-orders.edit', compact('purchaseOrder', 'suppliers', 'items'));
    }

    public function update(Request $request, InventoryPurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->isEditable()) {
            return redirect()->route('school.inventory.purchase-orders.show', $purchaseOrder)
                ->with('error', 'Only draft purchase orders can be edited.');
        }

        $validated = $this->validatePo($request);

        try {
            DB::transaction(function () use ($validated, $purchaseOrder) {
                [$lines, $subTotal, $taxTotal] = $this->buildLines($validated['items']);

                $purchaseOrder->update([
                    'inventory_supplier_id'  => $validated['inventory_supplier_id'],
                    'order_date'             => $validated['order_date'],
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                    'sub_total'              => $subTotal,
                    'tax_amount'             => $taxTotal,
                    'total_amount'           => round($subTotal + $taxTotal, 2),
                    'terms'                  => $validated['terms'] ?? null,
                    'notes'                  => $validated['notes'] ?? null,
                ]);

                $purchaseOrder->items()->delete();
                foreach ($lines as $line) {
                    $purchaseOrder->items()->create($line);
                }
            });
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to update purchase order.', ['id' => $purchaseOrder->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update purchase order. Please try again.');
        }

        return redirect()->route('school.inventory.purchase-orders.show', $purchaseOrder)->with('success', 'Purchase Order updated.');
    }

    public function approve(InventoryPurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Only draft purchase orders can be approved.');
        }
        if ($purchaseOrder->items()->count() === 0) {
            return back()->with('error', 'Cannot approve a purchase order with no line items.');
        }

        $purchaseOrder->update([
            'status'      => 'sent',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Purchase Order approved and marked as sent.');
    }

    public function cancel(InventoryPurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->items()->where('quantity_received', '>', 0)->exists()) {
            return back()->with('error', 'Cannot cancel — goods have already been received against this PO.');
        }
        if ($purchaseOrder->status === 'received') {
            return back()->with('error', 'A fully received purchase order cannot be cancelled.');
        }

        $purchaseOrder->update(['status' => 'cancelled']);

        return back()->with('success', 'Purchase Order cancelled.');
    }

    public function destroy(InventoryPurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->grns()->exists()) {
            return back()->with('error', 'Cannot delete — this PO has goods receipts. Cancel it instead.');
        }
        if (!in_array($purchaseOrder->status, ['draft', 'cancelled'], true)) {
            return back()->with('error', 'Only draft or cancelled purchase orders can be deleted.');
        }

        try {
            $purchaseOrder->delete();
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to delete purchase order.', ['id' => $purchaseOrder->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete purchase order.');
        }

        return redirect()->route('school.inventory.purchase-orders.index')->with('success', 'Purchase Order deleted.');
    }

    private function validatePo(Request $request): array
    {
        return $request->validate([
            'inventory_supplier_id'    => 'required|exists:inventory_suppliers,id',
            'order_date'               => 'required|date',
            'expected_delivery_date'   => 'nullable|date|after_or_equal:order_date',
            'terms'                    => 'nullable|string|max:2000',
            'notes'                    => 'nullable|string|max:2000',
            'items'                    => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity_ordered' => 'required|integer|min:1',
            'items.*.unit_cost'        => 'required|numeric|min:0',
            'items.*.tax_rate'         => 'nullable|numeric|min:0|max:100',
        ]);
    }

    /**
     * Build normalized line rows and running totals.
     *
     * @return array{0: array<int, array>, 1: float, 2: float}
     */
    private function buildLines(array $items): array
    {
        $lines = [];
        $subTotal = 0.0;
        $taxTotal = 0.0;

        // Resolve names once.
        $itemNames = InventoryItem::whereIn('id', collect($items)->pluck('inventory_item_id'))
            ->pluck('name', 'id');

        foreach ($items as $row) {
            $qty = (int) $row['quantity_ordered'];
            $cost = round((float) $row['unit_cost'], 2);
            $rate = round((float) ($row['tax_rate'] ?? 0), 2);

            $lineSub = $cost * $qty;
            $lineTax = round($lineSub * $rate / 100, 2);

            $subTotal += $lineSub;
            $taxTotal += $lineTax;

            $lines[] = [
                'inventory_item_id' => $row['inventory_item_id'],
                'item_name'         => $itemNames[$row['inventory_item_id']] ?? 'Item',
                'quantity_ordered'  => $qty,
                'quantity_received' => 0,
                'unit_cost'         => $cost,
                'tax_rate'          => $rate,
                'tax_amount'        => $lineTax,
                'line_total'        => round($lineSub + $lineTax, 2),
            ];
        }

        return [$lines, round($subTotal, 2), round($taxTotal, 2)];
    }
}
