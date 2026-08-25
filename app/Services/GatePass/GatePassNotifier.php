<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Models\GatePass;
use App\Notifications\GatePassIssuedNotification;
use App\Notifications\GatePassMovementNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Tells the parent what happened to their child.
 *
 * Two hard rules, both defensive:
 *
 *  1. **Never throw into the gate flow.** A guard must never be blocked because a
 *     push token expired or an SMS gateway timed out. Every send is wrapped, and a
 *     failure is logged, not raised.
 *  2. **Only student passes.** A staff short-leave pass has no parent to tell.
 */
class GatePassNotifier
{
    public function __construct(private readonly GatePassDefaultsService $defaults) {}

    /** The pass has been approved and is now real. */
    public function passApproved(GatePass $pass): void
    {
        if (! $this->shouldNotify($pass, 'notify_parent_on_approve')) {
            return;
        }

        $this->send($pass, new GatePassIssuedNotification($pass), 'approved');
    }

    /** The child actually walked out — the one the parent cares about. */
    public function wentOut(GatePass $pass): void
    {
        if (! $this->shouldNotify($pass, 'notify_parent_on_exit')) {
            return;
        }

        $this->send(
            $pass,
            new GatePassMovementNotification($pass, GatePassMovementNotification::OUT),
            'exit'
        );
    }

    /** Back on campus. Shares the exit toggle — one journey, one decision. */
    public function cameBack(GatePass $pass): void
    {
        if (! $this->shouldNotify($pass, 'notify_parent_on_exit')) {
            return;
        }

        $this->send(
            $pass,
            new GatePassMovementNotification($pass, GatePassMovementNotification::IN),
            'return'
        );
    }

    // --------------------------------------------------------------------- internals

    private function shouldNotify(GatePass $pass, string $settingKey): bool
    {
        if (! $pass->isStudentPass() || ! $pass->student_id) {
            return false;
        }

        return (bool) $this->defaults
            ->settingsOrDefault((int) $pass->school_id)
            ->{$settingKey};
    }

    private function send(GatePass $pass, object $notification, string $label): void
    {
        // Deferred to commit so a rolled-back crossing never tells a parent their
        // child left the building. Outside a transaction this runs immediately.
        DB::afterCommit(function () use ($pass, $notification, $label) {
            try {
                // `parent` resolves the guardian's own account by guardian_email,
                // falling back to the student's account. It returns a User directly —
                // it is NOT a relation, so there is no ->user on the far side of it.
                $recipient = $pass->student?->parent;

                if (! $recipient) {
                    Log::info("[GATE PASS] No notifiable user for pass {$pass->pass_no}; {$label} alert skipped.");

                    return;
                }

                $recipient->notify($notification);
            } catch (\Throwable $e) {
                // A gate must keep working when messaging does not.
                Log::error("[GATE PASS] {$label} notification failed for {$pass->pass_no}: " . $e->getMessage());
            }
        });
    }
}
