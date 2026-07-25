<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Sends the "Login Alert" Telegram message OFF the login request.
 *
 * The Login event listener (SendLoginTelegramAlert) builds the message while it
 * still has the HTTP request context (for the client IP), then dispatches this
 * job. All the slow network I/O — the Telegram Bot API calls, which can block
 * for ~20s+ each when Telegram is unreachable — happens on the queue worker,
 * so a Telegram outage can never slow down or block the user's login.
 */
class SendTelegramLoginAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Keep the worker from getting stuck if Telegram hangs. */
    public int $timeout = 45;

    /** One retry is plenty — this is a best-effort, non-critical alert. */
    public int $tries = 2;

    public function __construct(
        public string $message,
        public ?int $schoolId = null,
    ) {}

    public function handle(TelegramService $telegram): void
    {
        try {
            // 1. Always notify the Superadmin (platform-level bot).
            $telegram->sendToSuperadmin($this->message);

            // 2. Also notify the School bot, if this was a school user.
            if ($this->schoolId) {
                $school = School::find($this->schoolId);
                if ($school) {
                    $telegram->sendToSchool($school, $this->message);
                }
            }
        } catch (\Throwable $e) {
            // Best-effort alert — never let a failure escalate into a failed job storm.
            Log::error('SendTelegramLoginAlert job: ' . $e->getMessage(), [
                'school_id' => $this->schoolId,
            ]);
        }
    }
}
