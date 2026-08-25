<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Models\School\BiometricDeviceUser;
use App\Models\School\BiometricLog;
use App\Services\Attendance\AttendancePunchService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Processes raw biometric logs into structured student/staff attendance records.
 *
 * ShouldBeUnique: Prevents duplicate instances — if this job is already in the queue
 * or currently executing, new dispatches are silently discarded. This is critical
 * because the scheduler dispatches this every 2 minutes, and we don't want stacking.
 *
 * The uniqueness lock lasts 120 seconds (uniqueFor), matching the scheduler interval.
 */
class ProcessBiometricAttendance implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    /** @var int Maximum logs to process per dispatch (reduced from 1000 to prevent long-running batches) */
    private const BATCH_LIMIT = 500;

    /** @var int Maximum execution time in seconds before the job is killed */
    public int $timeout = 120;

    /** @var int Number of seconds the unique lock should be held */
    public int $uniqueFor = 120;

    /** @var array<int, School> Cached school models keyed by school_id */
    private array $schoolCache = [];

    /** @var array<string, object|null> Cached user mappings keyed by "device_id|user_id" */
    private array $mappingCache = [];

    /** @var array<int, string> Cached per-device direction (in|out|auto) keyed by device_id */
    private array $directionCache = [];

    /** Shared attendance write engine (first-in/last-out) — resolved at handle time. */
    private ?AttendancePunchService $punch = null;

    public function __construct()
    {
        //
    }

    public function handle(): void
    {
        $this->punch = app(AttendancePunchService::class);

        $logs = BiometricLog::where('is_processed', false)
            ->orderBy('timestamp', 'asc')
            ->limit(self::BATCH_LIMIT)
            ->get();

        if ($logs->isEmpty()) {
            return;
        }

        // Pre-group logs by (resolved_user_key + date) for Scenario B fallback
        // We process each log individually but need group context when time windows are null
        $logsByUserDate = $this->groupLogsByUserDate($logs);

        $processedIds = [];

        foreach ($logs as $log) {
            $processedIds[] = $log->id;

            try {
                $this->processSingleLog($log, $logsByUserDate);
            } catch (\Throwable $e) {
                Log::error("Biometric Job Error (Log ID: {$log->id}): {$e->getMessage()}", [
                    'log_id' => $log->id,
                    'user_id' => $log->user_id,
                    'school_id' => $log->school_id,
                    'trace' => $e->getTraceAsString(),
                ]);
                // Continue to next log — do NOT stop the batch
            }
        }

        // Mark ALL fetched logs as processed (even failed/skipped ones) to prevent infinite re-processing
        if (!empty($processedIds)) {
            BiometricLog::whereIn('id', $processedIds)->update(['is_processed' => true]);
        }
    }

    /**
     * Group logs by "user_mapping_key|date" for Scenario B fallback.
     * Returns: ['device_id|bio_user_id|date' => Collection<BiometricLog>]
     */
    private function groupLogsByUserDate(Collection $logs): array
    {
        $grouped = [];
        foreach ($logs as $log) {
            $date = $log->timestamp->format('Y-m-d');
            $key = "{$log->biometric_device_id}|{$log->user_id}|{$date}";
            $grouped[$key][] = $log;
        }
        return $grouped;
    }

    /**
     * Get school from cache or DB.
     */
    private function getSchool(int $schoolId): ?School
    {
        if (!isset($this->schoolCache[$schoolId])) {
            $this->schoolCache[$schoolId] = School::find($schoolId);
        }
        return $this->schoolCache[$schoolId];
    }

    /**
     * Resolve user mapping (cached), falling back to direct Student/Staff table lookup.
     */
    private function resolveMapping(BiometricLog $log): ?object
    {
        $cacheKey = "{$log->biometric_device_id}|{$log->user_id}";

        if (!array_key_exists($cacheKey, $this->mappingCache)) {
            // 1. Try explicit device mapping via pivot
            $mapping = BiometricDeviceUser::where('biometric_device_id', $log->biometric_device_id)
                ->where('biometric_id', $log->user_id)
                ->first();

            if ($mapping) {
                // If found in pivot, return object with student_id and staff_id
                $this->mappingCache[$cacheKey] = (object) [
                    'student_id' => $mapping->student_id,
                    'staff_id' => $mapping->staff_id
                ];
            } else {
                // 2. Fallback: Search Students table directly by biometric_id
                $student = Student::where('biometric_id', $log->user_id)
                    ->where('school_id', $log->school_id)
                    ->first();

                if ($student) {
                    $this->mappingCache[$cacheKey] = (object) ['student_id' => $student->id, 'staff_id' => null];
                } else {
                    // 3. Fallback: Search Staff table directly by biometric_id
                    $staff = Staff::where('biometric_id', $log->user_id)
                        ->where('school_id', $log->school_id)
                        ->first();

                    if ($staff) {
                        $this->mappingCache[$cacheKey] = (object) ['student_id' => null, 'staff_id' => $staff->id];
                    } else {
                        // Unmapped or invalid
                        $this->mappingCache[$cacheKey] = null;
                    }
                }
            }
        }

        return $this->mappingCache[$cacheKey];
    }

    /**
     * Decide whether a punch is an IN or an OUT. Resolution order:
     *
     *   1. Per-DEVICE direction override — an entry gate set to "Check-IN only"
     *      is always IN, an exit gate always OUT, regardless of anything else.
     *   2. The school's punch mode:
     *        device → trust the in/out the machine sent (log->status)
     *        window → classify by the biometric_punch_* time windows
     *        auto   → smart first-in / last-out (returns 'auto')
     *      When the mode is unset we keep the LEGACY behaviour (window if the
     *      four windows are configured, else auto) so nothing changes silently.
     *
     * Returns: 'punch_in' | 'punch_out' | 'auto' | 'ignored'
     */
    private function determinePunchType(BiometricLog $log, School $school, array $logsByUserDate): string
    {
        // 1. Hardware role wins.
        $direction = $this->deviceDirection($log->biometric_device_id);
        if ($direction === 'in') {
            return 'punch_in';
        }
        if ($direction === 'out') {
            return 'punch_out';
        }

        // 2. School mode (with legacy fallback when unset).
        $mode = $school->biometric_punch_mode;
        if (!$mode) {
            $mode = $this->hasWindows($school) ? 'window' : 'auto';
        }

        if ($mode === 'device') {
            return $this->punchTypeFromDeviceStatus($log);
        }

        if ($mode === 'window' && $this->hasWindows($school)) {
            return $this->determinePunchTypeByWindow($log, $school);
        }

        // Smart fallback — AttendancePunchService decides first-in / last-out.
        return 'auto';
    }

    /** All four biometric punch windows configured? */
    private function hasWindows(School $school): bool
    {
        return (bool) ($school->biometric_punch_in_start
            && $school->biometric_punch_in_end
            && $school->biometric_punch_out_start
            && $school->biometric_punch_out_end);
    }

    /**
     * Map the device-reported punch state to IN/OUT.
     * ZK ATTLOG status (also our normalized JSON status):
     *   0 Check-In · 1 Check-Out · 2 Break-Out · 3 Break-In · 4 OT-In · 5 OT-Out
     */
    private function punchTypeFromDeviceStatus(BiometricLog $log): string
    {
        return in_array((int) $log->status, [1, 2, 5], true) ? 'punch_out' : 'punch_in';
    }

    /**
     * Per-device attendance direction (in|out|auto), cached for the batch.
     */
    private function deviceDirection(?int $deviceId): string
    {
        if (!$deviceId) {
            return 'auto';
        }
        if (!array_key_exists($deviceId, $this->directionCache)) {
            $this->directionCache[$deviceId] = \App\Models\School\BiometricDevice::where('id', $deviceId)
                ->value('direction') ?? 'auto';
        }
        return $this->directionCache[$deviceId];
    }

    /**
     * Scenario A: Determine punch type by comparing timestamp against configured windows.
     */
    private function determinePunchTypeByWindow(BiometricLog $log, School $school): string
    {
        $punchTime = $log->timestamp->format('H:i:s');

        $inStart = $school->biometric_punch_in_start;
        $inEnd = $school->biometric_punch_in_end;
        $outStart = $school->biometric_punch_out_start;
        $outEnd = $school->biometric_punch_out_end;

        if ($punchTime >= $inStart && $punchTime <= $inEnd) {
            return 'punch_in';
        }

        if ($punchTime >= $outStart && $punchTime <= $outEnd) {
            return 'punch_out';
        }

        // Outside both windows — ignore this log
        return 'ignored';
    }

    /**
     * Scenario B: Determine punch type by position in the day's log sequence.
     * First punch = in, last punch = out. If only 1 punch = in only.
     */
    private function determinePunchTypeByPosition(BiometricLog $log, array $logsByUserDate): string
    {
        $date = $log->timestamp->format('Y-m-d');
        $key = "{$log->biometric_device_id}|{$log->user_id}|{$date}";

        $dayLogs = $logsByUserDate[$key] ?? [];

        if (count($dayLogs) <= 1) {
            // Single punch in the day → punch in
            return 'punch_in';
        }

        // Sort by timestamp ascending (should already be sorted, but ensure)
        usort($dayLogs, fn($a, $b) => $a->timestamp <=> $b->timestamp);

        $firstLog = $dayLogs[0];
        $lastLog = end($dayLogs);

        if ($log->id === $firstLog->id) {
            return 'punch_in';
        }

        if ($log->id === $lastLog->id) {
            return 'punch_out';
        }

        // Middle punches — ignored (neither first nor last)
        return 'ignored';
    }

    /**
     * Build the human-readable "Punch Mode" remark from a raw log.
     */
    private function buildRemarks(BiometricLog $log): string
    {
        $rawData = json_decode($log->raw_data, true) ?? [];
        $actualMode = $rawData['modeofPunch'] ?? $rawData['ModeOfPunch'] ?? ($log->verification_mode == 4 ? 'Face' : 'Biometric');
        return 'Punch Mode: ' . ucfirst(strtolower((string) $actualMode));
    }

    /**
     * Process a single biometric log entry.
     */
    private function processSingleLog(BiometricLog $log, array $logsByUserDate): void
    {
        // 1. Resolve user mapping
        $mapping = $this->resolveMapping($log);

        if (!$mapping) {
            // Unmapped user — skip silently (already marked processed at batch level)
            return;
        }

        // 2. Get school settings
        $school = $this->getSchool($log->school_id);
        if (!$school) {
            Log::warning("Biometric Skip: School ID {$log->school_id} not found (Log ID: {$log->id})");
            return;
        }

        // 3. Determine punch type
        $punchType = $this->determinePunchType($log, $school, $logsByUserDate);

        if ($punchType === 'ignored') {
            return;
        }

        // 4. Route to student or staff handler
        $date = $log->timestamp->format('Y-m-d');

        if ($mapping->student_id) {
            $student = Student::with('currentSession')->find($mapping->student_id);
            if (!$student) {
                return;
            }

            $session = $student->currentSession;
            if (!$session) {
                Log::warning("Biometric Skip: Student {$student->id} has no active session (Log ID: {$log->id})");
                return;
            }

            $this->applyStudentAttendance($student, $session, $date, $log, $punchType, $school);
            return;
        }

        if ($mapping->staff_id) {
            $staff = Staff::find($mapping->staff_id);
            if (!$staff) {
                return;
            }

            $this->applyStaffAttendance($staff, $date, $log, $punchType, $school);
        }
    }

    /**
     * Apply punch to student attendance with first-in/last-out dedup.
     * Delegates to the shared AttendancePunchService (engine shared with QR attendance).
     */
    private function applyStudentAttendance(
        Student $student,
        mixed $session,
        string $date,
        BiometricLog $log,
        string $punchType,
        School $school
    ): void {
        $this->punch->applyStudentLogPunch(
            $student,
            $session,
            $log->timestamp,
            $punchType,
            'biometric',
            $this->buildRemarks($log),
            $log->id,
        );
    }

    /**
     * Apply punch to staff attendance with first-in/last-out dedup.
     * Delegates to the shared AttendancePunchService (engine shared with QR attendance).
     */
    private function applyStaffAttendance(
        Staff $staff,
        string $date,
        BiometricLog $log,
        string $punchType,
        School $school
    ): void {
        $this->punch->applyStaffLogPunch(
            $staff,
            $log->timestamp,
            $punchType,
            'biometric',
            $this->buildRemarks($log),
        );
    }
}
