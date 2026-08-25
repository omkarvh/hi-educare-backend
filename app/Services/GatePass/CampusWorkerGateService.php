<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Models\CampusWorker;
use App\Models\CampusWorkerLog;
use App\Models\User;
use App\Support\Media;

/**
 * The worker half of the gate decision.
 *
 * Lives beside GatePassVerificationService rather than inside it: the rules are genuinely
 * different (a worker is admissible or not, there is no approval chain), but the *answer*
 * shape is identical so the guard sees one screen and never has to know whether they
 * scanned a gate pass or a worker badge.
 */
class CampusWorkerGateService
{
    public const R_BLOCKED = 'worker_blocked';
    public const R_EXPIRED = 'worker_expired';
    public const R_NOT_STARTED = 'worker_not_started';
    public const R_COOLDOWN = 'cooldown';

    /** Matches the gate pass fumble window — a double scan must not flip in to out. */
    private const REARM_SECONDS = 12;

    public function findByToken(int $schoolId, string $scanned): ?CampusWorker
    {
        if (! preg_match('/^[A-Za-z0-9]{32}$/', $scanned)) {
            return null;
        }

        return CampusWorker::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('verify_token', $scanned)
            ->first();
    }

    /** Also allow the printed badge number, for a badge whose QR has worn off. */
    public function findByCode(int $schoolId, string $scanned): ?CampusWorker
    {
        return CampusWorker::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('worker_code', $scanned)
            ->first();
    }

    /**
     * Decide without recording. Returns [allow(bool), action('in'|'out'|null), reason, message].
     *
     * @return array{0:bool,1:?string,2:?string,3:string}
     */
    public function decide(CampusWorker $worker): array
    {
        if ($worker->isBlocked()) {
            return [false, null, self::R_BLOCKED, 'This worker is blocked. Do not let them in — call the office.'];
        }

        if ($worker->isExpired()) {
            return [false, null, self::R_EXPIRED, 'This badge expired on ' . $worker->valid_to->format('d M Y') . '. Send them to the office.'];
        }

        if ($worker->notYetValid()) {
            return [false, null, self::R_NOT_STARTED, 'This badge is not valid until ' . $worker->valid_from->format('d M Y') . '.'];
        }

        $log = $this->todayLog($worker);

        if ($log && $this->withinRearmWindow($log)) {
            return [false, null, self::R_COOLDOWN, 'Just scanned. Wait a moment before scanning again.'];
        }

        // On site with no exit recorded → this scan is them leaving.
        if ($log && $log->in_at && ! $log->out_at) {
            return [true, 'out', null, 'Signing out. Have a good evening.'];
        }

        // No row yet, or they had already signed out and are coming back (lunch, a
        // second trip). Either way this is an entry.
        return [true, 'in', null, 'Cleared to enter. Check the photo against the person.'];
    }

    /**
     * Record the crossing. One row per worker per day: a return after signing out clears
     * `out_at` rather than opening a second row, so the day reads first-in / last-out —
     * which is also what an agency billing log wants.
     */
    public function commit(CampusWorker $worker, string $action, User $actor, array $context = []): CampusWorkerLog
    {
        $log = $this->todayLog($worker) ?? new CampusWorkerLog([
            'campus_worker_id' => $worker->id,
            'log_date' => now()->toDateString(),
            'source' => $context['source'] ?? CampusWorkerLog::SOURCE_GATE,
        ]);
        $log->school_id = (int) $worker->school_id;

        if ($action === 'out') {
            $log->out_at = now();
            $log->out_by_user_id = $actor->id;
        } else {
            $log->in_at = $log->in_at ?? now();
            $log->in_by_user_id = $log->in_by_user_id ?? $actor->id;
            $log->out_at = null;          // back on site
            $log->out_by_user_id = null;
        }

        if (! empty($context['gate'])) {
            $log->gate_name = $context['gate'];
        }

        $log->save();

        return $log;
    }

    /** The same presented shape the gate pass path returns, so the UI has one renderer. */
    public function present(CampusWorker $worker): array
    {
        $log = $this->todayLog($worker);

        return [
            'id' => $worker->id,
            'pass_no' => $worker->worker_code,
            'status' => $worker->status,
            'status_label' => $worker->stateLabel(),
            // Not 'student_exit', so no escort panel is rendered for a worker.
            'type' => 'campus_worker',
            'name' => $worker->name,
            'sub' => $worker->categoryLabel() . ($worker->agency_name ? ' · ' . $worker->agency_name : ''),
            'identifier' => $worker->worker_code,
            'photo_url' => $worker->photo ? Media::url($worker->photo) : null,
            'reason' => $worker->isSingleDay()
                ? 'Day worker — ' . $worker->valid_from->format('d M Y')
                : 'Contract until ' . $worker->valid_to->format('d M Y'),
            'gate' => $log?->gate_name,
            'expected_out' => null,
            'gate_out_at' => $log?->out_at?->format('h:i A'),
            'gate_in_at' => $log?->in_at?->format('h:i A'),
            'returning' => false,
            'escort' => null,
            // Surfaced, never enforced: a missing police check is the office's problem to
            // chase, not a reason to strand a worker at the gate.
            'police_verified' => (bool) $worker->police_verified,
        ];
    }

    private function todayLog(CampusWorker $worker): ?CampusWorkerLog
    {
        return CampusWorkerLog::withoutGlobalScopes()
            ->where('campus_worker_id', $worker->id)
            ->whereDate('log_date', now()->toDateString())
            ->first();
    }

    private function withinRearmWindow(CampusWorkerLog $log): bool
    {
        $last = $log->out_at ?? $log->in_at ?? $log->updated_at;

        return $last && abs($last->diffInSeconds(now())) < self::REARM_SECONDS;
    }
}
