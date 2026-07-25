<?php

namespace App\Http\Controllers\School\Inventory\Reports\Concerns;

use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\InventorySupplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared helpers for the inventory report controllers: date-range parsing,
 * filter-dropdown lookups, and CSV ("Excel") streaming.
 */
trait BuildsReportExports
{
    /**
     * Resolve a [start, end] date window from the request, defaulting to the
     * current month when neither bound is supplied.
     *
     * @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}
     */
    protected function dateWindow(Request $request, ?string $defaultStart = null, ?string $defaultEnd = null): array
    {
        $start = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : ($defaultStart ? Carbon::parse($defaultStart)->startOfDay() : Carbon::now()->startOfMonth());

        $end = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : ($defaultEnd ? Carbon::parse($defaultEnd)->endOfDay() : Carbon::now()->endOfDay());

        return [$start, $end];
    }

    /** Categories for filter dropdowns. */
    protected function categoryOptions()
    {
        return InventoryItemCategory::orderBy('name')->get(['id', 'name']);
    }

    /** Suppliers for filter dropdowns. */
    protected function supplierOptions()
    {
        return InventorySupplier::orderBy('name')->get(['id', 'name']);
    }

    /** Items for filter dropdowns. */
    protected function itemOptions()
    {
        return InventoryItem::orderBy('name')->get(['id', 'name', 'sku']);
    }

    /**
     * Stream a CSV download. The callback receives an open file handle and is
     * expected to write rows with fputcsv().
     */
    protected function streamCsv(string $filename, array $headings, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel renders ₹ and accents correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            if (!empty($headings)) {
                fputcsv($handle, $headings);
            }
            $rows($handle);
            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma'              => 'no-cache',
        ]);
    }

    /** A timestamped CSV filename for a given report slug. */
    protected function csvName(string $slug): string
    {
        return $slug . '_' . now()->format('Y_m_d_His') . '.csv';
    }

    /** A timestamped PDF filename for a given report slug. */
    protected function pdfName(string $slug): string
    {
        return $slug . '_' . now()->format('Y_m_d_His') . '.pdf';
    }
}
