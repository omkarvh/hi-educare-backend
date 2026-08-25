<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Exceptions\QrResolveException;
use App\Models\CampusWorker;
use App\Models\GatePass;
use App\Models\GatePassEvent;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\QrTokenService;
use App\Support\Media;
use Illuminate\Support\Carbon;

/**
 * The gate's decision engine.
 *
 * The guard is the lowest-paid, least-empowered person in the building, and the one being
 * pressured by an impatient adult at the gate. So this service returns a **decision**, not
 * data: allow or deny, one machine reason, one sentence a human can read out. It never
 * returns something the guard has to interpret.
 *
 * Two ways in, one answer:
 *   1. the pass QR itself (the printed slip carries gate_passes.verify_token), or
 *   2. the person's existing student/staff ID card, resolved through QrTokenService —
 *      which is the one that matters in practice, because the slip is what gets lost.
 */
class GatePassVerificationService
{
    /** Allow / deny. */
    public const ALLOW = 'allow';
    public const DENY = 'deny';

    /** What an allowed scan will do. */
    public const ACTION_OUT = 'out';
    public const ACTION_IN = 'in';

    /** Machine reasons — stable strings the apps and the audit trail key on. */
    public const R_UNKNOWN_CODE = 'unknown_code';
    public const R_NO_PASS_TODAY = 'no_pass_today';
    public const R_NOT_APPROVED = 'not_approved';
    public const R_REJECTED = 'rejected';
    public const R_CANCELLED = 'cancelled';
    public const R_EXPIRED = 'expired';
    public const R_ALREADY_RETURNED = 'already_returned';
    public const R_WRONG_SCHOOL = 'wrong_school';
    public const R_WRONG_GATE = 'wrong_gate';
    public const R_TOO_EARLY = 'too_early';
    public const R_COOLDOWN = 'cooldown';

    /**
     * Guards a fumbled double-scan flipping a pass straight from out to returned.
     *
     * Note this is keyed to the last *state change*, not to "any scan in the last N
     * seconds" — a time-only debounce is what broke the attendance kiosk, because it also
     * swallows the legitimate second scan when someone genuinely comes back.
     */
    private const REARM_SECONDS = 12;

    public function __construct(
        private readonly QrTokenService $tokens,
        private readonly GatePassDefaultsService $defaults,
        private readonly GatePassService $passes,
        private readonly CampusWorkerGateService $workers,
    ) {}

    /**
     * Decide what should happen for a scanned code, without changing anything.
     *
     * @param  array<string,mixed>  $context  gate name, device uuid, gps — forensic only
     * @return array<string,mixed>
     */
    public function verify(int $schoolId, string $scanned, array $context = []): array
    {
        $scanned = trim($scanned);

        if ($scanned === '') {
            return $this->deny(self::R_UNKNOWN_CODE, 'Nothing was scanned.', null, $context, $schoolId);
        }

        // A campus worker's badge is checked before falling back to identity resolution.
        // The guard must never need to know whether they are scanning a gate pass or a
        // worker badge — one scanner, one screen, one answer.
        if ($worker = ($this->workers->findByToken($schoolId, $scanned) ?? $this->workers->findByCode($schoolId, $scanned))) {
            return $this->decideWorker($worker, $context);
        }

        $pass = $this->findByPassToken($schoolId, $scanned)
            ?? $this->findByIdentity($schoolId, $scanned);

        if (! $pass instanceof GatePass) {
            // $pass is either null (nothing matched) or a machine reason from identity
            // resolution — either way nobody is going through this gate.
            return $this->deny(
                is_string($pass) ? $pass : self::R_UNKNOWN_CODE,
                is_string($pass) ? $this->messageFor($pass) : 'This code does not match any gate pass.',
                null,
                $context,
                $schoolId
            );
        }

        return $this->decide($pass, $context);
    }

    /**
     * Verify, and if allowed, record the crossing. Re-verifies from scratch rather than
     * trusting anything the client sends back — the client only replays the raw code.
     */
    public function commit(int $schoolId, string $scanned, User $actor, array $context = []): array
    {
        $decision = $this->verify($schoolId, $scanned, $context);

        if ($decision['decision'] !== self::ALLOW) {
            return $decision;
        }

        // Campus worker: record the in/out on their day row and we are done.
        if (($decision['kind'] ?? null) === 'campus_worker') {
            /** @var CampusWorker $worker */
            $worker = $decision['worker_model'];
            $this->workers->commit($worker, (string) $decision['action'], $actor, $context);

            $decision['committed'] = true;
            $decision['pass'] = $this->workers->present($worker->refresh());
            unset($decision['worker_model'], $decision['pass_model']);

            return $decision;
        }

        /** @var GatePass $pass */
        $pass = $decision['pass_model'];
        $meta = $this->forensics($context);

        $pass = $decision['action'] === self::ACTION_OUT
            ? $this->passes->markOut($pass, $actor, $meta, scanned: true)
            : $this->passes->markIn($pass, $actor, $meta, scanned: true);

        $decision['committed'] = true;
        $decision['pass'] = $this->presentPass($pass->refresh());
        unset($decision['pass_model']);

        return $decision;
    }

