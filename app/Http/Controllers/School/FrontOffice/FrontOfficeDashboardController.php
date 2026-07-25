<?php

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\VisitorLog;
use App\Models\Complaint;
use App\Models\PostalRecord;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class FrontOfficeDashboardController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    /**
     * Display the Front Office dashboard.
     */
    public function index(Request $request)
    {
        // 1. Calculate top stat cards based on the screenshot mockup
        // Top Cards: Total Enquiries, Follow-ups pending, Source: Walk-in, Source: Online
        $schoolId = auth()->user()->school_id;

        // Recipe B: stats and the enquiries table follow the effective session
        // via the enquiry_date window (no session FK on front-office tables).
        $window = $this->sessionWindow($request);
        $inWindow = fn ($q) => $window ? $q->whereBetween('enquiry_date', $window) : $q;

        $totalEnquiries = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))->count();

        $pendingFollowUps = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<=', Carbon::today())
            ->whereNotIn('status', ['Admitted', 'Lost', 'Closed'])
            ->count();

        // Assuming 'Walk-in' and 'Online' might be lowercase or vary slightly, but we use exact match here based on mockup.
        $sourceWalkIn = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))->where('source', 'Walk-in')->count();
        $sourceOnline = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))->where('source', 'Online')->count();

        // 2. Fetch recent enquiries for the dashboard table (Custom styled table as per screenshot)
        // If it's an AJAX request (e.g. they use a datatable on the dashboard for this view)
        if ($request->ajax()) {
            $data = $inWindow(AdmissionEnquiry::where('school_id', $schoolId))
                ->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('student_info', function ($row) {
                    $initials = collect(explode(' ', $row->student_name))->map(fn($word) => strtoupper(substr($word, 0, 1)))->take(2)->join('');
                    
                    return '
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-light-primary text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold me-3 mr-3" style="width: 40px; height: 40px; font-size: 14px;">
                                ' . $initials . '
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold font-weight-bold text-dark">' . htmlspecialchars($row->student_name) . '</h6>
                                <small class="text-muted">' . htmlspecialchars($row->class_name) . '</small>
                            </div>
                        </div>
                    ';
                })
                ->editColumn('phone', function($row) {
                    return '<span class="text-muted"><i class="fas fa-phone-alt mr-1 small"></i>' . htmlspecialchars($row->phone) . '</span>';
                })
                ->editColumn('enquiry_date', function ($row) {
                    return $row->enquiry_date ? '<span class="text-dark">' . Carbon::parse($row->enquiry_date)->format('d M, Y') . '</span>' : '-';
                })
                ->editColumn('follow_up_date', function ($row) {
                    if (!$row->follow_up_date) return '-';
                    $date = Carbon::parse($row->follow_up_date);
                    
                    if ($date->isPast() && !$date->isToday()) {
                        $colorClass = 'text-danger fw-bold font-weight-bold';
                    } elseif ($date->isToday()) {
                        $colorClass = 'text-warning fw-bold font-weight-bold';
                    } else {
                        $colorClass = 'text-success fw-bold font-weight-bold';
                    }
                    return '<span class="' . $colorClass . '">' . $date->format('d M, Y') . '</span>';
                })
                ->editColumn('status', function ($row) {
                    $badgeClass = match ($row->status) {
                        'Pending' => 'badge badge-light-warning text-warning',
                        'Followed-up' => 'badge badge-light-info text-info',
                        'Interested' => 'badge badge-light-success text-success',
                        'Admitted' => 'badge badge-light-primary text-primary',
                        'Lost' => 'badge badge-light-danger text-danger',
                        'Closed' => 'badge badge-light-secondary text-secondary',
                        default => 'badge badge-light-secondary text-secondary'
                    };
                    return '<span class="' . $badgeClass . ' px-2 py-1 rounded-pill">' . $row->status . '</span>';
                })
                ->addColumn('actions', function ($row) {
                    return '<a href="'.route('school.front-office.admission-enquiries.show', $row->id).'" class="btn btn-sm btn-light text-primary rounded-circle p-2" title="View Details"><i class="fas fa-chevron-right"></i></a>';
                })
                ->rawColumns(['student_info', 'phone', 'enquiry_date', 'follow_up_date', 'status', 'actions'])
                ->make(true);
        }

        return view('school.front-office.dashboard.index', compact(
            'totalEnquiries',
            'pendingFollowUps',
            'sourceWalkIn',
            'sourceOnline'
        ));
    }

    /**
     * In-app "Module Guide" — explains the full front-office workflow for staff.
     */
    public function guide()
    {
        return view('school.front-office.guide');
    }
}
