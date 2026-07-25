<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FrontOfficeController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    /**
     * Get the Front Office dashboard metrics.
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        // SECURITY CHECK: Strong Warning if module is disabled
        if (!$user->school->isModuleEnabled('front_office')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'Front Office module is disabled. Please contact your school administrator to enable this feature.',
            ], 403);
        }

        $schoolId = $user->school_id;

        // Mirror the web Front Office dashboard: enquiry stats and the list
        // follow the current session's enquiry_date window (Recipe B).
        $window = $this->currentSessionWindow();
        $inWindow = fn ($q) => $window ? $q->whereBetween('enquiry_date', $window) : $q;

        $totalEnquiries = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))->count();

        $pendingFollowUps = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<=', Carbon::today())
            ->whereNotIn('status', ['Admitted', 'Lost', 'Closed'])
            ->count();

        $sourceWalkIn = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))
            ->where('source', 'Walk-in')
            ->count();

        $sourceOnline = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))
            ->where('source', 'Online')
            ->count();

        $recentQuery = $inWindow(AdmissionEnquiry::where('school_id', $schoolId));

        if ($request->filled('status') && $request->status !== 'All') {
            $recentQuery->where('status', $request->status);
        }

        if ($request->filled('sort_followup')) {
            $recentQuery->orderBy('follow_up_date', $request->sort_followup);
        } else {
            $recentQuery->latest('created_at');
        }

        $recentEnquiries = $recentQuery->take(15)->get();

        return response()->json([
            'stats' => [
                'total_enquiries' => $totalEnquiries,
                'pending_followups' => $pendingFollowUps,
                'source_walkin' => $sourceWalkIn,
                'source_online' => $sourceOnline,
            ],
            'recent_enquiries' => $recentEnquiries,
        ]);
    }
}
