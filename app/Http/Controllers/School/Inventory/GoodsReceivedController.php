<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryGoodsReceivedNote;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryPurchaseOrderItem;
use App\Services\SequentialNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GoodsReceivedController extends Controller
{
    public function index()
    {
        $grns = InventoryGoodsReceivedNote::with(['purchaseOrder.supplier', 'receivedBy'])
            ->withCount('items')
            ->latest()
            ->get();

        return view('school.inventory.goods-received.index', compact('grns'));
    }

    public function create(InventoryPurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->isReceivable()) {
            return redirect()->route('school.inventory.purchase-orders.show', $purchaseOrder)
                ->with('error', 'This purchase order is not open for receiving. It must be approved and not fully received.');
        }

        $purchaseOrder->load(['items.item', 'supplier']);

        return view('school.inventory.goods-received.create', compact('purchaseOrder'));
    }

    public function store(Request $request, InventoryPurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->isReceivable()) {
            return redirect()->route('school.inventory.purchase-orders.show', $purchaseOrder)
                ->with('error', 'This purchase order is not open for receiving.');
        }

        $validated = $request->validate([
            'received_date'              => 'required|date',
            'remarks'                    => 'nullable|string|max:1000',
            'lines'                      => 'required|array|min:1',
            'lines.*.po_item_id'         => 'required|integer',
            'lines.*.quantity_received'  => 'nullable|integer|min:0',
            'lines.*.quantity_rejected'  => 'nullable|integer|min:0',
            'lines.*.rejection_reason'   => 'nullable|string|max:255',
        ]);

        try {
            $grn = DB::transaction(function () use ($validated, $purchaseOrder, $request) {
                $poItems = $purchaseOrder->items()->lockForUpdate()->get()->keyBy('id');
                $anyReceived = false;

                $grn = InventoryGoodsReceivedNote::create([
                    'grn_number'                  => app(SequentialNumberService::class)
                        ->generate($request->user()->school, 'GRN', InventoryGoodsReceivedNote::class, 'grn_number'),
                    'inventory_purchase_order_id' => $purchaseOrder->id,
                    'received_date'               => $validated['received_date'],
                    'remarks'                     => $validated['remarks'] ?? null,
                    'received_by'                 => auth()->id(),
                ]);

                foreach ($validated['lines'] as $line) {
                    /** @var InventoryPurchaseOrderItem|null $poItem */
                    $poItem = $poItems->get((int) $line['po_item_id']);
                    if (!$poItem) {
                        continue;
                    }

                    $qty = (int) ($line['quantity_received'] ?? 0);
                    $rejected = (int) ($line['quantity_rejected'] ?? 0);

                    if ($qty <= 0 && $rejected <= 0) {
                        continue;
                    }

                    $outstanding = $poItem->outstandingQuantity();
                    if ($qty > $outstanding) {
                        throw new \RuntimeException("Cannot receive {$qty} of \"{$poItem->item_name}\"; only {$outstanding} outstanding.");
                    }

                    $grn->items()->create([
                        'inventory_item_id'                => $poItem->inventory_item_id,
                        'inventory_purchase_order_item_id' => $poItem->id,
                        'item_name'                        => $poItem->item_name,
                        'quantity_received'                => $qty,
                        'quantity_rejected'                => $rejected,
                        'rejection_reason'                 => $line['rejection_reason'] ?? null,
                    ]);

                    if ($qty > 0) {
                        $anyReceived = true;
                        $poItem->increment('quantity_received', $qty);

                        if ($item = $poItem->item) {
                            // Increase stock and refresh purchase cost to the latest PO cost.
                            $item->increment('stock_quantity', $qty);
                            $item->update(['unit_price' => $poItem->unit_cost]);
                        }
                    }
                }

                if (!$anyReceived) {
                    throw new \RuntimeException('Enter a received quantity for at least one line.');
                }

                $purchaseOrder->refresh()->refreshReceiptStatus();

                return $grn;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to record GRN.', ['po_id' => $purchaseOrder->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to record goods receipt. Please try again.');
        }

        return redirect()->route('school.inventory.grns.show', $grn)->with('success', 'Goods received — ' . $grn->grn_number . '. Stock updated.');
    }

    public function show(InventoryGoodsReceivedNote $grn)
    {
        $grn->load(['items.item', 'purchaseOrder.supplier', 'receivedBy']);

        return view('school.inventory.goods-received.show', compact('grn'));
    }
}
