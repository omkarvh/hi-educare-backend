<?php

namespace App\Http\Controllers\School\Inventory\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Inventory\Reports\Concerns\BuildsReportExports;
use App\Models\InventoryGoodsReceivedNote;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySupplier;
use App\Models\InventorySupplierPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ProcurementReportController extends Controller
{
    use BuildsReportExports;

    /*
    |--------------------------------------------------------------------------
    | 16. Purchase Order Report
    |--------------------------------------------------------------------------
    */
    private function poData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventoryPurchaseOrder::query()
            ->with(['supplier', 'items'])
            ->whereBetween('order_date', [$start, $end])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('inventory_supplier_id', $request->supplier_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('order_date')
            ->get();

        return [
            'rows'       => $rows,
            'start'      => $start,
            'end'        => $end,
            'totalValue' => $rows->sum('total_amount'),
        ];
    }

    public function purchaseOrders(Request $request)
    {
        $data = $request->has('filter') ? $this->poData($request) : null;
        return view('school.inventory.reports.purchase_orders', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
            'statuses'  => ['draft', 'sent', 'partially_received', 'received', 'cancelled'],
        ]);
    }

    public function purchaseOrdersPdf(Request $request)
    {
        $data = $this->poData($request);
        return Pdf::loadView('school.inventory.reports.exports.purchase_orders_pdf', compact('data'))
            ->setPaper('a4', 'landscape')
            ->download($this->pdfName('purchase_orders'));
    }

    public function purchaseOrdersExcel(Request $request)
    {
        $data = $this->poData($request);
        return $this->streamCsv(
            $this->csvName('purchase_orders'),
            ['PO Number', 'Supplier', 'Order Date', 'Expected', 'Status', 'Ordered Qty', 'Received Qty', 'Total'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        $r->po_number, $r->supplier->name ?? '—',
                        optional($r->order_date)->format('d M Y'),
                        optional($r->expected_delivery_date)->format('d M Y'),
                        ucwords(str_replace('_', ' ', $r->status)),
                        $r->items->sum('quantity_ordered'),
                        $r->items->sum('quantity_received'),
                        $r->total_amount,
                    ]);
                }
                fputcsv($h, ['', '', '', '', '', '', 'TOTAL', $data['totalValue']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 17. Goods Received (GRN) Report
    |--------------------------------------------------------------------------
    */
    private function grnData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventoryGoodsReceivedNote::query()
            ->with(['purchaseOrder.supplier', 'items', 'receivedBy'])
            ->whereBetween('received_date', [$start, $end])
            ->when($request->filled('supplier_id'), fn ($q) => $q->whereHas('purchaseOrder', fn ($p) => $p->where('inventory_supplier_id', $request->supplier_id)))
            ->orderByDesc('received_date')
            ->get();

        return ['rows' => $rows, 'start' => $start, 'end' => $end];
    }

    public function grns(Request $request)
    {
        $data = $request->has('filter') ? $this->grnData($request) : null;
        return view('school.inventory.reports.grns', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
        ]);
    }

    public function grnsPdf(Request $request)
    {
        $data = $this->grnData($request);
        return Pdf::loadView('school.inventory.reports.exports.grns_pdf', compact('data'))
            ->download($this->pdfName('goods_received'));
    }

    public function grnsExcel(Request $request)
    {
        $data = $this->grnData($request);
        return $this->streamCsv(
            $this->csvName('goods_received'),
            ['GRN Number', 'PO Number', 'Supplier', 'Received Date', 'Qty Received', 'Qty Rejected', 'Received By'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        $r->grn_number, $r->purchaseOrder->po_number ?? '—',
                        $r->purchaseOrder->supplier->name ?? '—',
                        optional($r->received_date)->format('d M Y'),
                        $r->items->sum('quantity_received'),
                        $r->items->sum('quantity_rejected'),
                        $r->receivedBy->name ?? '—',
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 18. Supplier Outstanding / Payables
    |--------------------------------------------------------------------------
    */
    private function outstandingData(Request $request): array
    {
        $pos = InventoryPurchaseOrder::query()
            ->with('supplier')
            ->whereIn('status', ['sent', 'partially_received', 'received'])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('inventory_supplier_id', $request->supplier_id))
            ->get()
            ->map(function ($po) {
                $paid = $po->totalPaid();
                return [
                    'po'       => $po,
                    'total'    => (float) $po->total_amount,
                    'paid'     => $paid,
                    'balance'  => (float) $po->total_amount - $paid,
                ];
            });

        if ($request->boolean('with_balance')) {
            $pos = $pos->filter(fn ($r) => $r['balance'] > 0.001)->values();
        }

        $bySupplier = $pos->groupBy(fn ($r) => $r['po']->supplier->name ?? 'Unknown')
            ->map(fn ($g) => [
                'total'   => $g->sum('total'),
                'paid'    => $g->sum('paid'),
                'balance' => $g->sum('balance'),
                'rows'    => $g,
            ])
            ->sortKeys();

        return [
            'bySupplier'   => $bySupplier,
            'totalValue'   => $pos->sum('total'),
            'totalPaid'    => $pos->sum('paid'),
            'totalBalance' => $pos->sum('balance'),
        ];
    }

    public function outstanding(Request $request)
    {
        $data = $request->has('filter') ? $this->outstandingData($request) : null;
        return view('school.inventory.reports.outstanding', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
        ]);
    }

    public function outstandingPdf(Request $request)
    {
        $data = $this->outstandingData($request);
        return Pdf::loadView('school.inventory.reports.exports.outstanding_pdf', compact('data'))
            ->download($this->pdfName('supplier_outstanding'));
    }

    public function outstandingExcel(Request $request)
    {
        $data = $this->outstandingData($request);
        return $this->streamCsv(
            $this->csvName('supplier_outstanding'),
            ['Supplier', 'PO Number', 'PO Total', 'Paid', 'Balance Due'],
            function ($h) use ($data) {
                foreach ($data['bySupplier'] as $supplier => $g) {
                    foreach ($g['rows'] as $r) {
                        fputcsv($h, [$supplier, $r['po']->po_number, $r['total'], $r['paid'], $r['balance']]);
                    }
                }
                fputcsv($h, ['TOTAL', '', $data['totalValue'], $data['totalPaid'], $data['totalBalance']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 19. Supplier Payment Register
    |--------------------------------------------------------------------------
    */
    private function paymentsData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventorySupplierPayment::query()
            ->with(['supplier', 'purchaseOrder'])
            ->whereBetween('payment_date', [$start, $end])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('inventory_supplier_id', $request->supplier_id))
            ->when($request->filled('payment_mode'), fn ($q) => $q->where('payment_mode', $request->payment_mode))
            ->orderByDesc('payment_date')
            ->get();

        return [
            'rows'  => $rows,
            'start' => $start,
            'end'   => $end,
            'total' => $rows->sum('amount'),
        ];
    }

    public function payments(Request $request)
    {
        $data = $request->has('filter') ? $this->paymentsData($request) : null;
        return view('school.inventory.reports.payments', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
            'modes'     => InventorySupplierPayment::PAYMENT_MODES,
        ]);
    }

    public function paymentsPdf(Request $request)
    {
        $data = $this->paymentsData($request);
        return Pdf::loadView('school.inventory.reports.exports.payments_pdf', compact('data'))
            ->download($this->pdfName('supplier_payments'));
    }

    public function paymentsExcel(Request $request)
    {
        $data = $this->paymentsData($request);
        return $this->streamCsv(
            $this->csvName('supplier_payments'),
            ['Date', 'Supplier', 'PO Number', 'Amount', 'Mode', 'Reference'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        optional($r->payment_date)->format('d M Y'),
                        $r->supplier->name ?? '—',
                        $r->purchaseOrder->po_number ?? '—',
                        $r->amount, ucwords(str_replace('_', ' ', $r->payment_mode)),
                        $r->reference_number,
                    ]);
                }
                fputcsv($h, ['', '', 'TOTAL', $data['total'], '', '']);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 20. Supplier Ledger (per supplier)
    |--------------------------------------------------------------------------
    */
    private function ledgerData(Request $request): array
    {
        $supplier = InventorySupplier::findOrFail($request->supplier_id);
        [$start, $end] = $this->dateWindow($request, '2000-01-01');

        $entries = collect();

        // Purchase orders raise a payable (credit).
        $pos = InventoryPurchaseOrder::where('inventory_supplier_id', $supplier->id)
            ->whereIn('status', ['sent', 'partially_received', 'received'])
            ->whereBetween('order_date', [$start, $end])
            ->get();
        foreach ($pos as $po) {
            $entries->push([
                'at' => $po->order_date, 'type' => 'Purchase Order', 'ref' => $po->po_number,
                'debit' => 0, 'credit' => (float) $po->total_amount,
            ]);
        }

        // Payments reduce the payable (debit).
        $payments = InventorySupplierPayment::where('inventory_supplier_id', $supplier->id)
            ->whereBetween('payment_date', [$start, $end])
            ->get();
        foreach ($payments as $p) {
            $entries->push([
                'at' => $p->payment_date, 'type' => 'Payment (' . str_replace('_', ' ', $p->payment_mode) . ')',
                'ref' => $p->reference_number ?: ('PO ' . ($p->purchaseOrder->po_number ?? '—')),
                'debit' => (float) $p->amount, 'credit' => 0,
            ]);
        }

        $entries = $entries->sortBy(fn ($e) => \Illuminate\Support\Carbon::parse($e['at']))->values();

        $balance = 0;
        $entries = $entries->map(function ($e) use (&$balance) {
            $balance += $e['credit'] - $e['debit'];
            $e['balance'] = $balance;
            return $e;
        });

        return [
            'supplier'    => $supplier,
            'entries'     => $entries,
            'start'       => $start,
            'end'         => $end,
            'totalCredit' => $entries->sum('credit'),
            'totalDebit'  => $entries->sum('debit'),
            'closing'     => $balance,
        ];
    }

    public function ledger(Request $request)
    {
        $data = $request->filled('supplier_id') ? $this->ledgerData($request) : null;
        return view('school.inventory.reports.supplier_ledger', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
        ]);
    }

    public function ledgerPdf(Request $request)
    {
        $data = $this->ledgerData($request);
        return Pdf::loadView('school.inventory.reports.exports.supplier_ledger_pdf', compact('data'))
            ->download($this->pdfName('supplier_ledger'));
    }

    public function ledgerExcel(Request $request)
    {
        $data = $this->ledgerData($request);
        return $this->streamCsv(
            $this->csvName('supplier_ledger'),
            ['Date', 'Particulars', 'Reference', 'Debit (Paid)', 'Credit (Billed)', 'Balance'],
            function ($h) use ($data) {
                foreach ($data['entries'] as $e) {
                    fputcsv($h, [
                        \Illuminate\Support\Carbon::parse($e['at'])->format('d M Y'),
                        $e['type'], $e['ref'], $e['debit'] ?: '', $e['credit'] ?: '', $e['balance'],
                    ]);
                }
                fputcsv($h, ['', 'TOTAL', '', $data['totalDebit'], $data['totalCredit'], $data['closing']]);
            }
        );
    }
}
