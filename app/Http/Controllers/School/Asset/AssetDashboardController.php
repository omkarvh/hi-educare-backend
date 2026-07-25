<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMaintenance;
use App\Models\AssetMaintenanceSchedule;
use App\Models\AssetMovement;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AssetDashboardController extends Controller
{
    public function index(): View
    {
        $warrantyWindow = (int) config('asset.warranty_window_days', 30);

        // --- Stat cards ------------------------------------------------------
        $totalAssets = Asset::count();
        $totalCost   = (float) Asset::sum('purchase_cost');
        $bookValue   = (float) Asset::selectRaw('SUM(COALESCE(current_book_value, purchase_cost, 0)) as v')->value('v');

        // Counts grouped by lifecycle status (e.g. ['in_use' => 12, ...]).
        $statusCounts = Asset::selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $underMaintenance = (int) ($statusCounts['under_maintenance'] ?? 0);
        $disposedCount    = (int) ($statusCounts['disposed'] ?? 0);

        // --- Category breakdown (for the chart) ------------------------------
        $categoryBreakdown = AssetCategory::withCount('assets')
            ->orderByDesc('assets_count')
            ->get(['id', 'name', 'assets_count']);

        $uncategorised = Asset::whereNull('asset_category_id')->count();

        // --- Warranty expiring soon -----------------------------------------
        $warrantyExpiring = Asset::with('category')
            ->warrantyExpiringSoon($warrantyWindow)
            ->orderBy('warranty_expiry_date')
            ->take(10)
            ->get();

        // --- Maintenance ----------------------------------------------------
        $maintenanceOverdue = AssetMaintenanceSchedule::active()->whereDate('next_due_date', '<', Carbon::today())->count();
        $openWorkOrders     = AssetMaintenance::open()->count();
        $dueSchedules       = AssetMaintenanceSchedule::dueSoon()->with('asset')
            ->orderBy('next_due_date')->take(8)->get();

        // --- Recently registered --------------------------------------------
        $recentAssets = Asset::with('category')->latest()->take(8)->get();

        // --- Activity timeline (lifecycle ledger) ---------------------------
        $recentActivity = AssetMovement::with('asset')
            ->latest('moved_at')
            ->take(12)
            ->get();

        return view('school.asset.dashboard', compact(
            'totalAssets',
            'totalCost',
            'bookValue',
            'statusCounts',
            'underMaintenance',
            'disposedCount',
            'categoryBreakdown',
            'uncategorised',
            'warrantyExpiring',
            'warrantyWindow',
            'maintenanceOverdue',
            'openWorkOrders',
            'dueSchedules',
            'recentAssets',
            'recentActivity'
        ));
    }

    /** In-app module guide explaining the asset lifecycle for staff. */
    public function guide(): View
    {
        return view('school.asset.guide');
    }
}
