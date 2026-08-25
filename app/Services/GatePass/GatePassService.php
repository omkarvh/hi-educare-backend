<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Models\GatePass;
use App\Models\GatePassEvent;
use App\Models\GatePassReason;
use App\Models\GatePassSetting;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SequentialNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The gate pass lifecycle. Every transition writes a gate_pass_events row, because that
 * table — not the pass itself — is what an inquiry reads afterwards.
 *
 * Numbering and token generation live here rather than in a model hook: GatePass uses
 * BelongsToSchool, which owns booted(), and overriding it would kill SchoolScope.
 */
class GatePassService
{
    public function __construct(
        private readonly GatePassDefaultsService $defaults,
        private readonly GatePassAttendanceService $attendance,
        private readonly SequentialNumberService $numbers,
        private readonly GatePassNotifier $notifier,
    ) {}

    /**
     * Issue a pass. Office-issued passes auto-approve unless the school (or the reason)
     * asks for a signature; anything raised from an app always waits for the office.
     *
     * @param  array<string,mixed>  $data  validated request payload
     */
    public function issue(array $data, User $actor): GatePass
    {
        $schoolId = (int) $actor->school_id;
        $settings = $this->defaults->settingsFor($schoolId);
        $reason = $this->resolveReason($schoolId, $data['reason_id'] ?? null);

        $passType = $data['pass_type'] ?? GatePass::TYPE_STUDENT_EXIT;
        $isStudent = $passType === GatePass::TYPE_STUDENT_EXIT;
        $source = $data['source'] ?? 'office';

        return DB::transaction(function () use ($data, $actor, $schoolId, $settings, $reason, $passType, $isStudent, $source) {
            $student = $isStudent && ! empty($data['student_id'])
                ? Student::find($data['student_id'])
                : null;

            $exitAt = ! empty($data['exit_expected_at'])
                ? \Carbon\Carbon::parse($data['exit_expected_at'])
                : now();

            $pass = new GatePass([
                'pass_no' => $this->nextPassNo($schoolId),
                'pass_type' => $passType,
                'student_id' => $student?->id,
                'staff_id' => ! $isStudent ? ($data['staff_id'] ?? null) : null,
                // Denormalised so the register still reads correctly after a promotion.
                // Class/section live on the enrolment row — Student exposes them through
                // these null-safe methods, not as attributes.
                'school_class_id' => $student?->currentClassId(),
                'section_id' => $student?->currentSectionId(),
                'reason_id' => $reason?->id,
                'reason_text' => $data['reason_text'] ?? null,
                'source' => $source,
                'requested_by_user_id' => $actor->id,
                'requested_at' => now(),
                'exit_expected_at' => $exitAt,
                'is_return_expected' => (bool) ($data['is_return_expected'] ?? false),
                'return_expected_at' => $data['return_expected_at'] ?? null,
                'status' => GatePass::STATUS_PENDING,
                'escort_name' => $data['escort_name'] ?? null,
                'escort_relation' => $data['escort_relation'] ?? null,
                'escort_phone' => $data['escort_phone'] ?? null,
                'escort_id_proof' => $data['escort_id_proof'] ?? null,
                'escort_photo' => $data['escort_photo'] ?? null,
                'gate_name' => $data['gate_name'] ?? null,
                'attendance_effect' => $this->resolveEffect($data, $reason, $settings, $exitAt, $isStudent),
                'verify_token' => Str::random(32),
                'notes' => $data['notes'] ?? null,
            ]);
            $pass->school_id = $schoolId;
            $pass->save();

            $this->logEvent($pass, GatePassEvent::CREATED, $actor, [
                'source' => $source,
                'reason' => $pass->reasonLabel(),
            ]);

            if (! $this->needsApproval($source, $reason, $settings, $isStudent)) {
                $this->approve($pass, $actor, autoApproved: true);
            }

            return $pass->refresh();
        });
    }

    public function approve(GatePass $pass, User $actor, bool $autoApproved = false): GatePass
    {
        if (! $pass->canBeApproved()) {
            return $pass;
        }

        $pass->update([
            'status' => GatePass::STATUS_APPROVED,
            'approved_by_user_id' => $actor->id,
            'approved_at' => now(),
        ]);

        $this->logEvent($pass, GatePassEvent::APPROVED, $actor, [
            'auto' => $autoApproved,
        ]);

        $this->notifier->passApproved($pass);

        return $pass;
    }

