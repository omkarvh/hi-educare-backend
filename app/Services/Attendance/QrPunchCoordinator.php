<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Exceptions\QrResolveException;
use App\Models\QrAttendanceSetting;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Models\QrScanAudit;
use App\Models\StaffAttendance;
use App\Models\StudentAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The single decision point for "who may mark whom" via a QR scan, shared by the web
 * kiosk and the staff-app scanner so the cooldown, timezone and security guards can
 * never drift between them (§5 / §4A of docs/qr-attendance-staff-app-scanner-plan.md).
 *
 * Two layers:
 *   - MECHANICS: schoolNow(), applyPunch() — timezone, the anti-double-scan cooldown,
 *     resolve-id-to-model, the punch, response shaping. The web kiosk (a trusted
 *     on-campus station) uses only these; its policy is expressed by route middleware.
 *   - POLICY: authorizeAndPunch() — the mobile-scanner path. Adds the scope clamp,
 *     the self-mark block, staff-marking gate, mock-GPS / geofence checks and
 *     offline-queue scanned_at validation on top of the mechanics.
 */
class QrPunchCoordinator
{
    /** Reject reasons — stable machine-readable strings for the app to colour on. */
    public const CANNOT_SELF_MARK   = 'cannot_self_mark';
    public const STAFF_NOT_ALLOWED  = 'staff_not_allowed';
    public const OUT_OF_SCOPE       = 'out_of_scope';
    public const MOCK_LOCATION      = 'mock_location';
    public const LOCATION_REQUIRED  = 'location_required';
    public const CAMPUS_NOT_SET     = 'campus_not_configured';
    public const OFF_CAMPUS         = 'off_campus';
    public const STALE_SCAN         = 'stale_scan';

    /** How far in the future a client clock may be and still be trusted. */
    private const FUTURE_SKEW_SECONDS = 120;

    public function __construct(
        private QrTokenService $tokens,
        private AttendancePunchService $punch,
    ) {}

    // ── POLICY (mobile scanner) ───────────────────────────────────────────────

    /**
     * Authorise a resolved scan against the operator, then punch. All security
     * decisions live here so both the resolve preview and the write agree.
     *
     * @param array{type:string,id:int,model:Student|Staff} $resolved
     * @return array{ok:bool,reason?:string,message?:string,punch?:array}
     */
    public function authorizeAndPunch(QrAttendanceSetting $setting, array $resolved, QrPunchContext $ctx): array
    {
        $operator = $ctx->operator;
        $schoolId = (int) $operator->school_id;
        $type     = $resolved['type'];
        $id       = (int) $resolved['id'];

        // Every guard funnels through here, so a denied scan is always audited.
        if ($deny = $this->guard($resolved, $ctx)) {
            $this->auditDenied($operator, $type, $id, $deny['reason'], $ctx);
            return $deny;
        }

        // scanned_at already validated in guard(); re-resolve the Carbon to write.
        $at = $this->resolveScannedAt($schoolId, $ctx->scannedAt) ?: $this->schoolNow($schoolId);

        $result = $this->applyPunch($setting, $schoolId, $type, $id, $ctx->statusOverride, $at);

        $this->audit($operator, $type, $id, $this->punchResultLabel($result), $ctx);

        return ['ok' => true, 'punch' => $result];
    }

    /**
     * Run every security guard in order; return the first denial, or null to proceed.
     *
     * @param array{type:string,id:int,model:Student|Staff} $resolved
     */
    private function guard(array $resolved, QrPunchContext $ctx): ?array
    {
        $operator = $ctx->operator;
        $schoolId = (int) $operator->school_id;
        $type     = $resolved['type'];
        $model    = $resolved['model'];

        // 1. Marking STAFF is a distinct, rarely-granted intent — and never yourself.
        if ($type === 'staff') {
            if (!$operator->can('qr_attendance.mark.staff')) {
                return $this->deny(self::STAFF_NOT_ALLOWED, __('You are not allowed to mark staff attendance.'));
            }
            if ($model->user_id !== null && (int) $model->user_id === (int) $operator->id) {
                // Self-attendance has exactly one legitimate, geofenced path
                // (SelfAttendanceController) — the scanner is not it. No permission
                // overrides this.
                return $this->deny(self::CANNOT_SELF_MARK, __('You cannot mark your own attendance here.'));
            }
        }

        // 2. Student scope: a whole-school operator (qr_attendance.mark) may mark any
        //    student; otherwise the classroom operator (qr_attendance.mark.own) is
        //    clamped to their allotted sections, whatever id the client sent.
        if ($type === 'student' && !$operator->can('qr_attendance.mark')) {
            if (!$this->studentInOperatorScope($operator, $model)) {
                return $this->deny(self::OUT_OF_SCOPE, __('This student is not in one of your classes.'));
            }
        }

        // 3. Location / device attestation (reuses the self-punch rules).
        if ($ctx->isMocked) {
            return $this->deny(self::MOCK_LOCATION, __('Mock/fake location detected. Turn off location spoofing and try again.'));
        }
        if ($geoError = $this->checkGeofence($schoolId, $ctx)) {
            return $geoError;
        }

        // 4. Offline-queue timestamp: reject a stale or future-dated queued scan.
        if ($this->resolveScannedAt($schoolId, $ctx->scannedAt) === false) {
            return $this->deny(self::STALE_SCAN, __('This scan is no longer valid for today and was not recorded.'));
        }

        return null;
    }

