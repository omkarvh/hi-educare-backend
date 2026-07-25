<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Alerts\AlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Reads NEW error lines from the Laravel log since the last run and sends
 * the superadmin ONE summarized Telegram message (grouped by error type).
 *
 * Deliberately a scheduled digest, not a live Monolog handler: a live
 * handler adds HTTP latency inside already-failing requests, can storm the
 * chat during an outage, and risks recursion (a Telegram failure logs an
 * error, which would alert Telegram again...).
 */
class SendErrorDigest extends Command
{
    protected $signature = 'alerts:error-digest';
    protected $description = 'Send a Telegram digest of new log errors to the superadmin';

    private const STATE_KEY  = 'alerts:error-digest:cursor';
    private const MAX_BYTES  = 2 * 1024 * 1024; // hard cap per run
    private const MAX_GROUPS = 6;

    public function handle(AlertService $alerts): int
    {
        if (!$alerts->enabled(AlertService::CATEGORY_ERRORS)) {
            $this->info('Error digest disabled or superadmin Telegram not configured.');
            return self::SUCCESS;
        }

        // LOG_CHANNEL=daily writes dated files; fall back to the single file.
        $file = collect([
            storage_path('logs/laravel-' . now()->format('Y-m-d') . '.log'),
            storage_path('logs/laravel.log'),
        ])->first(fn (string $f) => is_file($f));

        if (!$file) {
            $this->info('No log file found.');
            return self::SUCCESS;
        }

        $size   = filesize($file) ?: 0;
        $cursor = Cache::get(self::STATE_KEY, ['file' => null, 'offset' => 0]);

        // New day's file (or rotated/truncated file): start from the top.
        $offset = ($cursor['file'] === basename($file) && $cursor['offset'] <= $size)
            ? (int) $cursor['offset']
            : 0;

        $skipped = false;
        if (($size - $offset) > self::MAX_BYTES) {
            // Log grew enormously since last run — read only the tail so one
            // runaway error loop can't OOM this command.
            $offset  = $size - self::MAX_BYTES;
            $skipped = true;
        }

        $chunk = '';
        if ($size > $offset) {
            $fh = fopen($file, 'rb');
            if ($fh === false) {
                return self::FAILURE;
            }
            fseek($fh, $offset);
            $chunk = stream_get_contents($fh, self::MAX_BYTES) ?: '';
            fclose($fh);

            if ($skipped) {
                // Drop the (probably partial) first line after jumping in.
                $chunk = (string) strstr($chunk, "\n");
            }
        }

        // Advance the cursor no matter what — an error inside message building
        // must not make the next run re-report the same window.
        Cache::put(self::STATE_KEY, ['file' => basename($file), 'offset' => $size], now()->addDays(7));

        $groups = $this->groupErrors($chunk);
        if (empty($groups)) {
            $this->info('No new errors.');
            return self::SUCCESS;
        }

        $total = array_sum(array_column($groups, 'count'));

        $lines = ['🟡 <b>Error digest</b> — ' . $total . ' new error(s)' . ($skipped ? ' (log grew >2 MB, oldest skipped)' : ''), ''];
        foreach (array_slice($groups, 0, self::MAX_GROUPS) as $group) {
            $lines[] = "{$group['count']}× " . e($group['example']);
        }
        if (count($groups) > self::MAX_GROUPS) {
            $lines[] = '… and ' . (count($groups) - self::MAX_GROUPS) . ' more error type(s).';
        }
        $lines[] = '';
        $lines[] = '🔗 Log Explorer: ' . url('/superadmin/system-health');

        $alerts->send(AlertService::CATEGORY_ERRORS, implode("\n", $lines));

        $this->info("Digest sent: {$total} error(s) in " . count($groups) . ' group(s).');
        return self::SUCCESS;
    }

    /**
     * Group ERROR+ lines by a normalized signature.
     *
     * @return array<int, array{count: int, example: string}> sorted by count desc
     */
    private function groupErrors(string $chunk): array
    {
        $groups = [];

        foreach (explode("\n", $chunk) as $line) {
            if (!preg_match('/^\[\d{4}-\d{2}-\d{2}[^\]]*\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s*(.+)$/', $line, $m)) {
                continue;
            }

            // Message only — cut the JSON context blob and stack-trace tails.
            $message = trim(Str::before($m[2], ' {"'));

            // Mask long token-like runs (hashes, API keys, base64) BEFORE the
            // message can reach Telegram.
            $message = preg_replace('/[A-Za-z0-9+\/=_\-]{24,}/', '…', $message) ?? $message;
            $message = Str::limit($message, 120);

            // Signature: collapse numbers/quoted values so "ID: 7" and
            // "ID: 9" count as the same error type.
            $signature = strtolower(preg_replace(['/\d+/', "/'[^']*'/", '/"[^"]*"/'], ['#', "'…'", '"…"'], $message) ?? $message);
            $signature = substr($signature, 0, 90);

            if (!isset($groups[$signature])) {
                $groups[$signature] = ['count' => 0, 'example' => $message];
            }
            $groups[$signature]['count']++;
            $groups[$signature]['example'] = $message; // keep the most recent wording
        }

        usort($groups, fn ($a, $b) => $b['count'] <=> $a['count']);

        return array_values($groups);
    }
}
