<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMaintenanceSchedule;
use Illuminate\Support\Carbon;

class AssetController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if (!$user->school->isModuleEnabled('asset_management')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'The Asset Management module is currently disabled for your school.'
            ], 403);
        }

        $warrantyWindow = (int) config('asset.warranty_window_days', 30);

        // --- Stat cards ---
        $totalAssets = Asset::where('school_id', $schoolId)->count();
        $totalCost   = (float) Asset::where('school_id', $schoolId)->sum('purchase_cost');
        $bookValue   = (float) Asset::where('school_id', $schoolId)
                            ->selectRaw('SUM(COALESCE(current_book_value, purchase_cost, 0)) as v')
                            ->value('v');

        $statusCounts = Asset::where('school_id', $schoolId)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $underMaintenance = (int) ($statusCounts['under_maintenance'] ?? 0);

        // --- Category breakdown ---
        $categoryBreakdown = AssetCategory::where('school_id', $schoolId)
            ->withCount(['assets' => function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            }])
            ->orderByDesc('assets_count')
            ->get(['id', 'name', 'assets_count'])
            ->map(function ($cat) {
                return [
                    'name' => $cat->name,
                    'count' => $cat->assets_count
                ];
            });

        // --- Warranty expiring soon ---
        $warrantyExpiring = Asset::where('school_id', $schoolId)
            ->with('category:id,name')
            ->warrantyExpiringSoon($warrantyWindow)
            ->orderBy('warranty_expiry_date')
            ->take(10)
            ->get(['id', 'name', 'asset_tag', 'asset_category_id', 'warranty_expiry_date'])
            ->map(function ($item) {
                return [
                    'name' => $item->name,
                    'tag' => $item->asset_tag,
                    'category' => $item->category?->name ?? 'Uncategorised',
                    'expiry_date' => $item->warranty_expiry_date ? $item->warranty_expiry_date->format('Y-m-d') : null
                ];
            });

        // --- Maintenance Due ---
        $maintenanceDue = AssetMaintenanceSchedule::where('school_id', $schoolId)
            ->dueSoon()
            ->with('asset:id,name')
            ->orderBy('next_due_date')
            ->take(10)
            ->get(['id', 'asset_id', 'title', 'maintenance_type', 'next_due_date'])
            ->map(function ($schedule) {
                return [
                    'asset_name' => $schedule->asset?->name ?? 'Deleted Asset',
                    'task' => $schedule->title,
                    'type' => $schedule->maintenance_type,
                    'due_date' => $schedule->next_due_date ? $schedule->next_due_date->format('Y-m-d') : null,
                    'is_overdue' => $schedule->next_due_date ? $schedule->next_due_date->isBefore(Carbon::today()) : false,
                ];
            });

        return response()->json([
            'stats' => [
                'total_assets' => $totalAssets,
                'acquisition_value' => $totalCost,
                'book_value' => $bookValue,
                'under_maintenance' => $underMaintenance,
            ],
            'status_counts' => $statusCounts,
            'category_breakdown' => $categoryBreakdown,
            'warranty_expiring' => $warrantyExpiring,
            'maintenance_due' => $maintenanceDue,
            'currency_symbol' => $user->school->currency_symbol ?? '$',
        ]);
    }
}