    /** A resolve-time preview of the scope decision, so the app can grey out a card. */
    public function operatorMayMark(User $operator, string $type, Student|Staff $model): bool
    {
        if ($type === 'staff') {
            return $operator->can('qr_attendance.mark.staff')
                && !($model->user_id !== null && (int) $model->user_id === (int) $operator->id);
        }
        if ($operator->can('qr_attendance.mark')) {
            return true;
        }
        return $operator->can('qr_attendance.mark.own')
            && $this->studentInOperatorScope($operator, $model);
    }

    // ── MECHANICS (shared with the web kiosk) ─────────────────────────────────

    /**
     * Shared write path: anti-double-scan cooldown → resolve id to model → punch →
     * response shaping. Identity is re-validated here; the caller's type/id are only
     * trusted after this school-scoped lookup succeeds.
     *
     * @return array{status:int,action?:string,time?:string,msg:string}
     */
    public function applyPunch(QrAttendanceSetting $setting, int $schoolId, string $type, int $id, ?string $status = null, ?Carbon $at = null): array
    {
        $at ??= $this->schoolNow($schoolId);

        $cooldown = (int) $setting->scan_cooldown_seconds;
        $cacheKey = "qr_punch_cd:{$schoolId}:{$type}:{$id}";
        if ($cooldown > 0 && Cache::has($cacheKey)) {
            return ['status' => 2, 'msg' => __('Please wait a moment before scanning again.')];
        }

        if ($type === 'student') {
            $student = Student::where('school_id', $schoolId)->where('status', 'active')->find($id);
            if (!$student) {
                return ['status' => 0, 'msg' => $this->reasonMessage(QrResolveException::NOT_FOUND)];
            }
            $result = $this->punch->punchStudent($student, $at, 'qr', $status);
        } else {
            $staff = Staff::where('school_id', $schoolId)->find($id);
            if (!$staff) {
                return ['status' => 0, 'msg' => $this->reasonMessage(QrResolveException::NOT_FOUND)];
            }
            $result = $this->punch->punchStaff($staff, $at, 'qr', $status);
        }

        if ($cooldown > 0) {
            Cache::put($cacheKey, true, $cooldown);
        }

        return $this->punchResponse($result['result'], $at);
    }

    /** "Now" in the school's own timezone, so a punch lands on the school's calendar date. */
    public function schoolNow(int $schoolId): Carbon
    {
        $school = School::find($schoolId);

        return Carbon::now($school->timezone ?? config('app.timezone'));
    }

    public function punchResponse(string $result, ?Carbon $at = null): array
    {
        $time = ($at ?: Carbon::now())->format('h:i A');

        return match ($result) {
            AttendancePunchService::MARKED_IN        => ['status' => 1, 'action' => 'in',  'time' => $time, 'msg' => __('Attendance marked: IN.')],
            AttendancePunchService::MARKED_OUT       => ['status' => 1, 'action' => 'out', 'time' => $time, 'msg' => __('Attendance marked: OUT.')],
            AttendancePunchService::ALREADY_COMPLETE => ['status' => 2, 'action' => 'complete', 'msg' => __('Attendance already complete for today.')],
            AttendancePunchService::NO_SESSION       => ['status' => 0, 'msg' => __('Student has no active session — cannot mark attendance.')],
            default                                  => ['status' => 0, 'msg' => __('Something went wrong.')],
        };
    }

    public function reasonMessage(string $reason): string
    {
        return match ($reason) {
            QrResolveException::INVALID         => __('Invalid QR/barcode. Please try again or contact admin.'),
            QrResolveException::WRONG_SCHOOL    => __('This card belongs to a different school.'),
            QrResolveException::AMBIGUOUS       => __('This code matches more than one record. Please use the secure ID card.'),
            QrResolveException::NOT_FOUND       => __('No matching active record found for this code.'),
            QrResolveException::SIGNED_REQUIRED => __('Only secure ID cards are accepted at this school.'),
            QrResolveException::INACTIVE        => __('This record is not active.'),
            default                             => __('Invalid QR/barcode.'),
        };
    }

    // ── internals ─────────────────────────────────────────────────────────────

    private function studentInOperatorScope(User $operator, Student $student): bool
    {
        $staff = $operator->staff;
        if (!$staff) {
            return false;
        }
        $sectionId = $student->currentSession?->section_id;
        if (!$sectionId) {
            return false;
        }
        return $staff->getAllottedSectionIds()->contains($sectionId);
    }

