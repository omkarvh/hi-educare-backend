<?php

namespace App\Http\Controllers\School\Inventory\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Inventory\Reports\Concerns\BuildsReportExports;
use App\Models\InventoryItemIssue;
use App\Models\InventoryStockAdd;
use App\Models\InventoryStockAdjustment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TransactionReportController extends Controller
{
    use BuildsReportExports;

    /*
    |--------------------------------------------------------------------------
    | 7. Stock Addition (Receipts)
    |--------------------------------------------------------------------------
    */
    private function stockAddData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventoryStockAdd::query()
            ->with(['item.category', 'supplier'])
            ->whereBetween('date', [$start, $end])
            ->when($request->filled('item_id'), fn ($q) => $q->where('inventory_item_id', $request->item_id))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('inventory_supplier_id', $request->supplier_id))
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('item', fn ($i) => $i->where('inventory_item_category_id', $request->category_id)))
            ->orderBy('date')
            ->get();

        return [
            'rows'      => $rows,
            'start'     => $start,
            'end'       => $end,
            'totalQty'  => $rows->sum('quantity'),
            'totalCost' => $rows->sum('cost'),
        ];
    }

    public function stockAdditions(Request $request)
    {
        $data = $request->has('filter') ? $this->stockAddData($request) : null;
        return view('school.inventory.reports.stock_additions', [
            'data'       => $data,
            'items'      => $this->itemOptions(),
            'suppliers'  => $this->supplierOptions(),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function stockAdditionsPdf(Request $request)
    {
        $data = $this->stockAddData($request);
        return Pdf::loadView('school.inventory.reports.exports.stock_additions_pdf', compact('data'))
            ->download($this->pdfName('stock_additions'));
    }

    public function stockAdditionsExcel(Request $request)
    {
        $data = $this->stockAddData($request);
        return $this->streamCsv(
            $this->csvName('stock_additions'),
            ['Date', 'Item', 'Category', 'Supplier', 'Qty', 'Cost'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        optional($r->date)->format('d M Y'),
                        $r->item->name ?? 'Deleted item',
                        $r->item->category->name ?? 'N/A',
                        $r->supplier->name ?? '—',
                        $r->quantity, $r->cost,
                    ]);
                }
                fputcsv($h, ['', '', '', 'TOTAL', $data['totalQty'], $data['totalCost']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 8. Issue & Return Register
    |--------------------------------------------------------------------------
    */
    private function issueData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventoryItemIssue::query()
            ->with('item.category')
            ->whereBetween('issue_date', [$start, $end])
            ->when($request->filled('item_id'), fn ($q) => $q->where('inventory_item_id', $request->item_id))
            ->when($request->filled('recipient_type'), fn ($q) => $q->where('issued_to_type', $request->recipient_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('issue_date')
            ->get();

        return [
            'rows'     => $rows,
            'start'    => $start,
            'end'      => $end,
            'totalQty' => $rows->sum('quantity'),
        ];
    }

    public function issues(Request $request)
    {
        $data = $request->has('filter') ? $this->issueData($request) : null;
        return view('school.inventory.reports.issues', [
            'data'  => $data,
            'items' => $this->itemOptions(),
        ]);
    }

    public function issuesPdf(Request $request)
    {
        $data = $this->issueData($request);
        return Pdf::loadView('school.inventory.reports.exports.issues_pdf', compact('data'))
            ->download($this->pdfName('issue_register'));
    }

    public function issuesExcel(Request $request)
    {
        $data = $this->issueData($request);
        return $this->streamCsv(
            $this->csvName('issue_register'),
            ['Issue Date', 'Item', 'Recipient', 'Type', 'Qty', 'Return Date', 'Status'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        optional($r->issue_date)->format('d M Y'),
                        $r->item->name ?? 'Deleted item',
                        $r->issued_to_name, ucfirst($r->issued_to_type),
                        $r->quantity,
                        optional($r->return_date)->format('d M Y'),
                        ucfirst($r->status),
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 9. Stock Adjustment Report
    |--------------------------------------------------------------------------
    */
    private function adjustmentData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventoryStockAdjustment::query()
            ->with(['item.category', 'adjustedBy'])
            ->whereBetween('created_at', [$start, $end])
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->reason))
            ->when($request->filled('item_id'), fn ($q) => $q->where('inventory_item_id', $request->item_id))
            ->orderByDesc('created_at')
            ->get();

        $byReason = $rows->groupBy('reason')->map(fn ($g) => [
            'count' => $g->count(),
            'net'   => $g->sum('quantity_change'),
        ]);

        return [
            'rows'     => $rows,
            'byReason' => $byReason,
            'start'    => $start,
            'end'      => $end,
        ];
    }

    public function adjustments(Request $request)
    {
        $data = $request->has('filter') ? $this->adjustmentData($request) : null;
        return view('school.inventory.reports.adjustments', [
            'data'    => $data,
            'items'   => $this->itemOptions(),
            'reasons' => InventoryStockAdjustment::REASONS,
        ]);
    }

    public function adjustmentsPdf(Request $request)
    {
        $data = $this->adjustmentData($request);
        return Pdf::loadView('school.inventory.reports.exports.adjustments_pdf', compact('data'))
            ->download($this->pdfName('stock_adjustments'));
    }

    public function adjustmentsExcel(Request $request)
    {
        $data = $this->adjustmentData($request);
        return $this->streamCsv(
            $this->csvName('stock_adjustments'),
            ['Date', 'Item', 'Reason', 'Qty Change', 'Notes', 'Adjusted By'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        optional($r->created_at)->format('d M Y'),
                        $r->item->name ?? 'Deleted item',
                        ucwords(str_replace('_', ' ', $r->reason)),
                        ($r->quantity_change > 0 ? '+' : '') . $r->quantity_change,
                        $r->notes, $r->adjustedBy->name ?? '—',
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 10. Consumption Report (outward movement summary)
    |--------------------------------------------------------------------------
    */
    private function consumptionData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        // Outward issues (exclude returns) within window.
        $issues = InventoryItemIssue::query()
            ->with('item.category')
            ->where('status', '!=', 'returned')
            ->whereBetween('issue_date', [$start, $end])
            ->get();

        $byCategory = $issues->groupBy(fn ($r) => $r->item->category->name ?? 'Uncategorised')
            ->map(fn ($g) => $g->sum('quantity'))
            ->sortDesc();

        $byRecipient = $issues->groupBy(fn ($r) => ucfirst($r->issued_to_type ?? 'unknown'))
            ->map(fn ($g) => $g->sum('quantity'))
            ->sortDesc();

        $byItem = $issues->groupBy(fn ($r) => $r->item->name ?? 'Deleted item')
            ->map(fn ($g) => $g->sum('quantity'))
            ->sortDesc();

        return [
            'byCategory'  => $byCategory,
            'byRecipient' => $byRecipient,
            'byItem'      => $byItem,
            'total'       => $issues->sum('quantity'),
            'start'       => $start,
            'end'         => $end,
        ];
    }

    public function consumption(Request $request)
    {
        $data = $request->has('filter') ? $this->consumptionData($request) : null;
        return view('school.inventory.reports.consumption', compact('data'));
    }

    public function consumptionPdf(Request $request)
    {
        $data = $this->consumptionData($request);
        return Pdf::loadView('school.inventory.reports.exports.consumption_pdf', compact('data'))
            ->download($this->pdfName('consumption'));
    }

    public function consumptionExcel(Request $request)
    {
        $data = $this->consumptionData($request);
        return $this->streamCsv(
            $this->csvName('consumption'),
            ['Group Type', 'Group', 'Qty Consumed'],
            function ($h) use ($data) {
                foreach ($data['byCategory'] as $name => $qty) {
                    fputcsv($h, ['Category', $name, $qty]);
                }
                foreach ($data['byItem'] as $name => $qty) {
                    fputcsv($h, ['Item', $name, $qty]);
                }
                foreach ($data['byRecipient'] as $name => $qty) {
                    fputcsv($h, ['Recipient', $name, $qty]);
                }
                fputcsv($h, ['', 'TOTAL', $data['total']]);
            }
        );
    }
}