    public function reject(GatePass $pass, User $actor, string $reason): GatePass
    {
        if (! $pass->canBeApproved()) {
            return $pass;
        }

        $pass->update([
            'status' => GatePass::STATUS_REJECTED,
            'approved_by_user_id' => $actor->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $this->logEvent($pass, GatePassEvent::REJECTED, $actor, ['reason' => $reason]);

        return $pass;
    }

    public function cancel(GatePass $pass, User $actor, ?string $reason = null): GatePass
    {
        if (in_array($pass->status, [GatePass::STATUS_OUT, GatePass::STATUS_RETURNED], true)) {
            return $pass;
        }

        $pass->update(['status' => GatePass::STATUS_CANCELLED]);
        $this->logEvent($pass, GatePassEvent::CANCELLED, $actor, ['reason' => $reason]);

        return $pass;
    }

    /**
     * The person actually crossed the gate. This — not approval — is what revises
     * attendance, because an approved pass that was never used means nobody left.
     */
    public function markOut(GatePass $pass, User $actor, array $meta = [], bool $scanned = false): GatePass
    {
        if (! $pass->canGoOut()) {
            return $pass;
        }

        $pass = DB::transaction(function () use ($pass, $actor, $meta, $scanned) {
            $pass->update([
                'status' => GatePass::STATUS_OUT,
                'gate_out_at' => now(),
                'gate_out_by_user_id' => $actor->id,
                'gate_name' => $meta['gate'] ?? $pass->gate_name,
            ]);

            $this->logEvent(
                $pass,
                $scanned ? GatePassEvent::SCANNED_OUT : GatePassEvent::MANUAL_OUT,
                $actor,
                $meta
            );

            $this->attendance->apply($pass->refresh());

            return $pass->refresh();
        });

        // "Aarav left school at 11:42, collected by Rakesh Verma (Uncle)."
        $this->notifier->wentOut($pass);

        return $pass;
    }

    public function markIn(GatePass $pass, User $actor, array $meta = [], bool $scanned = false): GatePass
    {
        if (! $pass->canComeBack()) {
            return $pass;
        }

        $pass->update([
            'status' => GatePass::STATUS_RETURNED,
            'gate_in_at' => now(),
            'gate_in_by_user_id' => $actor->id,
        ]);

        $this->logEvent(
            $pass,
            $scanned ? GatePassEvent::SCANNED_IN : GatePassEvent::MANUAL_IN,
            $actor,
            $meta
        );

        $this->notifier->cameBack($pass);

        return $pass;
    }

    // --------------------------------------------------------------------- internals

    /**
     * Approval is a function of *who raised it*, not of what the reason was: the office
     * issuing a pass is itself the authority, while anything raised from an app is a
     * request until the office signs it.
     */
    private function needsApproval(string $source, ?GatePassReason $reason, GatePassSetting $settings, bool $isStudent): bool
    {
        if ($source !== 'office') {
            return true;
        }

        if ($reason?->requires_approval) {
            return true;
        }

        return $isStudent
            ? (bool) $settings->require_approval_student
            : (bool) $settings->require_approval_staff;
    }

    /**
     * The reason pins the effect where it matters (a match keeps you Present); otherwise
     * the exit time against the school's cutoffs decides.
     */
    private function resolveEffect(array $data, ?GatePassReason $reason, GatePassSetting $settings, \DateTimeInterface $exitAt, bool $isStudent): string
    {
        if (! empty($data['attendance_effect'])) {
            return (string) $data['attendance_effect'];
        }

        if (! $isStudent) {
            return $reason?->default_attendance_effect ?? GatePass::EFFECT_NONE;
        }

        $fromReason = $reason?->default_attendance_effect;

        if ($fromReason === GatePass::EFFECT_KEEP_PRESENT || $fromReason === GatePass::EFFECT_ABSENT) {
            return $fromReason;
        }

        return $settings->effectForExitTime($exitAt);
    }

    private function resolveReason(int $schoolId, mixed $reasonId): ?GatePassReason
    {
        if (! $reasonId) {
            return null;
        }

        return GatePassReason::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->find($reasonId);
    }

    private function nextPassNo(int $schoolId): string
    {
        $school = School::withoutGlobalScopes()->findOrFail($schoolId);

        return $this->numbers->generate($school, 'GP', GatePass::class, 'pass_no');
    }

    private function logEvent(GatePass $pass, string $event, ?User $actor, array $meta = []): void
    {
        $request = request();

        GatePassEvent::create([
            'school_id' => $pass->school_id,
            'gate_pass_id' => $pass->id,
            'event' => $event,
            'actor_user_id' => $actor?->id,
            'occurred_at' => now(),
            'meta' => array_filter($meta + [
                'ip' => $request?->ip(),
            ], fn ($v) => $v !== null && $v !== ''),
        ]);
    }
}
