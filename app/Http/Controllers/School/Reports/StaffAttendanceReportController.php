<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Staff;
use App\Models\StaffAttendance;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class StaffAttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::all();
        $reportData = null;
        $reportType = $request->input('report_type', 'monthly_register');

        if ($request->has('filter')) {
            $dataGeneratorMethod = 'generate' . Str::studly($reportType) . 'Data';

            if (method_exists($this, $dataGeneratorMethod)) {
                $reportData = $this->{$dataGeneratorMethod}($request);
            }
        }

        return view('school.reports.staff_attendance.index', [
            'departments' => $departments,
            'reportData' => $reportData,
            'reportType' => $reportType,
        ]);
    }

    public function export(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'monthly_register');
            $dataGeneratorMethod = 'generate' . Str::studly($reportType) . 'Data';

            if (!method_exists($this, $dataGeneratorMethod)) {
                return redirect()->back()->with('error', 'Invalid report type.');
            }

            $reportData = $this->{$dataGeneratorMethod}($request);
            $pdfView = 'school.reports.exports.staffattendance_' . str_replace('_', '', $reportType) . '_pdf';

            if (!view()->exists($pdfView)) {
                return redirect()->back()->with('error', 'PDF template not found.');
            }

            $dataForPdf = [
                'reportData' => $reportData,
                'request' => $request,
                'departmentName' => $request->department_id ? (Department::find($request->department_id)?->name ?? 'Unknown') : 'All Departments',
            ];

            if ($reportType === 'monthly_register') {
                $dataForPdf['monthName'] = Carbon::create()->month((int)$request->input('month'))->format('F');
                $dataForPdf['year'] = $request->input('year');
            }

            $pdf = PDF::loadView($pdfView, $dataForPdf);
            return $pdf->download("staff_attendance_{$reportType}_".now()->format('Y-m-d').".pdf");
        } catch (\Exception $e) {
            Log::error('Report: Failed to export staff attendance PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getStaffForDepartment(Request $request)
    {
        $query = Staff::query()->with('user');

        if ($request->filled('department_id')) {
            $query->where('department', Department::find($request->department_id)?->name ?? '');
        }

        return $query->orderBy('staff_id_card', 'asc')->get();
    }

    private function generateMonthlyRegisterData(Request $request): array
    {
        $request->validate(['month' => 'required', 'year' => 'required']);
        $month = (int)$request->input('month');
        $year = (int)$request->input('year');

        $staffMembers = $this->getStaffForDepartment($request);
        
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StaffAttendance::whereIn('staff_id', $staffMembers->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])->get()
            ->groupBy('staff_id')->map(fn($r) => $r->keyBy(fn($i) => $i->attendance_date->format('Y-m-d')));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);

        $attendanceData = $staffMembers->map(function ($staff) use ($attendances, $dateHeaders) {
            $records = $attendances->get($staff->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            $dailyData = collect($dateHeaders)->mapWithKeys(function ($date) use ($records, &$summary) {
                $rec = $records->get($date->format('Y-m-d'));
                $char = $rec ? strtoupper(substr($rec->status, 0, 1)) : '-';
                if (array_key_exists($char, $summary)) $summary[$char]++;
                return [$date->format('Y-m-d') => $char];
            });
            return (object)['staff' => $staff, 'daily_records' => $dailyData, 'summary' => $summary];
        });

        return ['attendanceData' => $attendanceData, 'dateHeaders' => $dateHeaders];
    }

    private function generateDailyReportData(Request $request): array
    {
        $request->validate(['date' => 'required|date_format:m/d/Y']);
        $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');
        
        $staffMembers = $this->getStaffForDepartment($request);

        $attendances = StaffAttendance::whereIn('staff_id', $staffMembers->pluck('id'))
            ->whereDate('attendance_date', $date)
            ->get()->keyBy('staff_id');

        $dailyData = $staffMembers->map(function($staff) use ($attendances) {
            $record = $attendances->get($staff->id);
            return (object)[
                'staff' => $staff,
                'status' => $record->status ?? 'Absent',
                'remarks' => $record->remarks ?? 'No Record',
            ];
        });
        
        return ['dailyData' => $dailyData];
    }
}