    // ------------------------------------------------------------- campus workers

    /**
     * Same decision shape as a gate pass, so the terminal and the Flutter Gate tab render
     * it with the code they already have. `kind` lets a client that cares tell them apart.
     */
    private function decideWorker(CampusWorker $worker, array $context): array
    {
        [$allow, $action, $reason, $message] = $this->workers->decide($worker);

        if (! $allow) {
            $denied = $this->deny($reason ?? self::R_UNKNOWN_CODE, $message, null, $context, (int) $worker->school_id);
            $denied['kind'] = 'campus_worker';
            $denied['pass'] = $this->workers->present($worker);

            return $denied;
        }

        return [
            'decision' => self::ALLOW,
            'action' => $action,
            'reason' => null,
            'message' => $message,
            'kind' => 'campus_worker',
            'pass' => $this->workers->present($worker),
            'worker_model' => $worker,
            'pass_model' => null,
            'committed' => false,
        ];
    }

    // ------------------------------------------------------------------- resolution

    /** The printed slip: a bare 32-char verify token. */
    private function findByPassToken(int $schoolId, string $scanned): ?GatePass
    {
        if (! preg_match('/^[A-Za-z0-9]{32}$/', $scanned)) {
            return null;
        }

        return GatePass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('verify_token', $scanned)
            ->with(['student', 'staff.user', 'reason', 'schoolClass', 'section'])
            ->first();
    }

    /**
     * The person's ID card. Answers "does this person have a pass working right now?".
     *
     * @return GatePass|string|null  the pass, a machine reason, or null if unresolvable
     */
    private function findByIdentity(int $schoolId, string $scanned): GatePass|string|null
    {
        try {
            $resolved = $this->tokens->resolve($schoolId, $scanned);
        } catch (QrResolveException $e) {
            // The exception carries a machine reason; a cross-tenant token is worth
            // saying out loud, everything else is just "unknown code" to the guard.
            return $e->reason === QrResolveException::WRONG_SCHOOL
                ? self::R_WRONG_SCHOOL
                : null;
        }

        $query = GatePass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['student', 'staff.user', 'reason', 'schoolClass', 'section'])
            ->whereIn('status', [
                GatePass::STATUS_OUT,          // out first: coming back is the live case
                GatePass::STATUS_APPROVED,
                GatePass::STATUS_PENDING,      // surfaced so the guard is told *why* not
            ])
            ->whereDate('exit_expected_at', now()->toDateString())
            ->orderByRaw("FIELD(status, ?, ?, ?)", [
                GatePass::STATUS_OUT,
                GatePass::STATUS_APPROVED,
                GatePass::STATUS_PENDING,
            ]);

        $resolved['model'] instanceof Student
            ? $query->where('student_id', $resolved['model']->id)
            : $query->where('staff_id', $resolved['model']->id);

