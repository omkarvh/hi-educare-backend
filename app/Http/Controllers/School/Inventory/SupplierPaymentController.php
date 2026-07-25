<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySupplier;
use App\Models\InventorySupplierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupplierPaymentController extends Controller
{
    public function index()
    {
        $payments = InventorySupplierPayment::with(['supplier', 'purchaseOrder', 'createdBy'])->latest()->get();
        $suppliers = InventorySupplier::active()->orderBy('name')->get(['id', 'name']);
        $purchaseOrders = InventoryPurchaseOrder::with('supplier')
            ->whereIn('status', ['sent', 'partially_received', 'received'])
            ->latest()
            ->get(['id', 'po_number', 'inventory_supplier_id', 'total_amount']);
        $modes = InventorySupplierPayment::PAYMENT_MODES;

        return view('school.inventory.supplier-payments.index', compact('payments', 'suppliers', 'purchaseOrders', 'modes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_supplier_id'       => 'required|exists:inventory_suppliers,id',
            'inventory_purchase_order_id' => 'nullable|exists:inventory_purchase_orders,id',
            'amount'                      => 'required|numeric|min:0.01',
            'payment_mode'                => 'required|in:' . implode(',', InventorySupplierPayment::PAYMENT_MODES),
            'reference_number'            => 'nullable|string|max:255',
            'payment_date'                => 'required|date',
            'notes'                       => 'nullable|string|max:1000',
        ]);

        // If a PO is chosen, ensure it belongs to the selected supplier.
        if (!empty($validated['inventory_purchase_order_id'])) {
            $po = InventoryPurchaseOrder::find($validated['inventory_purchase_order_id']);
            if (!$po || $po->inventory_supplier_id != $validated['inventory_supplier_id']) {
                return back()->withInput()->with('error', 'The selected purchase order does not belong to that supplier.');
            }
        }

        try {
            InventorySupplierPayment::create($validated + ['created_by' => auth()->id()]);
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to record supplier payment.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to record payment. Please try again.');
        }

        return back()->with('success', 'Supplier payment recorded.');
    }

    public function destroy(InventorySupplierPayment $supplierPayment)
    {
        try {
            $supplierPayment->delete();
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to delete supplier payment.', ['id' => $supplierPayment->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete payment.');
        }

        return back()->with('success', 'Payment deleted.');
    }
}
