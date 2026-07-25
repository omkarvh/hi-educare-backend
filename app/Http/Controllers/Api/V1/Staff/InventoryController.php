<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\InventoryItemIssue;
use App\Models\InventoryStockAdd;
use App\Models\InventoryStockAdjustment;
use Illuminate\Support\Carbon;

class InventoryController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if (!$user->school->isModuleEnabled('inventory')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'The Inventory module is currently disabled for your school.'
            ], 403);
        }

        $expiryWindow = (int) config('inventory.expiry_window_days', 30);

        // --- Stat cards ---
        $totalItems     = InventoryItem::where('school_id', $schoolId)->count();
        $lowStockCount  = InventoryItem::where('school_id', $schoolId)->lowStock()->count();
        $expiredCount   = InventoryItem::where('school_id', $schoolId)->expired()->count();
        $totalStockValue = (float) InventoryItem::where('school_id', $schoolId)
                            ->selectRaw('SUM(stock_quantity * COALESCE(unit_price, 0)) as v')
                            ->value('v');

        // --- Category breakdown ---
        $categoryBreakdown = InventoryItemCategory::where('school_id', $schoolId)
            ->withCount(['items' => function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            }])
            ->orderByDesc('items_count')
            ->get(['id', 'name', 'items_count'])
            ->map(function ($cat) {
                return [
                    'name' => $cat->name,
                    'count' => $cat->items_count
                ];
            });

        // --- Low-stock alert table ---
        $lowStockItems = InventoryItem::where('school_id', $schoolId)
            ->with('category:id,name')
            ->lowStock()
            ->orderBy('stock_quantity')
            ->take(10)
            ->get(['id', 'name', 'inventory_item_category_id', 'stock_quantity', 'minimum_stock_level'])
            ->map(function ($item) {
                return [
                    'name' => $item->name,
                    'category' => $item->category?->name ?? 'Uncategorised',
                    'stock_quantity' => $item->stock_quantity,
                    'min_stock_level' => $item->minimum_stock_level
                ];
            });

        // --- Expiring soon ---
        $expiringSoon = InventoryItem::where('school_id', $schoolId)
            ->with('category:id,name')
            ->expiringSoon($expiryWindow)
            ->orderBy('expiry_date')
            ->take(10)
            ->get(['id', 'name', 'inventory_item_category_id', 'expiry_date'])
            ->map(function ($item) {
                return [
                    'name' => $item->name,
                    'category' => $item->category?->name ?? 'Uncategorised',
                    'expiry_date' => $item->expiry_date ? $item->expiry_date->format('Y-m-d') : null
                ];
            });

        // --- Recent activity timeline ---
        $recentStockAdds = InventoryStockAdd::where('school_id', $schoolId)
            ->with('item:id,name')->latest()->take(5)->get()
            ->map(fn ($r) => [
                'type'  => 'stock_in',
                'label' => 'Stock added',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => '+' . $r->quantity,
                'at'    => $r->created_at->toIso8601String(),
            ]);

        $recentIssues = InventoryItemIssue::where('school_id', $schoolId)
            ->with('item:id,name')->latest()->take(5)->get()
            ->map(fn ($r) => [
                'type'  => 'issue',
                'label' => $r->status === 'returned' ? 'Item returned' : 'Item issued',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => ($r->status === 'returned' ? '+' : '-') . $r->quantity,
                'at'    => $r->created_at->toIso8601String(),
            ]);

        $recentAdjustments = InventoryStockAdjustment::where('school_id', $schoolId)
            ->with('item:id,name')->latest()->take(5)->get()
            ->map(fn ($r) => [
                'type'  => 'adjustment',
                'label' => 'Adjustment (' . str_replace('_', ' ', $r->reason) . ')',
                'item'  => $r->item?->name ?? 'Deleted item',
                'qty'   => ($r->quantity_change >= 0 ? '+' : '') . $r->quantity_change,
                'at'    => $r->created_at->toIso8601String(),
            ]);

        $recentActivity = collect($recentStockAdds)
            ->concat($recentIssues)
            ->concat($recentAdjustments)
            ->sortByDesc('at')
            ->take(10)
            ->values();

        return response()->json([
            'stats' => [
                'total_items' => $totalItems,
                'low_stock_count' => $lowStockCount,
                'expired_count' => $expiredCount,
                'total_stock_value' => $totalStockValue,
            ],
            'category_breakdown' => $categoryBreakdown,
            'low_stock_items' => $lowStockItems,
            'expiring_soon' => $expiringSoon,
            'recent_activity' => $recentActivity,
            'currency_symbol' => $user->school->currency_symbol ?? '$',
        ]);
    }
}
