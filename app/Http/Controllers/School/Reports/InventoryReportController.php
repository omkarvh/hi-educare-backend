<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class InventoryReportController extends Controller
{
    public function inventoryStockReport(Request $request)
    {
        $categories = InventoryItemCategory::all();
        $reportData = null;

        if ($request->has('filter')) {
            $items = InventoryItem::query()
                ->when($request->filled('category_id'), function ($q) use ($request) {
                    $q->where('inventory_item_category_id', $request->category_id);
                })
                ->with('category')
                ->get();
            $reportData = ['items' => $items];
        }

        return view('school.reports.inventory.inventory_stock_report', compact('reportData', 'categories'));
    }

    public function exportInventoryStockReport(Request $request)
    {
        try {
            $items = InventoryItem::query()
                ->when($request->filled('category_id'), function ($q) use ($request) {
                    $q->where('inventory_item_category_id', $request->category_id);
                })
                ->with('category')
                ->get();
            
            $category = $request->filled('category_id') ? InventoryItemCategory::find($request->category_id) : null;

            $dataForPdf = ['items' => $items, 'categoryName' => $category ? $category->name : 'All'];
            $pdf = Pdf::loadView('school.reports.exports.inventory_stock_report_pdf', $dataForPdf);
            return $pdf->download('inventory-stock-report.pdf');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to export stock report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }
}