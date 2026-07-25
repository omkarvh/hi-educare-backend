<?php

namespace App\Http\Controllers\School\Inventory\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Inventory\Reports\Concerns\BuildsReportExports;
use App\Models\InventorySale;
use App\Models\InventorySaleItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SalesReportController extends Controller
{
    use BuildsReportExports;

    /*
    |--------------------------------------------------------------------------
    | 11. Sales Register
    |--------------------------------------------------------------------------
    */
    private function registerData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventorySale::query()
            ->with('vendor')
            ->whereBetween('created_at', [$start, $end])
            ->when($request->filled('payment_mode'), fn ($q) => $q->where('payment_mode', $request->payment_mode))
            ->when($request->filled('buyer_type'), fn ($q) => $q->where('buyer_type', $request->buyer_type))
            ->when($request->filled('billing_mode'), fn ($q) => $q->where('billing_mode', $request->billing_mode))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->get();

        return [
            'rows'        => $rows,
            'start'       => $start,
            'end'         => $end,
            'totalGross'  => $rows->sum('total_amount'),
            'totalDisc'   => $rows->sum('discount_amount'),
            'totalTax'    => $rows->sum('tax_amount'),
            'totalNet'    => $rows->sum('net_amount'),
        ];
    }

    public function register(Request $request)
    {
        $data = $request->has('filter') ? $this->registerData($request) : null;
        return view('school.inventory.reports.sales_register', compact('data'));
    }

    public function registerPdf(Request $request)
    {
        $data = $this->registerData($request);
        return Pdf::loadView('school.inventory.reports.exports.sales_register_pdf', compact('data'))
            ->setPaper('a4', 'landscape')
            ->download($this->pdfName('sales_register'));
    }

    public function registerExcel(Request $request)
    {
        $data = $this->registerData($request);
        return $this->streamCsv(
            $this->csvName('sales_register'),
            ['Invoice', 'Date', 'Buyer', 'Billing', 'Payment', 'Gross', 'Discount', 'Tax', 'Net', 'Status'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        $r->invoice_number, optional($r->created_at)->format('d M Y'),
                        $r->buyer_label, str_replace('_', ' ', $r->billing_mode),
                        ucfirst($r->payment_mode), $r->total_amount, $r->discount_amount,
                        $r->tax_amount, $r->net_amount, ucfirst($r->status),
                    ]);
                }
                fputcsv($h, ['', '', '', '', 'TOTAL', $data['totalGross'], $data['totalDisc'], $data['totalTax'], $data['totalNet'], '']);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 12. Sales Summary (by day / item / payment mode)
    |--------------------------------------------------------------------------
    */
    private function summaryData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $sales = InventorySale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $byDay = $sales->groupBy(fn ($s) => Carbon::parse($s->created_at)->format('Y-m-d'))
            ->map(fn ($g) => ['count' => $g->count(), 'net' => $g->sum('net_amount')])
            ->sortKeys();

        $byPayment = $sales->groupBy('payment_mode')
            ->map(fn ($g) => ['count' => $g->count(), 'net' => $g->sum('net_amount')]);

        $byItem = InventorySaleItem::query()
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereBetween('created_at', [$start, $end]))
            ->selectRaw('item_name, SUM(quantity) as qty, SUM(line_total) as total')
            ->groupBy('item_name')
            ->orderByDesc('total')
            ->get();

        return [
            'byDay'     => $byDay,
            'byPayment' => $byPayment,
            'byItem'    => $byItem,
            'total'     => $sales->sum('net_amount'),
            'count'     => $sales->count(),
            'start'     => $start,
            'end'       => $end,
        ];
    }

    public function summary(Request $request)
    {
        $data = $request->has('filter') ? $this->summaryData($request) : null;
        return view('school.inventory.reports.sales_summary', compact('data'));
    }

    public function summaryPdf(Request $request)
    {
        $data = $this->summaryData($request);
        return Pdf::loadView('school.inventory.reports.exports.sales_summary_pdf', compact('data'))
            ->download($this->pdfName('sales_summary'));
    }

    public function summaryExcel(Request $request)
    {
        $data = $this->summaryData($request);
        return $this->streamCsv(
            $this->csvName('sales_summary'),
            ['Section', 'Key', 'Count/Qty', 'Amount'],
            function ($h) use ($data) {
                foreach ($data['byDay'] as $day => $v) {
                    fputcsv($h, ['By Day', $day, $v['count'], $v['net']]);
                }
                foreach ($data['byPayment'] as $mode => $v) {
                    fputcsv($h, ['By Payment', ucfirst($mode), $v['count'], $v['net']]);
                }
                foreach ($data['byItem'] as $i) {
                    fputcsv($h, ['By Item', $i->item_name, $i->qty, $i->total]);
                }
                fputcsv($h, ['TOTAL', '', $data['count'], $data['total']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 13. Tax (GST) Report
    |--------------------------------------------------------------------------
    */
    private function taxData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventorySale::query()
            ->where('status', 'completed')
            ->where('tax_amount', '>', 0)
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->get();

        return [
            'rows'        => $rows,
            'start'       => $start,
            'end'         => $end,
            'taxableBase' => $rows->sum(fn ($r) => $r->net_amount - $r->tax_amount),
            'totalTax'    => $rows->sum('tax_amount'),
            'totalNet'    => $rows->sum('net_amount'),
        ];
    }

    public function tax(Request $request)
    {
        $data = $request->has('filter') ? $this->taxData($request) : null;
        return view('school.inventory.reports.tax', compact('data'));
    }

    public function taxPdf(Request $request)
    {
        $data = $this->taxData($request);
        return Pdf::loadView('school.inventory.reports.exports.tax_pdf', compact('data'))
            ->download($this->pdfName('tax_report'));
    }

    public function taxExcel(Request $request)
    {
        $data = $this->taxData($request);
        return $this->streamCsv(
            $this->csvName('tax_report'),
            ['Invoice', 'Date', 'Buyer', 'Taxable Value', 'Tax', 'Net'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        $r->invoice_number, optional($r->created_at)->format('d M Y'),
                        $r->buyer_label, $r->net_amount - $r->tax_amount, $r->tax_amount, $r->net_amount,
                    ]);
                }
                fputcsv($h, ['', '', 'TOTAL', $data['taxableBase'], $data['totalTax'], $data['totalNet']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 14. Refunds Report
    |--------------------------------------------------------------------------
    */
    private function refundsData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventorySale::query()
            ->with('vendor')
            ->where('status', 'refunded')
            ->whereBetween('updated_at', [$start, $end])
            ->orderByDesc('updated_at')
            ->get();

        return [
            'rows'  => $rows,
            'start' => $start,
            'end'   => $end,
            'total' => $rows->sum('net_amount'),
        ];
    }

    public function refunds(Request $request)
    {
        $data = $request->has('filter') ? $this->refundsData($request) : null;
        return view('school.inventory.reports.refunds', compact('data'));
    }

    public function refundsPdf(Request $request)
    {
        $data = $this->refundsData($request);
        return Pdf::loadView('school.inventory.reports.exports.refunds_pdf', compact('data'))
            ->download($this->pdfName('refunds'));
    }

    public function refundsExcel(Request $request)
    {
        $data = $this->refundsData($request);
        return $this->streamCsv(
            $this->csvName('refunds'),
            ['Invoice', 'Refunded On', 'Buyer', 'Amount', 'Notes'],
            function ($h) use ($data) {
                foreach ($data['rows'] as $r) {
                    fputcsv($h, [
                        $r->invoice_number, optional($r->updated_at)->format('d M Y'),
                        $r->buyer_label, $r->net_amount, $r->notes,
                    ]);
                }
                fputcsv($h, ['', 'TOTAL', '', $data['total'], '']);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 15. Vendor Collections (vendor-on-behalf sales)
    |--------------------------------------------------------------------------
    */
    private function vendorCollectionsData(Request $request): array
    {
        [$start, $end] = $this->dateWindow($request);

        $rows = InventorySale::query()
            ->with('vendor')
            ->where('billing_mode', 'vendor_on_behalf')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->when($request->filled('vendor_id'), fn ($q) => $q->where('vendor_id', $request->vendor_id))
            ->get();

        $byVendor = $rows->groupBy(fn ($s) => $s->vendor->name ?? 'Unknown vendor')
            ->map(fn ($g) => ['count' => $g->count(), 'amount' => $g->sum('net_amount')])
            ->sortDesc();

        return [
            'rows'     => $rows,
            'byVendor' => $byVendor,
            'total'    => $rows->sum('net_amount'),
            'start'    => $start,
            'end'      => $end,
        ];
    }

    public function vendorCollections(Request $request)
    {
        $data = $request->has('filter') ? $this->vendorCollectionsData($request) : null;
        return view('school.inventory.reports.vendor_collections', [
            'data'      => $data,
            'suppliers' => $this->supplierOptions(),
        ]);
    }

    public function vendorCollectionsPdf(Request $request)
    {
        $data = $this->vendorCollectionsData($request);
        return Pdf::loadView('school.inventory.reports.exports.vendor_collections_pdf', compact('data'))
            ->download($this->pdfName('vendor_collections'));
    }

    public function vendorCollectionsExcel(Request $request)
    {
        $data = $this->vendorCollectionsData($request);
        return $this->streamCsv(
            $this->csvName('vendor_collections'),
            ['Vendor', 'Sales Count', 'Amount Collected'],
            function ($h) use ($data) {
                foreach ($data['byVendor'] as $vendor => $v) {
                    fputcsv($h, [$vendor, $v['count'], $v['amount']]);
                }
                fputcsv($h, ['TOTAL', '', $data['total']]);
            }
        );
    }
}
