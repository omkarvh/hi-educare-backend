<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricLog;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceLiveLogController extends Controller
{
    /**
     * Display the Attendance Live Log page.
     */
    public function index(): \Illuminate\View\View
    {
        $schoolId = Auth::user()->school_id;

        $devices = BiometricDevice::where('school_id', $schoolId)
            ->select('id', 'name', 'ip_address', 'serial_number')
            ->orderBy('name')
            ->get();

        $classes = SchoolClass::where('school_id', $schoolId)
            ->orderedByLevel()
            ->get(['id', 'name']);

        return view('school.reports.attendance.live_log', compact('devices', 'classes'));
    }

    /**
     * AJAX data endpoint — returns unified punch log as JSON for DataTables.
     */
    public function data(Request $request): JsonResponse
    {
        $schoolId = Auth::user()->school_id;
        $date = $request->get('date', now()->format('Y-m-d'));
        $userType = $request->get('user_type', 'all'); // all|student|staff
        $deviceId = $request->get('device_id');
        $status = $request->get('status'); // check_in|check_out
        $search = $request->get('search');

        $records = collect();

        // ── 1. Biometric Logs ─────────────────────────────────────────
        $bioQuery = BiometricLog::where('biometric_logs.school_id', $schoolId)
            ->whereDate('biometric_logs.timestamp', $date)
            ->leftJoin('biometric_devices', 'biometric_logs.biometric_device_id', '=', 'biometric_devices.id')
            ->leftJoin('biometric_device_users', function ($join) {
                $join->on('biometric_logs.biometric_device_id', '=', 'biometric_device_users.biometric_device_id')
                    ->on('biometric_logs.user_id', '=', 'biometric_device_users.biometric_id');
            })
            ->select([
                'biometric_logs.id',
                'biometric_logs.timestamp',
                'biometric_logs.user_id as bio_user_id',
                'biometric_logs.status as punch_status',
                'biometric_logs.verification_mode',
                'biometric_logs.is_processed',
                'biometric_logs.biometric_device_id',
                'biometric_devices.name as device_name',
                'biometric_devices.ip_address as device_ip',
                'biometric_devices.serial_number as device_serial',
                'biometric_device_users.student_id',
                'biometric_device_users.staff_id',
            ]);

        if ($deviceId) {
            $bioQuery->where('biometric_logs.biometric_device_id', $deviceId);
        }

        if ($status === 'check_in') {
            $bioQuery->where('biometric_logs.status', 0);
        } elseif ($status === 'check_out') {
            $bioQuery->where('biometric_logs.status', 1);
        }

        $bioLogs = $bioQuery->orderByDesc('biometric_logs.timestamp')->limit(2000)->get();

        // Pre-load user data for resolution
        $studentIds = $bioLogs->pluck('student_id')->filter()->unique()->values()->toArray();
        $staffIds = $bioLogs->pluck('staff_id')->filter()->unique()->values()->toArray();

        // Fallback: collect unmapped bio user IDs
        $unmappedBioIds = $bioLogs->filter(fn($l) => !$l->student_id && !$l->staff_id)->pluck('bio_user_id')->unique()->values()->toArray();

        // Fallback resolution via students.biometric_id / staff.biometric_id
        $fallbackStudents = [];
        $fallbackStaff = [];
        if (!empty($unmappedBioIds)) {
            $fallbackStudents = Student::where('school_id', $schoolId)
                ->whereIn('biometric_id', $unmappedBioIds)
                ->with(['currentSession.schoolClass', 'currentSession.section'])
                ->get()
                ->keyBy('biometric_id');

            $remainingIds = array_diff($unmappedBioIds, $fallbackStudents->keys()->toArray());
            if (!empty($remainingIds)) {
                $fallbackStaff = Staff::where('school_id', $schoolId)
                    ->whereIn('biometric_id', $remainingIds)
                    ->with('user')
                    ->get()
                    ->keyBy('biometric_id');
            }
        }

        // Load mapped students/staff
        $studentsMap = Student::whereIn('id', $studentIds)
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->get()
            ->keyBy('id');

        $staffMap = Staff::whereIn('id', $staffIds)
            ->with('user')
            ->get()
            ->keyBy('id');

        foreach ($bioLogs as $log) {
            $row = $this->resolveLogRow($log, $studentsMap, $staffMap, $fallbackStudents, $fallbackStaff);

            if ($userType !== 'all' && $row['user_type_raw'] !== $userType) {
                continue;
            }
            if ($search && !$this->matchesSearch($row, $search)) {
                continue;
            }

            $records->push($row);
        }

        // ── 2. Manual Student Attendance ──────────────────────────────
        if (!$deviceId) { // Manual entries have no device
            if ($userType === 'all' || $userType === 'student') {
                $manualStudents = StudentAttendance::where('student_attendances.school_id', $schoolId)
                    ->whereDate('attendance_date', $date)
                    ->where('method', 'manual')
                    ->with(['student.currentSession.schoolClass', 'student.currentSession.section'])
                    ->get();

                foreach ($manualStudents as $att) {
                    if (!$att->student) {
                        continue;
                    }

                    $session = $att->student->currentSession;
                    $className = $session && $session->schoolClass ? $session->schoolClass->name : '';
                    $sectionName = $session && $session->section ? $session->section->name : '';

                    // Produce punch-in row if exists
                    if ($att->punch_in_time) {
                        $row = $this->buildManualRow(
                            $att,
                            $att->punch_in_time,
                            'Check-In',
                            'student',
                            $att->student->first_name . ' ' . $att->student->last_name,
                            trim($className . ' - ' . $sectionName, ' - '),
                            $att->student->admission_no ?? '',
                            $att->status
                        );
                        if (!$search || $this->matchesSearch($row, $search)) {
                            if (!$status || $status === 'check_in') {
                                $records->push($row);
                            }
                        }
                    }

                    // Produce punch-out row if exists
                    if ($att->punch_out_time) {
                        $row = $this->buildManualRow(
                            $att,
                            $att->punch_out_time,
                            'Check-Out',
                            'student',
                            $att->student->first_name . ' ' . $att->student->last_name,
                            trim($className . ' - ' . $sectionName, ' - '),
                            $att->student->admission_no ?? '',
                            $att->status
                        );
                        if (!$search || $this->matchesSearch($row, $search)) {
                            if (!$status || $status === 'check_out') {
                                $records->push($row);
                            }
                        }
                    }

                    // If no punch times, still show the attendance entry
                    if (!$att->punch_in_time && !$att->punch_out_time) {
                        $row = $this->buildManualRow(
                            $att,
                            $att->created_at,
                            $att->status === 'Absent' ? 'Absent' : 'Marked',
                            'student',
                            $att->student->first_name . ' ' . $att->student->last_name,
                            trim($className . ' - ' . $sectionName, ' - '),
                            $att->student->admission_no ?? '',
                            $att->status
                        );
                        if (!$search || $this->matchesSearch($row, $search)) {
                            $records->push($row);
                        }
                    }
                }
            }

            // ── 3. Manual Staff Attendance ────────────────────────────
            if ($userType === 'all' || $userType === 'staff') {
                $manualStaff = StaffAttendance::where('staff_attendances.school_id', $schoolId)
                    ->whereDate('attendance_date', $date)
                    ->where('method', 'manual')
                    ->with('staff.user')
                    ->get();

                foreach ($manualStaff as $att) {
                    if (!$att->staff) {
                        continue;
                    }

                    $staffName = $att->staff->user ? $att->staff->user->name : 'Unknown';
                    $designation = $att->staff->designation ?? 'Staff';

                    if ($att->punch_in_time) {
                        $row = $this->buildManualRow($att, $att->punch_in_time, 'Check-In', 'staff', $staffName, $designation, '', $att->status);
                        if (!$search || $this->matchesSearch($row, $search)) {
                            if (!$status || $status === 'check_in') {
                                $records->push($row);
                            }
                        }
                    }

                    if ($att->punch_out_time) {
                        $row = $this->buildManualRow($att, $att->punch_out_time, 'Check-Out', 'staff', $staffName, $designation, '', $att->status);
                        if (!$search || $this->matchesSearch($row, $search)) {
                            if (!$status || $status === 'check_out') {
                                $records->push($row);
                            }
                        }
                    }

                    if (!$att->punch_in_time && !$att->punch_out_time) {
                        $row = $this->buildManualRow($att, $att->created_at, $att->status === 'Absent' ? 'Absent' : 'Marked', 'staff', $staffName, $designation, '', $att->status);
                        if (!$search || $this->matchesSearch($row, $search)) {
                            $records->push($row);
                        }
                    }
                }
            }
        }

        // Sort everything by timestamp descending
        $sorted = $records->sortByDesc('sort_ts')->values();

        return response()->json(['data' => $sorted]);
    }

    /**
     * Export CSV with date range support.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $schoolId = Auth::user()->school_id;
        $dateFrom = $request->get('date_from', now()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $userType = $request->get('user_type', 'all');
        $deviceId = $request->get('device_id');

        $filename = 'attendance_live_log_' . $dateFrom . '_to_' . $dateTo . '.csv';

        return response()->streamDownload(function () use ($schoolId, $dateFrom, $dateTo, $userType, $deviceId) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, [
                'Timestamp', 'User Name', 'User Type', 'Detail (Class/Designation)',
                'ID / Adm No', 'Status', 'Method', 'Device Name', 'Device IP',
                'Device Serial', 'Verification', 'Processed',
            ]);

            // Iterate each date in range
            $start = Carbon::parse($dateFrom);
            $end = Carbon::parse($dateTo);

            for ($currentDate = $start->copy(); $currentDate->lte($end); $currentDate->addDay()) {
                $dateStr = $currentDate->format('Y-m-d');

                // Biometric logs
                $bioLogs = BiometricLog::where('biometric_logs.school_id', $schoolId)
                    ->whereDate('biometric_logs.timestamp', $dateStr)
                    ->leftJoin('biometric_devices', 'biometric_logs.biometric_device_id', '=', 'biometric_devices.id')
                    ->leftJoin('biometric_device_users', function ($join) {
                        $join->on('biometric_logs.biometric_device_id', '=', 'biometric_device_users.biometric_device_id')
                            ->on('biometric_logs.user_id', '=', 'biometric_device_users.biometric_id');
                    })
                    ->select([
                        'biometric_logs.id', 'biometric_logs.timestamp', 'biometric_logs.user_id as bio_user_id',
                        'biometric_logs.status as punch_status', 'biometric_logs.verification_mode',
                        'biometric_logs.is_processed', 'biometric_logs.biometric_device_id',
                        'biometric_devices.name as device_name', 'biometric_devices.ip_address as device_ip',
                        'biometric_devices.serial_number as device_serial',
                        'biometric_device_users.student_id', 'biometric_device_users.staff_id',
                    ])
                    ->when($deviceId, fn($q) => $q->where('biometric_logs.biometric_device_id', $deviceId))
                    ->orderByDesc('biometric_logs.timestamp')
                    ->get();

                // Resolve mappings
                $studentIds = $bioLogs->pluck('student_id')->filter()->unique()->values()->toArray();
                $staffIds = $bioLogs->pluck('staff_id')->filter()->unique()->values()->toArray();
                $unmappedBioIds = $bioLogs->filter(fn($l) => !$l->student_id && !$l->staff_id)->pluck('bio_user_id')->unique()->values()->toArray();

                $fallbackStudents = !empty($unmappedBioIds)
                    ? Student::where('school_id', $schoolId)->whereIn('biometric_id', $unmappedBioIds)->with(['currentSession.schoolClass', 'currentSession.section'])->get()->keyBy('biometric_id')
                    : collect();
                $remainingIds = !empty($unmappedBioIds) ? array_diff($unmappedBioIds, $fallbackStudents->keys()->toArray()) : [];
                $fallbackStaff = !empty($remainingIds)
                    ? Staff::where('school_id', $schoolId)->whereIn('biometric_id', $remainingIds)->with('user')->get()->keyBy('biometric_id')
                    : collect();

                $studentsMap = Student::whereIn('id', $studentIds)->with(['currentSession.schoolClass', 'currentSession.section'])->get()->keyBy('id');
                $staffMap = Staff::whereIn('id', $staffIds)->with('user')->get()->keyBy('id');

                foreach ($bioLogs as $log) {
                    $row = $this->resolveLogRow($log, $studentsMap, $staffMap, $fallbackStudents, $fallbackStaff);
                    if ($userType !== 'all' && $row['user_type_raw'] !== $userType) {
                        continue;
                    }
                    fputcsv($handle, [
                        $row['timestamp'], $row['user_name'], $row['user_type'], $row['user_detail'],
                        $row['user_id_display'], $row['punch_status'], $row['method'], $row['device_name'],
                        $row['device_ip'], $row['device_serial'], $row['verification'], $row['processed'],
                    ]);
                }

                // Manual entries (skip if device filter is set)
                if (!$deviceId) {
                    if ($userType === 'all' || $userType === 'student') {
                        $manualStudents = StudentAttendance::where('school_id', $schoolId)
                            ->whereDate('attendance_date', $dateStr)->where('method', 'manual')
                            ->with(['student.currentSession.schoolClass', 'student.currentSession.section'])->get();
                        foreach ($manualStudents as $att) {
                            if (!$att->student) { continue; }
                            $session = $att->student->currentSession;
                            $detail = trim(($session && $session->schoolClass ? $session->schoolClass->name : '') . ' - ' . ($session && $session->section ? $session->section->name : ''), ' - ');
                            $name = $att->student->first_name . ' ' . $att->student->last_name;
                            $ts = $att->punch_in_time ?? $att->punch_out_time ?? $att->created_at;
                            fputcsv($handle, [
                                Carbon::parse($ts)->format('Y-m-d H:i:s'), $name, 'Student', $detail,
                                $att->student->admission_no ?? '', $att->status, 'Manual', 'Manual Entry', '', '', 'N/A', 'N/A',
                            ]);
                        }
                    }
                    if ($userType === 'all' || $userType === 'staff') {
                        $manualStaff = StaffAttendance::where('school_id', $schoolId)
                            ->whereDate('attendance_date', $dateStr)->where('method', 'manual')
                            ->with('staff.user')->get();
                        foreach ($manualStaff as $att) {
                            if (!$att->staff) { continue; }
                            $name = $att->staff->user ? $att->staff->user->name : 'Unknown';
                            $ts = $att->punch_in_time ?? $att->punch_out_time ?? $att->created_at;
                            fputcsv($handle, [
                                Carbon::parse($ts)->format('Y-m-d H:i:s'), $name, 'Staff', $att->staff->designation ?? 'Staff',
                                '', $att->status, 'Manual', 'Manual Entry', '', '', 'N/A', 'N/A',
                            ]);
                        }
                    }
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ─── Private Helpers ──────────────────────────────────────────────

    /**
     * Resolve a biometric log row to a unified output array.
     *
     * @param mixed $log
     * @param \Illuminate\Support\Collection $studentsMap
     * @param \Illuminate\Support\Collection $staffMap
     * @param \Illuminate\Support\Collection|array $fallbackStudents
     * @param \Illuminate\Support\Collection|array $fallbackStaff
     * @return array<string, mixed>
     */
    private function resolveLogRow(
        mixed $log,
        \Illuminate\Support\Collection $studentsMap,
        \Illuminate\Support\Collection $staffMap,
        \Illuminate\Support\Collection|array $fallbackStudents,
        \Illuminate\Support\Collection|array $fallbackStaff
    ): array {
        $userName = 'Unknown (ID: ' . $log->bio_user_id . ')';
        $userType = 'unknown';
        $userDetail = '';
        $userIdDisplay = $log->bio_user_id;

        // Try explicit mapping first
        if ($log->student_id && $studentsMap->has($log->student_id)) {
            $student = $studentsMap->get($log->student_id);
            $userName = $student->first_name . ' ' . $student->last_name;
            $userType = 'student';
            $session = $student->currentSession;
            $userDetail = ($session && $session->schoolClass ? $session->schoolClass->name : '') .
                          ($session && $session->section ? ' - ' . $session->section->name : '');
            $userIdDisplay = $student->admission_no ?? $log->bio_user_id;
        } elseif ($log->staff_id && $staffMap->has($log->staff_id)) {
            $staff = $staffMap->get($log->staff_id);
            $userName = $staff->user ? $staff->user->name : 'Unknown Staff';
            $userType = 'staff';
            $userDetail = $staff->designation ?? 'Staff';
            $userIdDisplay = $log->bio_user_id;
        } elseif (isset($fallbackStudents[$log->bio_user_id])) {
            $student = $fallbackStudents[$log->bio_user_id];
            $userName = $student->first_name . ' ' . $student->last_name;
            $userType = 'student';
            $session = $student->currentSession;
            $userDetail = ($session && $session->schoolClass ? $session->schoolClass->name : '') .
                          ($session && $session->section ? ' - ' . $session->section->name : '');
            $userIdDisplay = $student->admission_no ?? $log->bio_user_id;
        } elseif (isset($fallbackStaff[$log->bio_user_id])) {
            $staff = $fallbackStaff[$log->bio_user_id];
            $userName = $staff->user ? $staff->user->name : 'Unknown Staff';
            $userType = 'staff';
            $userDetail = $staff->designation ?? 'Staff';
        }

        $verificationLabel = match ((int) ($log->verification_mode ?? 1)) {
            1 => 'Fingerprint',
            4 => 'Face',
            15 => 'Card',
            default => 'Unknown',
        };

        $timestamp = Carbon::parse($log->timestamp);

        return [
            'id'             => 'bio_' . $log->id,
            'timestamp'      => $timestamp->format('d M Y, h:i:s A'),
            'sort_ts'        => $timestamp->format('Y-m-d H:i:s'),
            'user_name'      => $userName,
            'user_type'      => ucfirst($userType),
            'user_type_raw'  => $userType,
            'user_detail'    => $userDetail,
            'user_id_display' => $userIdDisplay,
            'punch_status'   => $log->punch_status == 0 ? 'Check-In' : 'Check-Out',
            'method'         => 'Biometric',
            'device_name'    => $log->device_name ?? 'Unknown Device',
            'device_ip'      => $log->device_ip ?? '',
            'device_serial'  => $log->device_serial ?? '',
            'device_id'      => $log->biometric_device_id,
            'verification'   => $verificationLabel,
            'processed'      => $log->is_processed ? 'Yes' : 'Pending',
        ];
    }

    /**
     * Build a unified row from a manual attendance entry.
     *
     * @param StudentAttendance|StaffAttendance $att
     * @param mixed $timestamp
     * @param string $punchStatus
     * @param string $userTypeRaw
     * @param string $userName
     * @param string $userDetail
     * @param string $userIdDisplay
     * @param string $attStatus
     * @return array<string, mixed>
     */
    private function buildManualRow(
        mixed $att,
        mixed $timestamp,
        string $punchStatus,
        string $userTypeRaw,
        string $userName,
        string $userDetail,
        string $userIdDisplay,
        string $attStatus
    ): array {
        $ts = Carbon::parse($timestamp);

        return [
            'id'              => 'manual_' . $att->id . '_' . Str::slug($punchStatus),
            'timestamp'       => $ts->format('d M Y, h:i:s A'),
            'sort_ts'         => $ts->format('Y-m-d H:i:s'),
            'user_name'       => $userName,
            'user_type'       => ucfirst($userTypeRaw),
            'user_type_raw'   => $userTypeRaw,
            'user_detail'     => $userDetail,
            'user_id_display' => $userIdDisplay,
            'punch_status'    => $punchStatus,
            'method'          => 'Manual',
            'device_name'     => 'Manual Entry',
            'device_ip'       => '',
            'device_serial'   => '',
            'device_id'       => null,
            'verification'    => 'N/A',
            'processed'       => 'N/A',
        ];
    }

    /**
     * Check if a row matches the free-text search term.
     *
     * @param array<string, mixed> $row
     * @param string $search
     * @return bool
     */
    private function matchesSearch(array $row, string $search): bool
    {
        $search = strtolower($search);
        $haystack = strtolower(implode(' ', [
            $row['user_name'], $row['user_detail'], $row['user_id_display'],
            $row['device_name'], $row['method'],
        ]));

        return str_contains($haystack, $search);
    }
}
