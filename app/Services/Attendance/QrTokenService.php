<?php

namespace App\Services\Attendance;

use App\Exceptions\QrResolveException;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Facades\Config;

/**
 * Two-tier identity resolution for QR / barcode attendance.
 *
 *  Tier 1 — plain code: a bare admission number (students) or staff identifier
 *           (staff_id_card / employee_code / biometric_id). Keeps already-printed
 *           ID cards working with zero reprint.
 *
 *  Tier 2 — signed token (recommended for newly issued cards):
 *           SSQR1:STU:<school_id>:<student_id>:<sig>
 *           SSQR1:STF:<school_id>:<staff_id>:<sig>
 *           where sig = base64url(hmac_sha256("<TYPE>:<school>:<id>", APP_KEY))[:16].
 *
 * The signed form carries an explicit type prefix (no student/staff collision),
 * embeds the school (no cross-tenant scans) and is HMAC-signed (cannot be forged
 * without APP_KEY) — fixing the competitor's plaintext-UNION approach.
 */
class QrTokenService
{
    private const VERSION = 'SSQR1';
    private const TYPE_STUDENT = 'STU';
    private const TYPE_STAFF = 'STF';
    private const SIG_LEN = 16;

    /** Build a signed token for a student or staff ID card. */
    public function make(string $type, int $schoolId, int $id): string
    {
        $type = $type === 'student' ? self::TYPE_STUDENT : self::TYPE_STAFF;
        $sig = $this->sign($type, $schoolId, $id);

        return implode(':', [self::VERSION, $type, $schoolId, $id, $sig]);
    }

    public function makeForStudent(Student $student): string
    {
        return $this->make('student', (int) $student->school_id, (int) $student->id);
    }

    public function makeForStaff(Staff $staff): string
    {
        return $this->make('staff', (int) $staff->school_id, (int) $staff->id);
    }

    /**
     * Resolve a scanned payload to a concrete record for the CURRENT school.
     *
     * @return array{type:string,id:int,model:Student|Staff}
     * @throws QrResolveException
     */
    public function resolve(int $schoolId, string $scanned, bool $requireSigned = false): array
    {
        $scanned = trim($scanned);

        if ($scanned === '') {
            throw new QrResolveException(QrResolveException::INVALID);
        }

        if (str_starts_with($scanned, self::VERSION . ':')) {
            return $this->resolveSigned($schoolId, $scanned);
        }

        if ($requireSigned) {
            throw new QrResolveException(QrResolveException::SIGNED_REQUIRED);
        }

        return $this->resolvePlain($schoolId, $scanned);
    }

    /** Tier 2 — validate signature + school, then load the record. */
    private function resolveSigned(int $schoolId, string $scanned): array
    {
        $parts = explode(':', $scanned);
        if (count($parts) !== 5) {
            throw new QrResolveException(QrResolveException::INVALID);
        }

        [$version, $type, $tokenSchool, $id, $sig] = $parts;

        if ($version !== self::VERSION
            || !in_array($type, [self::TYPE_STUDENT, self::TYPE_STAFF], true)
            || !ctype_digit($tokenSchool)
            || !ctype_digit($id)
        ) {
            throw new QrResolveException(QrResolveException::INVALID);
        }

        $tokenSchool = (int) $tokenSchool;
        $id = (int) $id;

        // Constant-time signature check — forgery without APP_KEY is impossible.
        $expected = $this->sign($type, $tokenSchool, $id);
        if (!hash_equals($expected, $sig)) {
            throw new QrResolveException(QrResolveException::INVALID);
        }

        // Tenant guard: a valid token from another school is still rejected here.
        if ($tokenSchool !== $schoolId) {
            throw new QrResolveException(QrResolveException::WRONG_SCHOOL);
        }

        if ($type === self::TYPE_STUDENT) {
            $student = Student::where('school_id', $schoolId)->find($id);
            if (!$student) {
                throw new QrResolveException(QrResolveException::NOT_FOUND);
            }
            if (($student->status ?? null) !== 'active') {
                throw new QrResolveException(QrResolveException::INACTIVE);
            }
            return ['type' => 'student', 'id' => (int) $student->id, 'model' => $student];
        }

        $staff = Staff::where('school_id', $schoolId)->find($id);
        if (!$staff) {
            throw new QrResolveException(QrResolveException::NOT_FOUND);
        }
        return ['type' => 'staff', 'id' => (int) $staff->id, 'model' => $staff];
    }

    /**
     * Tier 1 — legacy plain code. School-scoped, with a hard collision guard:
     * if the same code matches both an active student and a staff member we refuse
     * rather than silently guess (the competitor's UNION quietly picks one row).
     */
    private function resolvePlain(int $schoolId, string $code): array
    {
        $student = Student::where('school_id', $schoolId)
            ->where('admission_no', $code)
            ->where('status', 'active')
            ->first();

        $staff = Staff::where('school_id', $schoolId)
            ->where(function ($q) use ($code) {
                $q->where('staff_id_card', $code)
                    ->orWhere('employee_code', $code)
                    ->orWhere('biometric_id', $code);
            })
            ->first();

        if ($student && $staff) {
            throw new QrResolveException(QrResolveException::AMBIGUOUS);
        }

        if ($student) {
            return ['type' => 'student', 'id' => (int) $student->id, 'model' => $student];
        }

        if ($staff) {
            return ['type' => 'staff', 'id' => (int) $staff->id, 'model' => $staff];
        }

        throw new QrResolveException(QrResolveException::NOT_FOUND);
    }

    private function sign(string $type, int $schoolId, int $id): string
    {
        $payload = "{$type}:{$schoolId}:{$id}";
        $key = (string) Config::get('app.key');
        $raw = hash_hmac('sha256', $payload, $key, true);

        // URL-safe, fixed-length, no padding.
        return substr(rtrim(strtr(base64_encode($raw), '+/', '-_'), '='), 0, self::SIG_LEN);
    }
}
