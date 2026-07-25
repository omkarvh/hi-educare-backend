<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\InventoryItemIssue;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySale;
use App\Models\InventoryStockAdd;
use App\Models\InventoryStockAdjustment;
use App\Models\InventorySupplier;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class InventoryDashboardController extends Controller
{
    public function index(): View
    {
        $expiryWindow = (int) config('inventory.expiry_window_days', 30);

        // --- Stat cards ------------------------------------------------------
        $totalItems     = InventoryItem::count();
        $lowStockCount  = InventoryItem::lowStock()->count();
        $expiredCount   = InventoryItem::expired()->count();
        $totalStockValue = (float) InventoryItem::selectRaw('SUM(stock_quantity * COALESCE(unit_price, 0)) as v')->value('v');

        // --- Secondary stats (sales & procurement) -------------------------
        $suppliersCount = InventorySupplier::count();
        $openPosCount   = InventoryPurchaseOrder::whereIn('status', ['sent', 'partially_received'])->count();
        $salesThisMonth = (float) InventorySale::where('status', 'completed')
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->sum('net_amount');

        // --- Category breakdown (for the chart) ------------------------------
        $categoryBreakdown = InventoryItemCategory::withCount('items')
            ->orderByDesc('items_count')
            ->get(['id', 'name', 'items_count']);

        $uncategorisedCount = InventoryItem::whereNull('inventory_item_category_id')->count();

        // --- Low-stock alert table ------------------------------------------
        $lowStockItems = InventoryItem::with('category')
            ->lowStock()
            ->orderBy('stock_quantity')
            ->take(10)
            ->get();

        // --- Expiring soon ---------------------------------------------------
        $expiringSoon = InventoryItem::with('category')
            ->expiringSoon($expiryWindow)
            ->orderBy('expiry_date')
            ->take(10)
            ->get();

        // --- Recent activity timeline (stock-ins, issues, adjustments) -------
        $recentStockAdds = InventoryStockAdd::with('item')->latest()->take(8)->get()
            ->map(fn ($r) => [
                'type'  => 'stock_in',
                'label' => 'Stock added',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => '+' . $r->quantity,
                'icon'  => 'fas fa-arrow-down text-success',
                'at'    => $r->created_at,
            ]);

        $recentIssues = InventoryItemIssue::with('item')->latest()->take(8)->get()
            ->map(fn ($r) => [
                'type'  => 'issue',
                'label' => $r->status === 'returned' ? 'Item returned' : 'Item issued',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => ($r->status === 'returned' ? '+' : '-') . $r->quantity,
                'icon'  => $r->status === 'returned' ? 'fas fa-undo text-info' : 'fas fa-share-square text-warning',
                'at'    => $r->created_at,
            ]);

        $recentAdjustments = InventoryStockAdjustment::with('item')->latest()->take(8)->get()
            ->map(fn ($r) => [
                'type'  => 'adjustment',
                'label' => 'Adjustment (' . str_replace('_', ' ', $r->reason) . ')',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => ($r->quantity_change >= 0 ? '+' : '') . $r->quantity_change,
                'icon'  => 'fas fa-sliders-h text-secondary',
                'at'    => $r->created_at,
            ]);

        $recentActivity = $recentStockAdds
            ->concat($recentIssues)
            ->concat($recentAdjustments)
            ->sortByDesc('at')
            ->take(10)
            ->values();

        return view('school.inventory.dashboard', compact(
            'totalItems',
            'lowStockCount',
            'expiredCount',
            'totalStockValue',
            'suppliersCount',
            'openPosCount',
            'salesThisMonth',
            'categoryBreakdown',
            'uncategorisedCount',
            'lowStockItems',
            'expiringSoon',
            'recentActivity',
            'expiryWindow'
        ));
    }

    /**
     * In-app "Module Guide" — explains the full inventory workflow for staff.
     */
    public function guide(): View
    {
        return view('school.inventory.guide');
    }
}
