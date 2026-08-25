<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Models\GatePass;
use App\Models\GatePassEvent;
use App\Models\StudentAttendance;
use Illuminate\Support\Facades\Log;

/**
 * Revises the day's attendance when a student actually walks out of the gate.
 *
 * This is the whole reason the module writes back at all: a child who left at 11 AM is
 * currently recorded Present for the full day, which silently corrupts attendance %, and
 * that figure feeds exam eligibility and the parent app.
 *
 * Called on the out-transition only (scanned_out / manual_out) — never on approval, since
 * an approved pass that was never used must not touch attendance.
 */
class GatePassAttendanceService
{
    /**
     * Attendance statuses ordered by severity. The write-back may only move a day *down*
     * this list, never up: if a teacher already marked the child Absent, a gate pass must
     * not promote that to Half Day.
     */
    private const SEVERITY = [
        'Present' => 4,
        'Late' => 3,
        'Half Day' => 2,
        'Absent' => 1,
    ];

    private const EFFECT_STATUS = [
        GatePass::EFFECT_HALF_DAY => 'Half Day',
        GatePass::EFFECT_ABSENT => 'Absent',
    ];

    /**
     * Apply the pass's attendance effect. Idempotent — a double scan cannot double-apply.
     *
     * @return bool whether a write actually happened
     */
    public function apply(GatePass $pass): bool
    {
        if ($pass->attendance_applied || ! $pass->isStudentPass() || ! $pass->student_id) {
            return false;
        }

        if ($pass->attendance_effect === GatePass::EFFECT_NONE) {
            $pass->forceFill(['attendance_applied' => true])->save();

            return false;
        }

        $exitAt = $pass->gate_out_at ?? now();
        $date = $exitAt->toDateString();

        // student_attendances requires class + section; the pass denormalises them at
        // issue time, so fall back to the student's current enrolment only if it did not.
        $classId = $pass->school_class_id ?? $pass->student?->currentClassId();
        $sectionId = $pass->section_id ?? $pass->student?->currentSectionId();

        if (! $classId || ! $sectionId) {
            Log::warning('Gate pass attendance write-back skipped: no class/section', [
                'gate_pass_id' => $pass->id,
                'student_id' => $pass->student_id,
            ]);

            return false;
        }

        $existing = StudentAttendance::where('student_id', $pass->student_id)
            ->whereDate('attendance_date', $date)
            ->first();

        $newStatus = $this->resolveStatus($pass, $existing?->status);

        $payload = [
            'school_id' => $pass->school_id,
            'school_class_id' => $classId,
            'section_id' => $sectionId,
            'punch_out_time' => $exitAt,
            'remarks' => $this->appendRemark($existing?->remarks, $pass),
        ];

        if ($newStatus !== null) {
            $payload['status'] = $newStatus;
        }

        if ($existing) {
            $existing->update($payload);
        } else {
            // No register entry yet — the child left before the teacher marked the class.
            // Create one so the day is not silently missing.
            StudentAttendance::create($payload + [
                'student_id' => $pass->student_id,
                'attendance_date' => $date,
                'status' => $newStatus ?? 'Present',
                'method' => 'gate_pass',
            ]);
        }

        $pass->forceFill(['attendance_applied' => true])->save();

        GatePassEvent::create([
            'school_id' => $pass->school_id,
            'gate_pass_id' => $pass->id,
            'event' => GatePassEvent::ATTENDANCE_APPLIED,
            'actor_user_id' => auth()->id(),
            'occurred_at' => now(),
            'meta' => [
                'date' => $date,
                'effect' => $pass->attendance_effect,
                'status_from' => $existing?->status,
                'status_to' => $newStatus ?? $existing?->status,
            ],
        ]);

        return true;
    }

    /**
     * The status to write, or null to leave the existing one alone.
     */
    private function resolveStatus(GatePass $pass, ?string $currentStatus): ?string
    {
        // Official duty / school event: the person is working, not absent. Only the
        // punch-out time is recorded.
        if ($pass->attendance_effect === GatePass::EFFECT_KEEP_PRESENT) {
            return null;
        }

        $target = self::EFFECT_STATUS[$pass->attendance_effect] ?? null;
        if ($target === null) {
            return null;
        }

        if ($currentStatus === null) {
            return $target;
        }

        $currentRank = self::SEVERITY[$currentStatus] ?? 4;
        $targetRank = self::SEVERITY[$target] ?? 4;

        // Only ever move toward Absent.
        return $targetRank < $currentRank ? $target : null;
    }

    private function appendRemark(?string $existing, GatePass $pass): string
    {
        $note = 'Left on gate pass ' . $pass->pass_no
            . ($pass->reasonLabel() !== '—' ? ' (' . $pass->reasonLabel() . ')' : '');

        $existing = trim((string) $existing);

        if ($existing === '' || str_contains($existing, $pass->pass_no)) {
            return $existing !== '' ? $existing : $note;
        }

        return $existing . ' | ' . $note;
    }
}
