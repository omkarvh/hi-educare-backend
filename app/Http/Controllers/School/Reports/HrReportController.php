<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Staff;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class HrReportController extends Controller
{
    /**
     * Staff List Report
     */
    public function staffListReport(Request $request)
    {
        $departments = Department::where('school_id', auth()->user()->school_id)->get();
        $designations = Designation::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;

        if ($request->has('filter')) {
            $staff = $this->getStaffListData($request);
            $reportData = ['staff' => $staff];
        }

        return view('school.reports.hr.staff_list_report', compact('reportData', 'departments', 'designations'));
    }

    /**
     * Export Staff List Report to PDF
     */
    public function exportStaffListReport(Request $request)
    {
        try {
            $staff = $this->getStaffListData($request);
            
            $dataForPdf = [
                'staff' => $staff,
                'filters' => $request->all(),
            ];

            $pdf = Pdf::loadView('school.reports.exports.staff_list_report_pdf', $dataForPdf);
            return $pdf->download('staff-list-report-'.now()->format('Y-m-d').'.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export staff list report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Private helper to get filtered staff list
     */
    private function getStaffListData(Request $request)
    {
        return Staff::query()
            ->where('school_id', auth()->user()->school_id)
            ->with(['user'])
            ->when($request->filled('department_id'), function ($q) use ($request) {
                $q->where('department', Department::find($request->department_id)?->name ?? '');
            })
            ->when($request->filled('designation_id'), function ($q) use ($request) {
                $q->where('designation', Designation::find($request->designation_id)?->name ?? '');
            })
            ->get();
    }


/**
     * Staff Attendance Summary Report
     */
    public function staffAttendanceSummary(Request $request)
    {
        $departments = Department::where('school_id', auth()->user()->school_id)->get();
        $designations = Designation::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'month' => 'required|numeric|between:1,12',
                'year' => 'required|numeric|digits:4',
            ]);

            $summary = $this->getStaffAttendanceSummaryData($request);

            // 👇 THIS IS THE FIX 👇
            // Prepare the month name here, safely converting the request string to an integer
            $monthName = \Carbon\Carbon::create()->month((int)$request->month)->format('F');

            $reportData = [
                'summary' => $summary,
                'monthName' => $monthName, // Add it to the report data
            ];
        }

        return view('school.reports.hr.staff_attendance_summary', compact('reportData', 'departments', 'designations'));
    }

    /**
     * Export Staff Attendance Summary Report to PDF
     */
    public function exportStaffAttendanceSummary(Request $request)
    {
        try {
            $summary = $this->getStaffAttendanceSummaryData($request);
            
            $dataForPdf = [
                'summary' => $summary,
                'monthName' => \Carbon\Carbon::create()->month((int)$request->month)->format('F'),
                'year' => $request->year,
            ];

            $pdf = Pdf::loadView('school.reports.exports.staff_attendance_summary_pdf', $dataForPdf);
            return $pdf->download('staff-attendance-summary-'.now()->format('Y-m-d').'.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export staff attendance summary PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }
    /**
     * Private helper to get and process staff attendance summary
     */
    private function getStaffAttendanceSummaryData(Request $request)
    {
        // 1. Get filtered staff list
        $staffList = Staff::query()
            ->where('school_id', auth()->user()->school_id)
            ->with(['user'])
            ->when($request->filled('department_id'), function ($q) use ($request) {
                $q->where('department', Department::find($request->department_id)?->name ?? '');
            })
            ->when($request->filled('designation_id'), function ($q) use ($request) {
                $q->where('designation', Designation::find($request->designation_id)?->name ?? '');
            })
            ->get();
        
        // 2. Get all attendance records for the month for these staff members
        $attendances = \App\Models\StaffAttendance::whereIn('staff_id', $staffList->pluck('id'))
            ->whereMonth('attendance_date', $request->month)
            ->whereYear('attendance_date', $request->year)
            ->get()
            ->groupBy('staff_id');

        // 3. Process the summary for each staff member
        return $staffList->map(function ($staff) use ($attendances) {
            $staffAttendance = $attendances->get($staff->id, collect());
            
            return (object)[
                'staff' => $staff,
                'present' => $staffAttendance->where('status', 'Present')->count(),
                'absent' => $staffAttendance->where('status', 'Absent')->count(),
                'late' => $staffAttendance->where('status', 'Late')->count(),
                'half_day' => $staffAttendance->where('status', 'Half Day')->count(),
            ];
        });
    }

    /**
     * Employee Loans Report
     */
    public function staffLoansReport(Request $request)
    {
        $status = $request->input('status');
        $loans = \App\Models\StaffLoan::where('school_id', auth()->user()->school_id)
            ->with(['staff.user', 'repayments'])
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->get();

        $reportData = [
            'loans' => $loans,
            'total_loaned' => $loans->sum('loan_amount'),
            'total_outstanding' => $loans->sum('remaining_balance'),
        ];

        return view('school.reports.hr.staff_loans_report', compact('reportData'));
    }

    /**
     * Statutory Compliance Report
     */
    public function statutoryComplianceReport(Request $request)
    {
        $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'month' => 'required|string',
                'year' => 'required|numeric|digits:4',
            ]);

            $payroll = \App\Models\Payroll::where('school_id', auth()->user()->school_id)
                ->where('month', $request->month)
                ->where('year', $request->year)
                ->first();

            $items = collect();
            if ($payroll) {
                $items = \App\Models\PayrollItem::where('payroll_id', $payroll->id)
                    ->where('status', 'paid')
                    ->with('staff.user')
                    ->get();
            }

            $reportData = [
                'items' => $items,
                'total_pf' => $items->sum('pf_deduction'),
                'total_esi' => $items->sum('esi_deduction'),
                'total_pt' => $items->sum('pt_deduction'),
                'total_tds' => $items->sum('tds_deduction'),
            ];
        }

        return view('school.reports.hr.statutory_compliance', compact('reportData', 'months'));
    }

    /**
     * Export EPFO ECR Text File
     */
    public function exportPfECR(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'year' => 'required|numeric|digits:4',
        ]);

        $payroll = \App\Models\Payroll::where('school_id', auth()->user()->school_id)
            ->where('month', $request->month)
            ->where('year', $request->year)
            ->first();

        if (!$payroll) {
            return back()->with('error', 'No payroll found for the selected period.');
        }

        $items = \App\Models\PayrollItem::where('payroll_id', $payroll->id)
            ->where('status', 'paid')
            ->where('pf_deduction', '>', 0.00)
            ->with('staff.user')
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'No staff member has PF deductions in the selected month.');
        }

        $content = "";
        foreach ($items as $item) {
            $staff = $item->staff;
            $uan = $staff->uan_number ?? '123456789012'; // Fallback UAN if empty
            $name = strtoupper(substr(str_replace(' ', '', $staff->user->name), 0, 30));
            
            // EPF wages capped at basic wage or Rs. 15,000 as per regulation
            $wages = min($item->basic_salary, 15000.00); 
            $pfDeduction = round($wages * 0.12); // Standard 12% EPF
            $epsContribution = round($wages * 0.0833); // 8.33% EPS
            $diffContribution = $pfDeduction - $epsContribution; // 3.67% difference
            $ncpDays = $item->unpaid_leaves ?? 0;

            $content .= sprintf(
                "%s#~#%s#~#%.2f#~#%.2f#~#%.2f#~#%.2f#~#%.2f#~#%.2f#~#%.2f#~#%d#~#0\r\n",
                $uan,
                $name,
                $item->gross_salary,
                $wages,
                $wages,
                $wages,
                $pfDeduction,
                $epsContribution,
                $diffContribution,
                $ncpDays
            );
        }

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', "attachment; filename=\"PF_ECR_{$request->month}_{$request->year}.txt\"");
    }

    /**
     * Export ESIC Return CSV File
     */
    public function exportEsicReturn(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'year' => 'required|numeric|digits:4',
        ]);

        $payroll = \App\Models\Payroll::where('school_id', auth()->user()->school_id)
            ->where('month', $request->month)
            ->where('year', $request->year)
            ->first();

        if (!$payroll) {
            return back()->with('error', 'No payroll found for the selected period.');
        }

        $items = \App\Models\PayrollItem::where('payroll_id', $payroll->id)
            ->where('status', 'paid')
            ->where('esi_deduction', '>', 0.00)
            ->with('staff.user')
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'No staff member has ESI deductions in the selected month.');
        }

        $fileName = "ESIC_Return_{$request->month}_{$request->year}.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['IP Number', 'IP Name', 'No of Days worked for which wages are paid', 'Total Monthly Wages', 'Reason Code for Leaving service', 'Last Working Day'];

        $callback = function() use($items) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($items as $item) {
                $staff = $item->staff;
                $esicNo = $staff->esic_number ?? '1234567890';
                $name = strtoupper($staff->user->name);
                
                fputcsv($file, [
                    $esicNo,
                    $name,
                    $item->days_worked,
                    $item->gross_salary,
                    '0', // 0 means active service
                    ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Leave Balance Report
     */
    public function leaveBalanceReport(Request $request, \App\Services\LeaveBalanceService $leaveBalanceService)
    {
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        $reportData = null;

        if ($currentSession) {
            $staff = \App\Models\Staff::where('school_id', auth()->user()->school_id)
                ->with('user')
                ->get();

            $balances = [];
            foreach ($staff as $member) {
                $balances[$member->id] = $leaveBalanceService->getStaffBalances($member, $currentSession);
            }

            $reportData = [
                'staff' => $staff,
                'balances' => $balances,
                'leave_types' => \App\Models\LeaveType::where('school_id', auth()->user()->school_id)->get(),
            ];
        }

        return view('school.reports.hr.leave_balance', compact('reportData', 'currentSession'));
    }
}