<?php

namespace App\Http\Controllers\School\Inventory\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Inventory\Reports\Concerns\BuildsReportExports;
use App\Models\InventoryItem;
use App\Models\InventoryItemIssue;
use App\Models\InventorySaleItem;
use App\Models\InventoryStockAdd;
use App\Models\InventoryStockAdjustment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StockReportController extends Controller
{
    use BuildsReportExports;

    /*
    |--------------------------------------------------------------------------
    | 1. Stock Valuation
    |--------------------------------------------------------------------------
    */
    private function stockValuationData(Request $request): array
    {
        $items = InventoryItem::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_item_category_id', $request->category_id))
            ->when($request->filled('item_type'), fn ($q) => $q->where('item_type', $request->item_type))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        $groups = $items->groupBy(fn ($i) => $i->category->name ?? 'Uncategorised')
            ->map(fn ($rows, $name) => [
                'category'  => $name,
                'items'     => $rows,
                'qty'       => $rows->sum('stock_quantity'),
                'value'     => $rows->sum(fn ($i) => $i->stock_value),
            ])
            ->sortKeys()
            ->values();

        return [
            'groups'     => $groups,
            'totalQty'   => $items->sum('stock_quantity'),
            'totalValue' => $items->sum(fn ($i) => $i->stock_value),
        ];
    }

    public function stockValuation(Request $request)
    {
        $data = $request->has('filter') ? $this->stockValuationData($request) : null;
        return view('school.inventory.reports.stock_valuation', [
            'data'       => $data,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function stockValuationPdf(Request $request)
    {
        $data = $this->stockValuationData($request);
        return Pdf::loadView('school.inventory.reports.exports.stock_valuation_pdf', compact('data'))
            ->download($this->pdfName('stock_valuation'));
    }

    public function stockValuationExcel(Request $request)
    {
        $data = $this->stockValuationData($request);
        return $this->streamCsv(
            $this->csvName('stock_valuation'),
            ['Category', 'Item', 'SKU', 'Unit', 'Qty', 'Unit Price', 'Stock Value'],
            function ($h) use ($data) {
                foreach ($data['groups'] as $group) {
                    foreach ($group['items'] as $i) {
                        fputcsv($h, [
                            $group['category'], $i->name, $i->sku, $i->unit,
                            $i->stock_quantity, $i->unit_price, $i->stock_value,
                        ]);
                    }
                }
                fputcsv($h, ['', '', '', 'TOTAL', $data['totalQty'], '', $data['totalValue']]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Low Stock / Reorder
    |--------------------------------------------------------------------------
    */
    private function lowStockData(Request $request)
    {
        return InventoryItem::query()
            ->with('category')
            ->lowStock()
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_item_category_id', $request->category_id))
            ->orderBy('stock_quantity')
            ->get();
    }

    public function lowStock(Request $request)
    {
        return view('school.inventory.reports.low_stock', [
            'items'      => $this->lowStockData($request),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function lowStockPdf(Request $request)
    {
        $items = $this->lowStockData($request);
        return Pdf::loadView('school.inventory.reports.exports.low_stock_pdf', compact('items'))
            ->download($this->pdfName('low_stock'));
    }

    public function lowStockExcel(Request $request)
    {
        $items = $this->lowStockData($request);
        return $this->streamCsv(
            $this->csvName('low_stock'),
            ['Item', 'Category', 'Unit', 'In Stock', 'Min Level', 'Shortfall'],
            function ($h) use ($items) {
                foreach ($items as $i) {
                    fputcsv($h, [
                        $i->name, $i->category->name ?? 'N/A', $i->unit,
                        $i->stock_quantity, $i->minimum_stock_level,
                        max(0, $i->minimum_stock_level - $i->stock_quantity),
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Expiry Report
    |--------------------------------------------------------------------------
    */
    private function expiryData(Request $request)
    {
        $mode = $request->input('mode', 'both'); // expired | expiring | both
        $days = (int) $request->input('days', config('inventory.expiry_window_days', 30));

        $query = InventoryItem::query()
            ->with('category')
            ->whereNotNull('expiry_date')
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_item_category_id', $request->category_id));

        if ($mode === 'expired') {
            $query->whereDate('expiry_date', '<', Carbon::today());
        } elseif ($mode === 'expiring') {
            $query->whereDate('expiry_date', '>=', Carbon::today())
                ->whereDate('expiry_date', '<=', Carbon::today()->addDays($days));
        } else { // both
            $query->whereDate('expiry_date', '<=', Carbon::today()->addDays($days));
        }

        return [
            'items' => $query->orderBy('expiry_date')->get(),
            'mode'  => $mode,
            'days'  => $days,
        ];
    }

    public function expiry(Request $request)
    {
        $data = $request->has('filter') ? $this->expiryData($request) : null;
        return view('school.inventory.reports.expiry', [
            'data'       => $data,
            'categories' => $this->categoryOptions(),
            'defaultDays' => config('inventory.expiry_window_days', 30),
        ]);
    }

    public function expiryPdf(Request $request)
    {
        $data = $this->expiryData($request);
        return Pdf::loadView('school.inventory.reports.exports.expiry_pdf', compact('data'))
            ->download($this->pdfName('expiry_report'));
    }

    public function expiryExcel(Request $request)
    {
        $data = $this->expiryData($request);
        return $this->streamCsv(
            $this->csvName('expiry_report'),
            ['Item', 'Category', 'Qty', 'Expiry Date', 'Status'],
            function ($h) use ($data) {
                foreach ($data['items'] as $i) {
                    fputcsv($h, [
                        $i->name, $i->category->name ?? 'N/A', $i->stock_quantity,
                        optional($i->expiry_date)->format('d M Y'),
                        $i->is_expired ? 'Expired' : 'Expiring',
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Item Master / Catalog
    |--------------------------------------------------------------------------
    */
    private function itemMasterData(Request $request)
    {
        return InventoryItem::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_item_category_id', $request->category_id))
            ->when($request->filled('item_type'), fn ($q) => $q->where('item_type', $request->item_type))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();
    }

    public function itemMaster(Request $request)
    {
        return view('school.inventory.reports.item_master', [
            'items'      => $this->itemMasterData($request),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function itemMasterPdf(Request $request)
    {
        $items = $this->itemMasterData($request);
        return Pdf::loadView('school.inventory.reports.exports.item_master_pdf', compact('items'))
            ->setPaper('a4', 'landscape')
            ->download($this->pdfName('item_master'));
    }

    public function itemMasterExcel(Request $request)
    {
        $items = $this->itemMasterData($request);
        return $this->streamCsv(
            $this->csvName('item_master'),
            ['Item', 'SKU', 'Barcode', 'Category', 'Type', 'Unit', 'Unit Price', 'Selling Price', 'Stock', 'Min Level', 'Location', 'Active'],
            function ($h) use ($items) {
                foreach ($items as $i) {
                    fputcsv($h, [
                        $i->name, $i->sku, $i->barcode, $i->category->name ?? 'N/A',
                        ucfirst($i->item_type), $i->unit, $i->unit_price, $i->selling_price,
                        $i->stock_quantity, $i->minimum_stock_level, $i->location,
                        $i->is_active ? 'Yes' : 'No',
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Stock Ledger / Movement (per item)
    |--------------------------------------------------------------------------
    */
    private function stockLedgerData(Request $request): array
    {
        $item = InventoryItem::with('category')->findOrFail($request->item_id);
        [$start, $end] = $this->dateWindow($request, '2000-01-01');

        $movements = collect();

        // Stock additions (+)
        foreach ($item->stockAdds()->whereBetween('date', [$start, $end])->get() as $r) {
            $movements->push([
                'at' => $r->date, 'type' => 'Stock In', 'ref' => $r->description ?: 'Stock added',
                'in' => $r->quantity, 'out' => 0,
            ]);
        }
        // Issues (-) / returns (+)
        foreach ($item->issues()->whereBetween('issue_date', [$start, $end])->get() as $r) {
            $returned = $r->status === 'returned';
            $movements->push([
                'at' => $returned ? ($r->return_date ?? $r->issue_date) : $r->issue_date,
                'type' => $returned ? 'Return' : 'Issue',
                'ref' => $r->issued_to_name,
                'in' => $returned ? $r->quantity : 0,
                'out' => $returned ? 0 : $r->quantity,
            ]);
        }
        // Adjustments (±)
        foreach ($item->adjustments()->whereBetween('created_at', [$start, $end])->get() as $r) {
            $movements->push([
                'at' => $r->created_at, 'type' => 'Adjustment (' . str_replace('_', ' ', $r->reason) . ')',
                'ref' => $r->notes,
                'in' => $r->quantity_change > 0 ? $r->quantity_change : 0,
                'out' => $r->quantity_change < 0 ? abs($r->quantity_change) : 0,
            ]);
        }
        // Sales (-)
        $saleItems = InventorySaleItem::where('inventory_item_id', $item->id)
            ->whereHas('sale', fn ($q) => $q->whereBetween('created_at', [$start, $end])->where('status', 'completed'))
            ->with('sale')->get();
        foreach ($saleItems as $r) {
            $movements->push([
                'at' => $r->sale->created_at, 'type' => 'Sale', 'ref' => $r->sale->invoice_number,
                'in' => 0, 'out' => $r->quantity,
            ]);
        }

        $movements = $movements->sortBy(fn ($m) => Carbon::parse($m['at']))->values();

        // Running balance forward from zero across the window.
        $balance = 0;
        $movements = $movements->map(function ($m) use (&$balance) {
            $balance += $m['in'] - $m['out'];
            $m['balance'] = $balance;
            return $m;
        });

        return [
            'item'      => $item,
            'movements' => $movements,
            'start'     => $start,
            'end'       => $end,
            'totalIn'   => $movements->sum('in'),
            'totalOut'  => $movements->sum('out'),
        ];
    }

    public function stockLedger(Request $request)
    {
        $data = $request->filled('item_id') ? $this->stockLedgerData($request) : null;
        return view('school.inventory.reports.stock_ledger', [
            'data'  => $data,
            'items' => $this->itemOptions(),
        ]);
    }

    public function stockLedgerPdf(Request $request)
    {
        $data = $this->stockLedgerData($request);
        return Pdf::loadView('school.inventory.reports.exports.stock_ledger_pdf', compact('data'))
            ->download($this->pdfName('stock_ledger'));
    }

    public function stockLedgerExcel(Request $request)
    {
        $data = $this->stockLedgerData($request);
        return $this->streamCsv(
            $this->csvName('stock_ledger'),
            ['Date', 'Type', 'Reference', 'In', 'Out', 'Balance'],
            function ($h) use ($data) {
                foreach ($data['movements'] as $m) {
                    fputcsv($h, [
                        Carbon::parse($m['at'])->format('d M Y'), $m['type'], $m['ref'],
                        $m['in'] ?: '', $m['out'] ?: '', $m['balance'],
                    ]);
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Dead Stock / Non-moving
    |--------------------------------------------------------------------------
    */
    private function deadStockData(Request $request): array
    {
        $days = (int) $request->input('days', 90);
        $cutoff = Carbon::today()->subDays($days);

        $movedItemIds = collect()
            ->merge(InventoryItemIssue::where('issue_date', '>=', $cutoff)->pluck('inventory_item_id'))
            ->merge(InventoryStockAdd::where('date', '>=', $cutoff)->pluck('inventory_item_id'))
            ->merge(InventoryStockAdjustment::where('created_at', '>=', $cutoff)->pluck('inventory_item_id'))
            ->merge(
                InventorySaleItem::whereHas('sale', fn ($q) => $q->where('created_at', '>=', $cutoff))
                    ->pluck('inventory_item_id')
            )
            ->filter()->unique()->values();

        $items = InventoryItem::query()
            ->with('category')
            ->whereNotIn('id', $movedItemIds)
            ->where('stock_quantity', '>', 0)
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_item_category_id', $request->category_id))
            ->orderByDesc('stock_quantity')
            ->get();

        return ['items' => $items, 'days' => $days];
    }

    public function deadStock(Request $request)
    {
        $data = $request->has('filter') ? $this->deadStockData($request) : null;
        return view('school.inventory.reports.dead_stock', [
            'data'       => $data,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function deadStockPdf(Request $request)
    {
        $data = $this->deadStockData($request);
        return Pdf::loadView('school.inventory.reports.exports.dead_stock_pdf', compact('data'))
            ->download($this->pdfName('dead_stock'));
    }

    public function deadStockExcel(Request $request)
    {
        $data = $this->deadStockData($request);
        return $this->streamCsv(
            $this->csvName('dead_stock'),
            ['Item', 'Category', 'Unit', 'Stock', 'Stock Value'],
            function ($h) use ($data) {
                foreach ($data['items'] as $i) {
                    fputcsv($h, [
                        $i->name, $i->category->name ?? 'N/A', $i->unit,
                        $i->stock_quantity, $i->stock_value,
                    ]);
                }
            }
        );
    }
}
