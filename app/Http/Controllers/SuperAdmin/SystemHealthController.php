<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\ServerMetrics;
use App\Services\SystemCompatibility;
use App\Support\ErrorId;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * System Health Center: scheduled self-tests, hosting compatibility matrix
 * and the log explorer. Built to answer "is this installation healthy and
 * why not?" without SSH access — the support-deflection page.
 */
class SystemHealthController extends Controller
{
    /** Entries returned per log page. */
    private const LOG_PAGE_SIZE = 50;

    /** Max bytes scanned per log request (bounds worst-case work). */
    private const LOG_MAX_SCAN = 2 * 1024 * 1024;

    public function index(SystemCompatibility $compatibility, ServerMetrics $metrics): View
    {
        // Latest self-test results (null when checks have never run)
        $checkResults = null;
        try {
            if (app()->bound(\Spatie\Health\ResultStores\ResultStore::class)) {
                $checkResults = app(\Spatie\Health\ResultStores\ResultStore::class)->latestResults();
            }
        } catch (\Throwable $e) {
            $checkResults = null;
        }

        // Live server + database vital signs (shared service, cached 60s).
        $bundle = $metrics->cachedBundle();
        $serverStats = $bundle['serverStats'];
        $dbStats = $bundle['dbStats'];

        return view('superadmin.system-health', [
            'checkResults' => $checkResults,
            'compatibility' => $compatibility->evaluate(),
            'logFiles' => $this->listLogFiles(),
            'serverStats' => $serverStats,
            'dbStats' => $dbStats,
            'capacityStats' => $metrics->capacityEstimates($serverStats),
            // is_link()/file_exists() alone misreport a Windows junction; use the
            // junction-aware resolver so this agrees with the Compatibility Matrix.
            'storageIsLinked' => \App\Services\SystemCompatibility::storageLinkState() === 'linked',
        ]);
    }

