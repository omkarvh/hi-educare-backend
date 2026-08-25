<?php

namespace App\Services;

use App\Models\School;
use App\Models\AcademicSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentNumberService
{
    /**
     * Generate the next admission number for preview/display purposes.
     *
     * IMPORTANT: This method does NOT consume the sequence number.
     * It reads the current config counter and formats the number, but does
     * not increment it. The actual increment happens in consumeAdmissionNo()
     * which is called only when the student is actually saved.
     *
     * This prevents number gaps when users click "Auto" multiple times
     * or refresh the page without saving. It does skip numbers already used in
     * this school, so the preview is never a number that is certain to be
     * rejected at submit.
     */
    public function generateAdmissionNo(School $school, ?Carbon $admissionDate = null): string
    {
        if (empty($school->admission_no_config)) {
            // Fallback: derive from max existing admission_no in the DB
            return $this->deriveNextAdmissionNo($school);
        }

        $admissionDate = $admissionDate ?? Carbon::now();
        $config = $school->admission_no_config;

        $currentSession = $school->currentSession();
        $currentSessionName = $currentSession ? $currentSession->name : null;

        // Determine the next number WITHOUT incrementing
        $nextNumber = max(1, (int)($config['next_number'] ?? 1));

        $admissionNo = $this->formatAdmissionNo($config, $nextNumber, $currentSessionName, $admissionDate);

        // Skip past numbers that are already taken. The counter can lag reality
        // (manual entries, a stale next_number), and handing the admin a number
        // that is guaranteed to fail at submit is the exact friction this form is
        // trying to remove. Bounded so a bad config can never spin forever.
        $attempts = 0;
        while ($attempts < 1000
            && \App\Models\Student::where('school_id', $school->id)
                ->where('admission_no', $admissionNo)
                ->exists()
        ) {
            $nextNumber++;
            $attempts++;
            $admissionNo = $this->formatAdmissionNo($config, $nextNumber, $currentSessionName, $admissionDate);
        }

        return $admissionNo;
    }

    /**
     * Consume the next admission number atomically.
     *
     * Called ONLY when a student is actually being saved to the database.
     * Uses row-level locking to prevent race conditions across concurrent saves.
     *
     * @return string The consumed admission number (guaranteed unique).
     */
    public function consumeAdmissionNo(School $school, ?Carbon $admissionDate = null): string
    {
        if (empty($school->admission_no_config)) {
            return $this->deriveNextAdmissionNo($school);
        }

        $admissionDate = $admissionDate ?? Carbon::now();

        return DB::transaction(function () use ($school, $admissionDate): string {
            /** @var School $lockedSchool */
            $lockedSchool = School::withoutGlobalScopes()
                ->where('id', $school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $config = $lockedSchool->admission_no_config;

            if (empty($config)) {
                return $this->deriveNextAdmissionNo($school);
            }

            $currentSession = $lockedSchool->currentSession();
            $currentSessionName = $currentSession ? $currentSession->name : null;
            $storedSessionName = $config['last_session_name'] ?? null;

            if ($currentSessionName && $storedSessionName !== $currentSessionName) {
                $config['next_number'] = 1;
                $config['last_session_name'] = $currentSessionName;
            }

            $nextNumber = max(1, (int)($config['next_number'] ?? 1));

            $admissionNo = $this->formatAdmissionNo($config, $nextNumber, $currentSessionName, $admissionDate);

            // ─── UNIQUENESS CHECK ───
            // If the number already exists (due to manual entry or past bugs), bump it
            while (\App\Models\Student::where('admission_no', $admissionNo)->where('school_id', $school->id)->exists()) {
                $nextNumber++;
                $admissionNo = $this->formatAdmissionNo($config, $nextNumber, $currentSessionName, $admissionDate);
            }

            // Persist the incremented counter
            $config['next_number'] = $nextNumber + 1;
            $lockedSchool->admission_no_config = $config;
            $lockedSchool->saveQuietly();

            return $admissionNo;
        });
    }

    /**
     * Format an admission number from config + sequence number.
     */
    private function formatAdmissionNo(array $config, int $nextNumber, ?string $sessionName, Carbon $date): string
    {
        $segments = [];
        $separator = $config['separator'] ?? '/';

        $prefix = trim($config['prefix'] ?? '');
        if ($prefix !== '') {
            $segments[] = rtrim($prefix, $separator);
        }

        if (!empty($config['include_session']) && $sessionName) {
            $sessionSegment = $this->formatSession($sessionName, $config['session_format'] ?? 'short');
            if ($sessionSegment !== '') {
                $segments[] = $sessionSegment;
            }
        }

        if (!empty($config['include_date'])) {
            $dateSegment = $this->formatDate($date, $config['date_format'] ?? 'Y');
            if ($dateSegment !== '') {
                $segments[] = $dateSegment;
            }
        }

        $padding = max(1, (int)($config['padding'] ?? 4));
        $segments[] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);

        return implode($separator, $segments);
    }

    /**
     * Derive the next admission number from existing DB records when no config exists.
     * Finds the max numeric suffix across all admission numbers for this school.
     *
     * The number carries the school's own code, exactly like ChallanNumberService,
     * InventoryInvoiceNumberService and SequentialNumberService do. Without it
     * this method returned a bare `ADM-0001` for EVERY unconfigured school on the
     * platform — and since `students.admission_no` is globally unique and the
     * student login is derived from it, the second school to admit anyone hit a
     * raw database error. This is the collision at the root of the whole
     * admission-form friction; see the plan.
     */
    private function deriveNextAdmissionNo(School $school): string
    {
        $maxNumber = 0;
        $existingNumbers = DB::table('students')
            ->where('school_id', $school->id)
            ->pluck('admission_no');

        foreach ($existingNumbers as $admNo) {
            if (preg_match('/(\d+)$/', $admNo, $matches)) {
                $num = (int)$matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $this->schoolCodeSegment($school) . 'ADM-' . str_pad((string)($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * The school's identifying prefix segment, or '' when it has no code at all.
     * Same fallback chain the other numbering services use.
     */
    public function schoolCodeSegment(School $school): string
    {
        $code = trim((string) ($school->school_code ?? $school->short_name ?? ''));

        return $code === '' ? '' : strtoupper($code) . '-';
    }

    /**
     * Generate the next roll number for a specific class.
     * It dynamically calculates the max roll number in the class.
     */
    public function generateRollNo(School $school, int $classId, ?int $sectionId = null): string
    {
        if (empty($school->roll_number_config)) {
            return (string) rand(100, 9999);
        }

        $config = $school->roll_number_config;
        $currentSession = $school->currentSession();
        $sessionId = $currentSession ? $currentSession->id : null;
        $currentSessionName = $currentSession ? $currentSession->name : null;

        $query = DB::table('students')
            ->join('student_session', 'students.id', '=', 'student_session.student_id')
            ->where('students.school_id', $school->id)
            ->where('students.status', 'active');

        if ($sessionId) {
            $query->where('student_session.academic_session_id', $sessionId);
        }
        
        $query->where('student_session.school_class_id', $classId);
        
        if ($sectionId) {
            $query->where('student_session.section_id', $sectionId);
        }

        $rollNumbers = $query->pluck('students.roll_no');

        $maxNumber = 0;
        foreach ($rollNumbers as $rn) {
            if (preg_match('/(\d+)$/', $rn, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        $segments = [];
        $separator = $config['separator'] ?? '/';

        $prefix = trim($config['prefix'] ?? '');
        if ($prefix !== '') {
            $segments[] = rtrim($prefix, $separator);
        }

        if (!empty($config['include_session']) && $currentSessionName) {
            $sessionSegment = $this->formatSession($currentSessionName, $config['session_format'] ?? 'short');
            if ($sessionSegment !== '') {
                $segments[] = $sessionSegment;
            }
        }

        $padding = max(1, (int)($config['padding'] ?? 3));
        $segments[] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);

        return implode($separator, $segments);
    }

    /**
     * Format the academic session name into the desired display format.
     */
    private function formatSession(string $sessionName, string $format): string
    {
        if ($format === 'full') {
            return $sessionName;
        }
        $parts = preg_split('/[\-\/]/', $sessionName);
        if (count($parts) >= 2) {
            return substr(trim($parts[0]), -2) . '-' . substr(trim($parts[1]), -2);
        }
        return substr($sessionName, -2);
    }

    /**
     * Format the payment date into the desired segment.
     */
    private function formatDate(Carbon $date, string $format): string
    {
        return match ($format) {
            'MY'  => strtoupper($date->format('M')) . $date->format('y'),
            'Y'   => $date->format('Y'),
            'mY'  => $date->format('m') . '-' . $date->format('y'),
            default => strtoupper($date->format('M')) . $date->format('y'),
        };
    }

    /**
     * Preview generation logic.
     */
    public function previewAdmissionNo(array $config, ?string $sessionName = null): string
    {
        $separator = $config['separator'] ?? '/';
        $segments = [];
        $prefix = trim($config['prefix'] ?? '');
        if ($prefix !== '') $segments[] = rtrim($prefix, $separator);
        
        if (!empty($config['include_session']) && $sessionName) {
            $segments[] = $this->formatSession($sessionName, $config['session_format'] ?? 'short');
        }
        if (!empty($config['include_date'])) {
            $segments[] = $this->formatDate(Carbon::now(), $config['date_format'] ?? 'Y');
        }

        $padding = max(1, (int)($config['padding'] ?? 4));
        $nextNumber = max(1, (int)($config['next_number'] ?? 1));
        $segments[] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);

        return implode($separator, $segments);
    }

    public function previewRollNo(array $config, ?string $sessionName = null): string
    {
        $separator = $config['separator'] ?? '/';
        $segments = [];
        $prefix = trim($config['prefix'] ?? '');
        if ($prefix !== '') $segments[] = rtrim($prefix, $separator);
        
        if (!empty($config['include_session']) && $sessionName) {
            $segments[] = $this->formatSession($sessionName, $config['session_format'] ?? 'short');
        }

        $padding = max(1, (int)($config['padding'] ?? 3));
        $segments[] = str_pad('1', $padding, '0', STR_PAD_LEFT); // Example roll 1

        return implode($separator, $segments);
    }
}