    /**
     * Reuse the self-punch geofence: the operator's device must be inside the campus
     * radius when the school enables location for attendance. Returns a deny array on
     * failure, or null when the punch may proceed.
     */
    private function checkGeofence(int $schoolId, QrPunchContext $ctx): ?array
    {
        $school = School::find($schoolId);
        if (!$school || !$school->staff_attendance_geolocation_enabled) {
            return null;
        }

        if ($ctx->latitude === null || $ctx->longitude === null) {
            return $this->deny(self::LOCATION_REQUIRED, __('Your school requires location to mark attendance.'));
        }

        $targetLat = $school->latitude;
        $targetLng = $school->longitude;
        $radius    = $school->attendance_radius ?? 500;

        if (!$targetLat || !$targetLng) {
            return $this->deny(self::CAMPUS_NOT_SET, __('Campus coordinates are not configured. Contact the school.'));
        }

        $distance = $this->haversine((float) $ctx->latitude, (float) $ctx->longitude, (float) $targetLat, (float) $targetLng);
        if ($distance > $radius) {
            return $this->deny(
                self::OFF_CAMPUS,
                __('You are too far from campus (allowed :r m, you are :d m away).', ['r' => $radius, 'd' => round($distance)])
            );
        }

        return null;
    }

    /**
     * @return Carbon|false  Carbon to write; false when a supplied timestamp is stale
     *                       (not today, school-local) or too far in the future.
     */
    private function resolveScannedAt(int $schoolId, ?Carbon $scannedAt): Carbon|false
    {
        $now = $this->schoolNow($schoolId);
        if ($scannedAt === null) {
            return $now;
        }

        $tz = $now->getTimezone();
        $local = $scannedAt->copy()->setTimezone($tz);

        if ($local->toDateString() !== $now->toDateString()) {
            return false; // a queue flushed the next morning must not backdate.
        }
        if ($local->gt($now->copy()->addSeconds(self::FUTURE_SKEW_SECONDS))) {
            return false; // a device with a fast clock must not post-date.
        }

        return $local;
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371000; // metres
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function deny(string $reason, string $message): array
    {
        return ['ok' => false, 'reason' => $reason, 'message' => $message];
    }

    /**
     * Append-only evidence trail (§4A.5). One immutable row per scan decision —
     * accepted rows carry the punch `result`, denied rows carry the machine `reason`.
     * A denied off-campus / self-mark attempt is stored too: it never reaches
     * student_attendances, but it is exactly the kind of thing a dispute asks about.
     *
     * Wrapped in try/catch so an audit-write failure can never block a legitimate
     * attendance mark — the punch itself is the primary record.
     */
    public function audit(User $operator, string $type, int $id, ?string $result, QrPunchContext $ctx): void
    {
        $this->writeAudit($operator, $type, $id, QrScanAudit::OUTCOME_ACCEPTED, null, $result, $ctx);
    }

    /**
     * Record a web-kiosk punch in the same evidence trail as the app scanner. The
     * kiosk is a trusted on-campus station with no device/GPS attestation, so the row
     * carries only operator + ip. Only decisions that reached a resolved person
     * (status 1 = marked, 2 = cooldown/already-complete) are logged; a stale
     * not-found (status 0) is skipped as noise.
     */
    public function auditWebPunch(User $operator, string $type, int $id, array $punch, ?string $ip): void
    {
        if (!in_array(($punch['status'] ?? 0), [1, 2], true)) {
            return;
        }
        $this->audit($operator, $type, $id, $this->punchResultLabel($punch), new QrPunchContext(operator: $operator, ip: $ip));
    }

    public function auditDenied(User $operator, string $type, int $id, string $reason, QrPunchContext $ctx): void
    {
        $this->writeAudit($operator, $type, $id, QrScanAudit::OUTCOME_DENIED, $reason, null, $ctx);
    }

    private function writeAudit(User $operator, ?string $type, ?int $id, string $outcome, ?string $reason, ?string $result, QrPunchContext $ctx): void
    {
        try {
            QrScanAudit::create([
                'school_id'   => (int) $operator->school_id,
                'operator_id' => (int) $operator->id,
                'target_type' => $type,
                'target_id'   => $id,
                'outcome'     => $outcome,
                'reason'      => $reason,
                'result'      => $result,
                'scan_mode'   => $operator->can('qr_attendance.mark') ? 'gate' : 'classroom',
                'device_uuid' => $ctx->deviceUuid,
                'ip'          => $ctx->ip,
                'latitude'    => $ctx->latitude,
                'longitude'   => $ctx->longitude,
                'accuracy'    => $ctx->accuracy,
                'is_mocked'   => $ctx->isMocked,
                'scanned_at'  => $ctx->scannedAt,
            ]);
        } catch (\Throwable $e) {
            Log::warning('qr_attendance.audit_write_failed', ['error' => $e->getMessage()]);
        }
    }

    /** applyPunch() array → a stable result label for the audit row. */
    private function punchResultLabel(array $punch): ?string
    {
        return match (true) {
            ($punch['action'] ?? null) === 'in'       => 'marked_in',
            ($punch['action'] ?? null) === 'out'      => 'marked_out',
            ($punch['action'] ?? null) === 'complete' => 'already_complete',
            ($punch['status'] ?? null) === 2          => 'cooldown_blocked',
            default                                   => 'not_marked',
        };
    }
}
