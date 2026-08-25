<?php

namespace App\Console\Commands;

use App\Models\School\BiometricCommand;
use Illuminate\Console\Command;

/**
 * Rescues device commands that got stuck in 'processing' — fetched by a device
 * (via /iclock/getrequest or the agent /config) but never ACK'd because the
 * device rebooted or dropped mid-apply. Without this, an enrollment could show
 * "Queued" forever.
 *
 *   - processing + fetched > STALE_MINUTES ago  → back to 'pending' (re-sent),
 *     attempts++.
 *   - once attempts reaches MAX_ATTEMPTS         → 'failed' (surfaces to the admin
 *     instead of hanging).
 */
class RequeueStaleBiometricCommands extends Command
{
    protected $signature = 'biometric:requeue-stale-commands';
    protected $description = 'Requeue device commands stuck in processing; fail them after repeated no-response.';

    private const STALE_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    public function handle(): int
    {
        $cutoff = now()->subMinutes(self::STALE_MINUTES);

        $stale = BiometricCommand::where('status', 'processing')
            ->where(function ($q) use ($cutoff) {
                $q->where('fetched_at', '<', $cutoff)->orWhereNull('fetched_at');
            })
            ->get();

        $requeued = 0;
        $failed = 0;

        foreach ($stale as $cmd) {
            $attempts = (int) ($cmd->attempts ?? 0) + 1;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $cmd->update([
                    'status' => 'failed',
                    'attempts' => $attempts,
                    'result' => 'No device response after ' . self::MAX_ATTEMPTS . ' attempts.',
                    'executed_at' => now(),
                ]);
                $failed++;
            } else {
                $cmd->update([
                    'status' => 'pending',
                    'attempts' => $attempts,
                    'fetched_at' => null,
                ]);
                $requeued++;
            }
        }

        $this->info("Requeued {$requeued}, failed {$failed} stale biometric command(s).");

        return self::SUCCESS;
    }
}
