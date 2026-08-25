<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\NsfwScan as NsfwScanModel;
use App\Services\Nsfw\NsfwChromeEngine;
use App\Services\Nsfw\NsfwModerationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Server-side scan pass: classify pending images with an auto-detected engine.
 *
 * Engine order: Chrome (reuses the PDF engine's headless browser, zero install)
 * → Node (scripts/nsfw_scan.js, if tfjs-node is installed). If neither is usable,
 * the browser-manual button on the Content Safety page is the fallback.
 */
class NsfwScan extends Command
{
    protected $signature = 'nsfw:scan
        {--limit= : Max pending images to classify this run}
        {--engine= : Force an engine: chrome|node (default: auto)}';

    protected $description = 'Classify pending images for NSFW content using the server engine (Chrome/Node)';

    public function handle(NsfwModerationService $service): int
    {
        if (!$service->isEnabled()) {
            $this->warn('NSFW module is disabled. Nothing to do.');
            return self::SUCCESS;
        }

        $limit = $this->option('limit') !== null
            ? (int) $this->option('limit')
            : (int) config('nsfw.batch_size', 200);

        $engine = $this->option('engine') ?: $this->detectEngine();
        if ($engine === null) {
            $this->error('No server scan engine available (Chrome not found, Node deps not installed). Use the browser-manual scan on the Content Safety page.');
            return self::FAILURE;
        }
        $this->info("Engine: {$engine}");

        // Only local public-disk files can be handed to a server engine by path.
        if (config('filesystems.disks.public.driver') !== 'local') {
            $this->warn('Public disk is not local (cloud). Server engines need local paths — use the browser engine for cloud media.');
            return self::SUCCESS;
        }

        $pending = NsfwScanModel::pending()->where('disk', 'public')->limit($limit)->get();
        if ($pending->isEmpty()) {
            $this->info('No pending images.');
            return self::SUCCESS;
        }

        // Map absolute path → scan row (skip files that vanished).
        $public = Storage::disk('public');
        $byPath = [];
        foreach ($pending as $scan) {
            if ($public->exists($scan->path)) {
                $byPath[$public->path($scan->path)] = $scan;
            } else {
                $service->markError($scan, 'file missing at scan time', $engine);
            }
        }

        if ($byPath === []) {
            $this->info('Nothing to classify.');
            return self::SUCCESS;
        }

        $this->info('Classifying ' . count($byPath) . ' image(s)…');

        $verdicts = $engine === 'node'
            ? $this->runNode(array_keys($byPath))
            : app(NsfwChromeEngine::class)->scan(array_keys($byPath));

        $flagged = 0;
        $errors  = 0;
        foreach ($byPath as $absPath => $scan) {
            $v = $verdicts[$absPath] ?? ['error' => 'no verdict returned'];
            if (isset($v['error'])) {
                $service->markError($scan, (string) $v['error'], $engine);
                $errors++;
                continue;
            }
            $scan = $service->recordVerdict($scan, (float) ($v['unsafe'] ?? 0), (array) ($v['labels'] ?? []), $engine);
            if (in_array($scan->status, ['flagged', 'quarantined'], true)) {
                $flagged++;
            }
        }

        $this->info("Done — classified " . count($byPath) . ", flagged {$flagged}, errors {$errors}.");
        return self::SUCCESS;
    }

    private function detectEngine(): ?string
    {
        if (app(NsfwChromeEngine::class)->available()) {
            return 'chrome';
        }
        if ($this->nodeReady()) {
            return 'node';
        }
        return null;
    }

    private function nodeReady(): bool
    {
        $node = @shell_exec('node --version 2>&1');
        if ($node === null || !str_starts_with(trim((string) $node), 'v')) {
            return false;
        }
        return is_file(base_path('scripts/nsfw_scan.js'))
            && is_dir(base_path('scripts/node_modules/@tensorflow/tfjs-node'));
    }

    /**
     * @param array<int,string> $paths
     * @return array<string, array{unsafe?: float, labels?: array<string,float>, error?: string}>
     */
    private function runNode(array $paths): array
    {
        $args = implode(' ', array_map('escapeshellarg', $paths));
        $cmd  = 'node ' . escapeshellarg(base_path('scripts/nsfw_scan.js')) . ' ' . $args . ' 2>&1';
        $out  = shell_exec($cmd);

        $rows = json_decode(trim((string) $out), true);
        if (!is_array($rows) || isset($rows['fatal'])) {
            return [];
        }

        $byPath = [];
        foreach ($rows as $r) {
            if (isset($r['path'])) {
                $byPath[$r['path']] = $r;
            }
        }
        return $byPath;
    }
}
