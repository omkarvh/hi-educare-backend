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

    /**
     * Highly-detailed monthly view: for each staff member, every day of the month with
     * punch in/out, worked hours, source (app/biometric/qr) and location/device — plus
     * a monthly P/A/L/H tally and total worked hours. Separate from the compact
     * monthly_register matrix (which stays as-is).
     */
    private function generateMonthlyDetailedData(Request $request): array
    {
        $request->validate(['month' => 'required', 'year' => 'required']);
        $month = (int) $request->input('month');
        $year  = (int) $request->input('year');

        $staffMembers = $this->getStaffForDepartment($request);

        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate   = $startDate->copy()->endOfMonth();

        $attendances = StaffAttendance::whereIn('staff_id', $staffMembers->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])->get()
            ->groupBy('staff_id')
            ->map(fn ($r) => $r->keyBy(fn ($i) => Carbon::parse($i->attendance_date)->format('Y-m-d')));

        $period = CarbonPeriod::create($startDate, $endDate);

        $detailedData = $staffMembers->map(function ($staff) use ($attendances, $period) {
            $records = $attendances->get($staff->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            $totalMin = 0;

            $days = collect($period)->map(function ($date) use ($records, &$summary, &$totalMin) {
                $rec    = $records->get($date->format('Y-m-d'));
                $status = $rec->status ?? 'Absent';
                $char   = strtoupper(substr($status, 0, 1));
                if (array_key_exists($char, $summary)) {
                    $summary[$char]++;
                }
                $min = ($rec && $rec->punch_in_time && $rec->punch_out_time)
                    ? Carbon::parse($rec->punch_in_time)->diffInMinutes(Carbon::parse($rec->punch_out_time))
                    : 0;
                $totalMin += $min;

                return (object) [
                    'date'            => $date->format('d M'),
                    'weekday'         => $date->format('D'),
                    'is_weekend'      => $date->isWeekend(),
                    'has_record'      => (bool) $rec,
                    'status'          => $status,
                    'in'              => $rec?->punch_in_time ? Carbon::parse($rec->punch_in_time)->format('h:i A') : null,
                    'out'             => $rec?->punch_out_time ? Carbon::parse($rec->punch_out_time)->format('h:i A') : null,
                    'worked'          => $min ? intdiv($min, 60) . 'h ' . ($min % 60) . 'm' : null,
                    'source'          => $this->sourceLabel($rec?->method),
                    'device'          => $rec?->punch_in_device_uuid,
                    'location_status' => $rec?->location_status,
                    'mocked'          => (bool) ($rec?->punch_in_is_mocked),
                    'lat'             => $rec?->punch_in_lat,
                    'lng'             => $rec?->punch_in_lng,
                    'overridden'      => (bool) ($rec?->is_overridden),
                ];
            });

            return (object) [
                'staff'        => $staff,
                'days'         => $days,
                'summary'      => $summary,
                'worked_total' => intdiv($totalMin, 60) . 'h ' . ($totalMin % 60) . 'm',
            ];
        });

        return ['detailedData' => $detailedData, 'monthName' => $startDate->format('F'), 'year' => $year];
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
                'staff'   => $staff,
                'record'  => $record, // full row: punch times, method, device, location
                'status'  => $record->status ?? 'Absent',
                'remarks' => $record->remarks ?? 'No Record',
                'in'      => $record?->punch_in_time ? Carbon::parse($record->punch_in_time)->format('h:i A') : null,
                'out'     => $record?->punch_out_time ? Carbon::parse($record->punch_out_time)->format('h:i A') : null,
                'worked'  => $this->workedDuration($record),
                'source'  => $this->sourceLabel($record?->method),
                'device'  => $record?->punch_in_device_uuid,
                'ip'      => $record?->punch_in_ip,
                'mocked'  => (bool) ($record?->punch_in_is_mocked),
                'lat'     => $record?->punch_in_lat,
                'lng'     => $record?->punch_in_lng,
                'location_status' => $record?->location_status,
            ];
        });

        return ['dailyData' => $dailyData];
    }

    /** Human "worked" duration between first-in and last-out (e.g. "7h 45m"). */
    private function workedDuration(?StaffAttendance $record): ?string
    {
        if (!$record || !$record->punch_in_time || !$record->punch_out_time) {
            return null;
        }
        $mins = Carbon::parse($record->punch_in_time)->diffInMinutes(Carbon::parse($record->punch_out_time));
        return intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm';
    }

    /** How the punch was recorded, for the "Source" column. */
    private function sourceLabel(?string $method): string
    {
        return match ($method) {
            'app'       => 'Mobile App',
            'biometric' => 'Biometric',
            'qr'        => 'QR Scan',
            'manual'    => 'Manual',
            default     => $method ? ucfirst($method) : '—',
        };
    }
}