        return $query->first() ?? self::R_NO_PASS_TODAY;
    }

    // ---------------------------------------------------------------------- decision

    private function decide(GatePass $pass, array $context): array
    {
        $deny = fn (string $reason) => $this->deny($reason, $this->messageFor($reason), $pass, $context, (int) $pass->school_id);

        $decision = match ($pass->status) {
            GatePass::STATUS_REJECTED => $deny(self::R_REJECTED),
            GatePass::STATUS_CANCELLED => $deny(self::R_CANCELLED),
            GatePass::STATUS_EXPIRED => $deny(self::R_EXPIRED),
            GatePass::STATUS_RETURNED => $deny(self::R_ALREADY_RETURNED),
            GatePass::STATUS_PENDING => $deny(self::R_NOT_APPROVED),
            default => null,
        };

        if ($decision !== null) {
            return $decision;
        }

        // Wrong gate: a pass issued for the side gate must not open the main one.
        $scannedGate = $context['gate'] ?? null;
        if ($scannedGate && $pass->gate_name && $scannedGate !== $pass->gate_name) {
            return $deny(self::R_WRONG_GATE);
        }

        if ($pass->status === GatePass::STATUS_APPROVED) {
            $settings = $this->defaults->settingsOrDefault((int) $pass->school_id);
            $validFrom = $pass->exit_expected_at?->copy()->subMinutes((int) $settings->pass_validity_minutes);

            if ($validFrom && now()->lt($validFrom)) {
                return $deny(self::R_TOO_EARLY);
            }

            return $this->allow($pass, self::ACTION_OUT, $context);
        }

        // status === out → the return leg.
        if ($this->withinRearmWindow($pass)) {
            return $deny(self::R_COOLDOWN);
        }

        return $this->allow($pass, self::ACTION_IN, $context);
    }

    /**
     * True if the pass changed state moments ago — i.e. this is the same scan landing
     * twice, not a genuine return.
     */
    private function withinRearmWindow(GatePass $pass): bool
    {
        $lastChange = $pass->gate_out_at ?? $pass->updated_at;

        return $lastChange instanceof Carbon
            && abs($lastChange->diffInSeconds(now())) < self::REARM_SECONDS;
    }

    // ------------------------------------------------------------------- presenting

    private function allow(GatePass $pass, string $action, array $context): array
    {
        return [
            'decision' => self::ALLOW,
            'action' => $action,
            'reason' => null,
            'message' => $action === self::ACTION_OUT
                ? 'Cleared to leave. Check the photo and the collector before opening the gate.'
                : 'Welcome back. Recording the return.',
            'kind' => 'gate_pass',
            'pass' => $this->presentPass($pass),
            'pass_model' => $pass,
            'committed' => false,
        ];
    }

    /**
     * A denial is itself evidence — a forged slip or a screenshot of yesterday's QR is
     * exactly what a school needs on record — so it is written to the trail, with or
     * without a pass to hang off.
     */
    private function deny(string $reason, string $message, ?GatePass $pass, array $context, int $schoolId): array
    {
        GatePassEvent::create([
            'school_id' => $schoolId,
            'gate_pass_id' => $pass?->id,
            'event' => GatePassEvent::SCAN_DENIED,
            'actor_user_id' => auth()->id(),
            'occurred_at' => now(),
            'meta' => $this->forensics($context) + ['reason' => $reason],
        ]);

        return [
            'decision' => self::DENY,
            'action' => null,
            'reason' => $reason,
            'message' => $message,
            'kind' => 'gate_pass',
            'pass' => $pass ? $this->presentPass($pass) : null,
            'pass_model' => null,
            'committed' => false,
        ];
    }

    /** Everything the guard's screen needs, and nothing the guard has to interpret. */
    private function presentPass(GatePass $pass): array
    {
        $isStudent = $pass->isStudentPass();
        $photo = $isStudent ? $pass->student?->photo : $pass->staff?->photo;

        return [
            'id' => $pass->id,
            'pass_no' => $pass->pass_no,
            'status' => $pass->status,
            'status_label' => $pass->statusLabel(),
            'type' => $pass->pass_type,
            'name' => $pass->subjectName(),
            'sub' => $isStudent
                ? trim(($pass->schoolClass?->name ?? '') . ' ' . ($pass->section?->name ?? ''))
                : ($pass->staff?->designation ?? ''),
            'identifier' => $isStudent ? $pass->student?->admission_no : $pass->staff?->staff_id_card,
            'photo_url' => $photo ? Media::url($photo) : null,
            'reason' => $pass->reasonLabel(),
            'gate' => $pass->gate_name,
            'expected_out' => $pass->exit_expected_at?->format('h:i A'),
            'gate_out_at' => $pass->gate_out_at?->format('h:i A'),
            'gate_in_at' => $pass->gate_in_at?->format('h:i A'),
            'returning' => (bool) $pass->is_return_expected,
            'escort' => $isStudent ? [
                'name' => $pass->escort_name,
                'relation' => $pass->escort_relation,
                'phone' => $pass->escort_phone,
                'id_proof' => $pass->escort_id_proof,
                'photo_url' => $pass->escort_photo ? Media::url($pass->escort_photo) : null,
            ] : null,
        ];
    }

    /** @param array<string,mixed> $context */
    private function forensics(array $context): array
    {
        return array_filter([
            'gate' => $context['gate'] ?? null,
            'device_uuid' => $context['device_uuid'] ?? null,
            'latitude' => $context['latitude'] ?? null,
            'longitude' => $context['longitude'] ?? null,
            'accuracy' => $context['accuracy'] ?? null,
            'is_mocked' => $context['is_mocked'] ?? null,
            'source' => $context['source'] ?? 'gate_terminal',
            'ip' => request()?->ip(),
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function messageFor(string $reason): string
    {
        return match ($reason) {
            self::R_NO_PASS_TODAY => 'No gate pass for this person today. Send them to the office.',
            self::R_NOT_APPROVED => 'The pass is still waiting for office approval. Do not let them out.',
            self::R_REJECTED => 'This pass was rejected. Do not let them out.',
            self::R_CANCELLED => 'This pass was cancelled. Do not let them out.',
            self::R_EXPIRED => 'This pass has expired. Send them to the office.',
            self::R_ALREADY_RETURNED => 'This pass is already closed — they have been marked back in.',
            self::R_WRONG_SCHOOL => 'This code belongs to another school.',
            self::R_WRONG_GATE => 'This pass is for a different gate.',
            self::R_TOO_EARLY => 'Too early — this pass is not valid yet.',
            self::R_COOLDOWN => 'Just scanned. Wait a moment before scanning again.',
            default => 'This code does not match any gate pass.',
        };
    }
}
