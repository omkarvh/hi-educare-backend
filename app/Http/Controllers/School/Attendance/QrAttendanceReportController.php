<?php

namespace App\Http\Controllers\School\Attendance;

use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report for attendance captured via the QR / barcode scan station (method='qr').
 * Covers both students and staff, with date-range, type and status filters and CSV export.
 */
class QrAttendanceReportController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        [$from, $to, $type, $status, $search] = $this->filters($request);

        $rows = $this->collect($from, $to, $type, $status, $search);

        $summary = [
            'total'    => $rows->count(),
            'students' => $rows->where('type', 'Student')->count(),
            'staff'    => $rows->where('type', 'Staff')->count(),
            'present'  => $rows->where('status', 'Present')->count(),
            'late'     => $rows->where('status', 'Late')->count(),
            'complete' => $rows->whereNotNull('out')->count(),
        ];

        // Simple manual pagination over the in-memory collection.
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 50;
        $paged = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('school.attendance.qr.report', [
            'rows'     => $paged,
            'summary'  => $summary,
            'from'     => $from->format('Y-m-d'),
            'to'       => $to->format('Y-m-d'),
            'type'     => $type,
            'status'   => $status,
            'search'   => $search,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$from, $to, $type, $status, $search] = $this->filters($request);
        $rows = $this->collect($from, $to, $type, $status, $search);

        $filename = 'qr_attendance_' . $from->format('Ymd') . '_to_' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
            fputcsv($handle, ['Date', 'Name', 'Type', 'Class / Designation', 'Adm / Staff ID', 'In', 'Out', 'Duration', 'Status']);
            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r['date'], $r['name'], $r['type'], $r['detail'], $r['code'],
                    $r['in'] ?? '', $r['out'] ?? '', $r['duration'], $r['status'],
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0:Carbon,1:Carbon,2:string,3:?string,4:?string} */
    private function filters(Request $request): array
    {
        // While pinned to another session, default the range to that session's
        // dates instead of today (explicit date filters always win).
        $window = \App\Support\AcademicContext::getSessionId()
            ? \App\Support\AcademicContext::effectiveWindow()
            : null;

        $from = $request->filled('date_from') ? Carbon::parse($request->date_from)->startOfDay() : ($window[0] ?? Carbon::today());
        $to   = $request->filled('date_to') ? Carbon::parse($request->date_to)->endOfDay() : ($window[1] ?? Carbon::today()->endOfDay());
        if ($to->lt($from)) {
            $to = $from->copy()->endOfDay();
        }
        $type   = in_array($request->get('type'), ['student', 'staff'], true) ? $request->get('type') : 'all';
        $status = in_array($request->get('status'), ['Present', 'Late', 'Half Day', 'Absent'], true) ? $request->get('status') : null;
        $search = $request->filled('search') ? trim((string) $request->get('search')) : null;

        return [$from, $to, $type, $status, $search];
    }

    private function collect(Carbon $from, Carbon $to, string $type, ?string $status, ?string $search): \Illuminate\Support\Collection
    {
        $schoolId = (int) Auth::user()->school_id;
        $rows = collect();

        if ($type === 'all' || $type === 'student') {
            $students = StudentAttendance::where('school_id', $schoolId)
                ->where('method', 'qr')
                ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
                ->when($status, fn($q) => $q->where('status', $status))
                ->with(['student.currentSession.schoolClass', 'student.currentSession.section'])
                ->orderByDesc('attendance_date')
                ->get();

            foreach ($students as $att) {
                if (!$att->student) {
                    continue;
                }
                $session = $att->student->currentSession;
                $detail = trim(
                    ($session?->schoolClass?->name ?? '') . ' - ' . ($session?->section?->name ?? ''),
                    ' -'
                );
                $rows->push($this->row(
                    $att,
                    'Student',
                    $att->student->full_name,
                    $detail,
                    $att->student->admission_no ?? ''
                ));
            }
        }

        if ($type === 'all' || $type === 'staff') {
            $staff = StaffAttendance::where('school_id', $schoolId)
                ->where('method', 'qr')
                ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
                ->when($status, fn($q) => $q->where('status', $status))
                ->with('staff.user')
                ->orderByDesc('attendance_date')
                ->get();

            foreach ($staff as $att) {
                if (!$att->staff) {
                    continue;
                }
                $rows->push($this->row(
                    $att,
                    'Staff',
                    $att->staff->user?->name ?? 'Unknown',
                    $att->staff->designation ?? 'Staff',
                    $att->staff->staff_id_card ?? $att->staff->employee_code ?? ''
                ));
            }
        }

        if ($search) {
            $needle = strtolower($search);
            $rows = $rows->filter(fn($r) => str_contains(
                strtolower($r['name'] . ' ' . $r['detail'] . ' ' . $r['code']),
                $needle
            ))->values();
        }

        return $rows->sortByDesc('sort')->values();
    }

    private function row($att, string $type, string $name, string $detail, string $code): array
    {
        $in  = $att->punch_in_time ? Carbon::parse($att->punch_in_time) : null;
        $out = $att->punch_out_time ? Carbon::parse($att->punch_out_time) : null;

        $duration = ($in && $out) ? $in->diff($out)->format('%hh %im') : '';

        return [
            'sort'     => Carbon::parse($att->attendance_date)->format('Y-m-d') . ' ' . ($in?->format('H:i:s') ?? '00:00:00'),
            'date'     => Carbon::parse($att->attendance_date)->format('d M Y'),
            'name'     => $name,
            'type'     => $type,
            'detail'   => $detail,
            'code'     => $code,
            'in'       => $in?->format('h:i A'),
            'out'      => $out?->format('h:i A'),
            'duration' => $duration,
            'status'   => $att->status,
        ];
    }
}