    /**
     * Run the health self-tests on demand ("Run Now" button).
     */
    public function runChecks(): JsonResponse
    {
        try {
            Artisan::call('health:check');

            // Push ok→failed / failed→ok transitions to the superadmin
            // Telegram bot. Transition-based, so re-running never re-spams.
            try {
                app(\App\Services\Alerts\HealthAlertEvaluator::class)->evaluate();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Health alert evaluation failed: ' . $e->getMessage());
            }

            return response()->json(['success' => true, 'message' => 'Self-tests completed.']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => ErrorId::userMessage('running the system self-tests', $e),
            ], 500);
        }
    }

    // =========================================================================
    //  LOG EXPLORER
    // =========================================================================

    /**
     * List available log files (JSON refresh for the file picker).
     */
    public function logFiles(): JsonResponse
    {
        return response()->json(['files' => $this->listLogFiles()]);
    }

    /**
     * Read a page of log entries, newest first, without ever loading the
     * whole file. Pagination walks backwards through the file via a byte
     * cursor; level filter and text search are applied per entry.
     */
    public function logView(Request $request): JsonResponse
    {
        $file = $this->resolveLogFile((string) $request->query('file', ''));
        if ($file === null) {
            return response()->json(['success' => false, 'message' => 'Unknown log file.'], 404);
        }

        $cursor = $request->filled('cursor') ? max(0, (int) $request->query('cursor')) : null;
        $level = strtolower((string) $request->query('level', 'all'));
        $search = trim((string) $request->query('q', ''));

        try {
            $result = $this->readEntriesBackward($file, $cursor, $level, $search);

            return response()->json([
                'success' => true,
                'entries' => $result['entries'],
                'next_cursor' => $result['next_cursor'],
                'scanned_bytes' => $result['scanned_bytes'],
                'file_size' => filesize($file),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => ErrorId::userMessage('reading the log file', $e),
            ], 500);
        }
    }

    /**
     * Download a full log file (streamed — no memory spike).
     */
    public function logDownload(Request $request)
    {
        $file = $this->resolveLogFile((string) $request->query('file', ''));
        if ($file === null) {
            abort(404);
        }

        return response()->download($file, basename($file), [
            'Content-Type' => 'text/plain',
        ]);
    }

    /**
     * Delete a single log file (root admin only, via route middleware).
     */
    public function logDelete(Request $request): JsonResponse
    {
        $file = $this->resolveLogFile((string) $request->input('file', ''));
        if ($file === null) {
            return response()->json(['success' => false, 'message' => 'Unknown log file.'], 404);
        }

        try {
            File::delete($file);

            return response()->json(['success' => true, 'message' => basename($file) . ' deleted.']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => ErrorId::userMessage('deleting the log file', $e),
            ], 500);
        }
    }

    // =========================================================================
    //  Private helpers
    // =========================================================================

    /**
     * @return list<array{name: string, size: int, size_human: string, modified: string}>
     */
    private function listLogFiles(): array
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return array_values(array_map(function (string $path) {
            $size = (int) filesize($path);

            return [
                'name' => basename($path),
                'size' => $size,
                'size_human' => $this->humanSize($size),
                'modified' => date('Y-m-d H:i', (int) filemtime($path)),
            ];
        }, $files));
    }

    /**
     * Validate a user-supplied log filename and resolve it to a real path
     * inside storage/logs. Returns null for anything suspicious.
     */
    private function resolveLogFile(string $name): ?string
    {
        if (!preg_match('/^laravel(-\d{4}-\d{2}-\d{2})?\.log$/', $name)) {
            return null;
        }

        $path = storage_path('logs' . DIRECTORY_SEPARATOR . $name);
        $real = realpath($path);
        $logsDir = realpath(storage_path('logs'));

        if ($real === false || $logsDir === false || !str_starts_with($real, $logsDir)) {
            return null;
        }

        return $real;
    }

    /**
     * Walk backwards through the file from $cursor (or EOF), parse complete
     * multi-line log entries and return up to LOG_PAGE_SIZE matches.
     *
     * @return array{entries: list<array<string, mixed>>, next_cursor: int|null, scanned_bytes: int}
     */
    private function readEntriesBackward(string $path, ?int $cursor, string $level, string $search): array
    {
        $size = (int) filesize($path);
        $end = ($cursor === null || $cursor > $size) ? $size : $cursor;

        if ($end <= 0) {
            return ['entries' => [], 'next_cursor' => null, 'scanned_bytes' => 0];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Could not open log file for reading.');
        }

        try {
            // Accumulate a window backwards until we have plenty of entries
            // or hit the scan budget / start of file.
            $chunkSize = 128 * 1024;
            $buffer = '';
            $pos = $end;
            $scanned = 0;

            while ($pos > 0 && $scanned < self::LOG_MAX_SCAN) {
                $readStart = max(0, $pos - $chunkSize);
                $readLen = $pos - $readStart;
                fseek($handle, $readStart);
                $buffer = (string) fread($handle, $readLen) . $buffer;
                $pos = $readStart;
                $scanned += $readLen;

                // Enough raw entries to fill a page even after filtering?
                if (preg_match_all('/^\[\d{4}-\d{2}-\d{2}[^\]]*\]/m', $buffer) > self::LOG_PAGE_SIZE * 4) {
                    break;
                }
            }

            preg_match_all('/^\[\d{4}-\d{2}-\d{2}[^\]]*\]/m', $buffer, $matches, PREG_OFFSET_CAPTURE);
            $starts = array_column($matches[0], 1);

            if (empty($starts)) {
                // Window contains no entry start: if we reached the file
                // start there is nothing more; otherwise let the client
                // continue from where this window began.
                return [
                    'entries' => [],
                    'next_cursor' => $pos > 0 ? $pos : null,
                    'scanned_bytes' => $scanned,
                ];
            }

            $entries = [];
            $oldestExamined = null;

            for ($i = count($starts) - 1; $i >= 0; $i--) {
                $from = $starts[$i];
                $to = ($i + 1 < count($starts)) ? $starts[$i + 1] : strlen($buffer);
                $text = substr($buffer, $from, $to - $from);
                $oldestExamined = $pos + $from;

                $entry = $this->parseEntry($text);
                if ($entry === null) {
                    continue;
                }

                if (!$this->matchesLevel($entry['level'], $level)) {
                    continue;
                }

                if ($search !== '' && stripos($text, $search) === false) {
                    continue;
                }

                $entries[] = $entry;

                if (count($entries) >= self::LOG_PAGE_SIZE) {
                    break;
                }
            }

            // Next page continues just before the oldest entry we examined.
            $nextCursor = ($oldestExamined !== null && $oldestExamined > 0) ? $oldestExamined : null;
            // Fully examined the window down to file start without filling a page
            if ($nextCursor !== null && $pos === 0 && count($entries) < self::LOG_PAGE_SIZE && $oldestExamined === $starts[0]) {
                $nextCursor = null;
            }

            return ['entries' => $entries, 'next_cursor' => $nextCursor, 'scanned_bytes' => $scanned];
        } finally {
            fclose($handle);
        }
    }

    /**
     * Parse one raw multi-line entry into its display parts.
     *
     * @return array{time: string, channel: string, level: string, message: string, detail: string}|null
     */
    private function parseEntry(string $text): ?array
    {
        if (!preg_match('/^\[([^\]]+)\]\s+([\w-]+)\.(\w+):\s?(.*)$/m', $text, $m)) {
            return null;
        }

        $firstLineEnd = strpos($text, "\n");
        $detail = $firstLineEnd === false ? '' : trim(substr($text, $firstLineEnd + 1));

        $message = trim($m[4]);
        // Keep the message readable: cut the trailing JSON context blob
        $bracePos = strpos($message, ' {"');
        if ($bracePos !== false) {
            $detail = substr($message, $bracePos + 1) . ($detail !== '' ? "\n" . $detail : '');
            $message = substr($message, 0, $bracePos);
        }

        return [
            'time' => $m[1],
            'channel' => $m[2],
            'level' => strtoupper($m[3]),
            'message' => mb_substr($message, 0, 500),
            'detail' => mb_substr($detail, 0, 5000),
        ];
    }

    private function matchesLevel(string $entryLevel, string $filter): bool
    {
        return match ($filter) {
            'error' => in_array($entryLevel, ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true),
            'warning' => $entryLevel === 'WARNING',
            'info' => in_array($entryLevel, ['INFO', 'NOTICE', 'DEBUG'], true),
            default => true,
        };
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1024 ** 3) {
            return round($bytes / 1024 ** 3, 2) . ' GB';
        }
        if ($bytes >= 1024 ** 2) {
            return round($bytes / 1024 ** 2, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }

        return $bytes . ' B';
    }
}
