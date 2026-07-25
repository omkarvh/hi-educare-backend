<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Backup\DatabaseDumpService;
use App\Services\ServerMetrics;
use App\Services\UpdateSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ZipArchive;

/**
 * Enterprise-grade, chunked-upload update system for shared hosting.
 *
 * Protocol:
 *   1. POST /init        — Initialize upload session
 *   2. POST /chunk       — Upload a single chunk (repeat N times)
 *   3. POST /verify      — Reassemble + SHA-256 + extract + validate
 *   4. POST /deploy      — DB snapshot → file backup → copy → migrate → seed → cache clear
 *   5. POST /finalize    — Cleanup staging/backup
 *   6. GET  /status      — Check for active/incomplete sessions (resume)
 *   7. POST /rollback    — Emergency restore from backup (files + optional DB snapshot)
 */
class SystemUpdateController extends Controller
{
    /**
     * Protected paths that are NEVER overwritten during update.
     * Relative to project root; checked as prefix match.
     *
     * @var list<string>
     */
    private const PROTECTED_PATHS = [
        '.env',
        'storage',
        '.git',
        'node_modules',
    ];

    // =========================================================================
    //  0. GET /software-updates — the page (updater UI + deploy history)
    // =========================================================================

    /**
     * Software Updates page: the chunked update manager plus a persisted
     * history of past deploys and rollbacks.
     */
    public function page(ServerMetrics $metrics): View
    {
        $history = DB::table('system_update_history')->orderByDesc('id')->limit(50)->get();

        return view('superadmin.software-updates', [
            'updaterInfo' => $metrics->updaterInfo(),
            'history' => $history,
        ]);
    }

    /**
     * Persist one row to the update history ledger. No-op when a session never
     * actually deployed (e.g. a discarded upload that has no new version).
     */
    private function recordHistory(UpdateSession $session, string $status): void
    {
        try {
            if ($status === 'success' && empty($session->newVersion)) {
                return;
            }

            DB::table('system_update_history')->insert([
                'previous_version' => $session->previousVersion ?: null,
                'new_version'      => $session->newVersion ?: null,
                'status'           => $status,
                'performed_by'     => optional(Auth::user())->name ?: optional(Auth::user())->email,
                'created_at'       => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record update history', ['error' => $e->getMessage()]);
        }

        // Telegram: updates and rollbacks are rare, high-stakes events the
        // superadmin should see even when someone else performed them.
        try {
            $by   = optional(Auth::user())->name ?: 'unknown';
            $from = $session->previousVersion ?: '?';
            $to   = $session->newVersion ?: '?';

            $message = $status === 'success'
                ? "🚀 <b>Software updated</b>\n" . e($from) . ' → <b>' . e($to) . '</b>' . "\n👤 " . e($by)
                : "⏪ <b>Update ROLLED BACK</b>\nRestored " . e($from) . "\n👤 " . e($by);

            app(\App\Services\Alerts\AlertService::class)->sendQueued(
                \App\Services\Alerts\AlertService::CATEGORY_HEALTH,
                $message
            );
        } catch (\Throwable $e) {
            Log::warning('Update alert failed', ['error' => $e->getMessage()]);
        }
    }

    // =========================================================================
    //  1. GET /status — Resume detection
    // =========================================================================

    /**
     * Check for an active (non-terminal) update session.
     * The frontend calls this on page load to offer resume.
     */
    public function status(): JsonResponse
    {
        $session = UpdateSession::findActive();

        if ($session === null) {
            return response()->json([
                'active'  => false,
                'session' => null,
            ]);
        }

        return response()->json([
            'active'  => true,
            'session' => $session->toArray(),
        ]);
    }

    // =========================================================================
    //  2. POST /init — Initialize upload session
    // =========================================================================

    /**
     * Start a new chunked upload session.
     *
     * Expected payload:
     *   filename:      string  — Original filename (e.g. "update-v3.0.0.zip")
     *   file_size:     int     — Total file size in bytes
     *   total_chunks:  int     — Number of chunks the client will send
     *   chunk_size:    int     — Size of each chunk in bytes
     *   file_checksum: string  — SHA-256 hex digest of the complete file
     */
    public function init(Request $request): JsonResponse
    {
        $request->validate([
            'filename'      => 'required|string|max:255',
            'file_size'     => 'required|integer|min:1',
            'total_chunks'  => 'required|integer|min:1|max:10000',
            'chunk_size'    => 'required|integer|min:1024',
            'file_checksum' => 'required|string|size:64', // SHA-256 hex = 64 chars
        ]);

        // Pre-flight checks
        $errors = $this->preflightChecks($request->integer('file_size'));
        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Pre-flight checks failed.',
                'errors'  => $errors,
            ], 422);
        }

        // Cancel any existing active session (only one update at a time)
        $existing = UpdateSession::findActive();
        if ($existing !== null) {
            $existing->markFailed('Superseded by a new upload session.');
            $existing->destroy();
        }

        // Purge stale sessions older than 24 hours
        UpdateSession::purgeStale(24);

        $session = UpdateSession::create(
            filename:     $request->input('filename'),
            fileSize:     $request->integer('file_size'),
            totalChunks:  $request->integer('total_chunks'),
            chunkSize:    $request->integer('chunk_size'),
            fileChecksum: $request->input('file_checksum'),
        );

        $session->addLog('✓ Upload session initialized');
        $session->addLog('  File: ' . $session->filename . ' (' . round($session->fileSize / 1024 / 1024, 1) . ' MB)');
        $session->addLog('  Chunks: ' . $session->totalChunks . ' × ' . round($session->chunkSize / 1024) . ' KB');

        return response()->json([
            'success'    => true,
            'session_id' => $session->id,
            'session'    => $session->toArray(),
        ]);
    }

    // =========================================================================
    //  3. POST /chunk — Receive a single chunk
    // =========================================================================

    /**
     * Receive and append a single chunk to the staging ZIP file.
     *
     * Expected:
     *   Header X-Update-Session:  session ID
     *   Header X-Chunk-Index:     0-based chunk index
     *   Body:                     raw binary chunk data (multipart file field "chunk")
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        // Bump limits for this request only
        set_time_limit(120);

        $sessionId  = (string) $request->header('X-Update-Session', $request->input('session_id', ''));
        $chunkIndex = (int) $request->header('X-Chunk-Index', $request->input('chunk_index', '-1'));

        if (empty($sessionId) || $chunkIndex < 0) {
            return response()->json([
                'success' => false,
                'message' => 'Missing session ID or chunk index.',
            ], 400);
        }

        $session = UpdateSession::load($sessionId);
        if ($session === null) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found. It may have expired.',
            ], 404);
        }

        if ($session->state !== UpdateSession::STATE_UPLOADING) {
            return response()->json([
                'success' => false,
                'message' => 'Session is not in uploading state (current: ' . $session->state . ').',
            ], 409);
        }

        if ($chunkIndex >= $session->totalChunks) {
            return response()->json([
                'success' => false,
                'message' => 'Chunk index ' . $chunkIndex . ' exceeds total chunks ' . $session->totalChunks . '.',
            ], 400);
        }

        // Skip if already received (idempotent for retries)
        if ($session->hasChunk($chunkIndex)) {
            return response()->json([
                'success'         => true,
                'chunk_index'     => $chunkIndex,
                'already_existed' => true,
                'received_count'  => $session->receivedCount(),
                'total_chunks'    => $session->totalChunks,
                'upload_progress' => $session->uploadProgress(),
            ]);
        }

        // Read chunk data from the uploaded file
        if (!$request->hasFile('chunk')) {
            return response()->json([
                'success' => false,
                'message' => 'No chunk data received in the request.',
            ], 400);
        }

        $chunkFile = $request->file('chunk');
        $chunkData = file_get_contents($chunkFile->getRealPath());

        if ($chunkData === false || strlen($chunkData) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Received empty chunk data.',
            ], 400);
        }

        // Append chunk to the staging ZIP file at the correct offset
        $stagingPath = $session->stagingZipPath();

        // Ensure parent directory exists
        $parentDir = dirname($stagingPath);
        if (!File::isDirectory($parentDir)) {
            File::makeDirectory($parentDir, 0755, true, true);
        }

        // Write at the exact byte offset for this chunk
        $handle = fopen($stagingPath, 'cb'); // create + binary, don't truncate
        if ($handle === false) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to open staging file for writing.',
            ], 500);
        }

        $offset = $chunkIndex * $session->chunkSize;
        fseek($handle, $offset);
        $written = fwrite($handle, $chunkData);
        fclose($handle);

        if ($written === false || $written === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to write chunk data to disk.',
            ], 500);
        }

        $session->recordChunk($chunkIndex);

        return response()->json([
            'success'         => true,
            'chunk_index'     => $chunkIndex,
            'bytes_written'   => $written,
            'received_count'  => $session->receivedCount(),
            'total_chunks'    => $session->totalChunks,
            'upload_progress' => $session->uploadProgress(),
            'all_received'    => $session->allChunksReceived(),
        ]);
    }

    // =========================================================================
    //  4. POST /verify — Verify integrity + extract + validate
    // =========================================================================

    /**
     * After all chunks uploaded: verify SHA-256, extract ZIP, validate contents.
     */
    public function verify(Request $request): JsonResponse
    {
        set_time_limit(300);
        ini_set('memory_limit', '256M');

        $sessionId = (string) $request->input('session_id', '');
        $session = $this->loadSessionOrFail($sessionId);
        if ($session instanceof JsonResponse) {
            return $session;
        }

        if ($session->state !== UpdateSession::STATE_UPLOADING) {
            return response()->json([
                'success' => false,
                'message' => 'Session is not ready for verification (current: ' . $session->state . ').',
            ], 409);
        }

        if (!$session->allChunksReceived()) {
            $missing = $session->missingChunks();
            return response()->json([
                'success'        => false,
                'message'        => 'Not all chunks received. Missing: ' . implode(', ', array_slice($missing, 0, 20)),
                'missing_chunks' => $missing,
            ], 400);
        }

        $session->transitionTo(UpdateSession::STATE_VERIFYING);
        $session->addLog('');
        $session->addLog('─── Verification Phase ───');

        try {
            $stagingZip = $session->stagingZipPath();

            // Step 1: Verify file exists and has expected size
            if (!File::exists($stagingZip)) {
                throw new \RuntimeException('Staging ZIP file not found on disk.');
            }

            $actualSize = filesize($stagingZip);
            $session->addLog('✓ Staging file exists (' . round($actualSize / 1024 / 1024, 1) . ' MB)');

            // Step 2: SHA-256 checksum verification (streaming — no full file load)
            $hash = hash_file('sha256', $stagingZip);
            if ($hash === false) {
                throw new \RuntimeException('Failed to compute SHA-256 checksum.');
            }

            if (!hash_equals($session->fileChecksum, $hash)) {
                throw new \RuntimeException(
                    'Checksum mismatch! Expected: ' . substr($session->fileChecksum, 0, 16) . '..., '
                    . 'Got: ' . substr($hash, 0, 16) . '... '
                    . 'The file may be corrupted. Please re-upload.'
                );
            }
            $session->addLog('✓ SHA-256 checksum verified');

            // Step 3: Extract ZIP
            $session->transitionTo(UpdateSession::STATE_EXTRACTING);

            if (!extension_loaded('zip')) {
                throw new \RuntimeException('PHP ZipArchive extension is not installed.');
            }

            $extractPath = $session->extractPath();
            if (File::isDirectory($extractPath)) {
                File::deleteDirectory($extractPath);
            }
            File::makeDirectory($extractPath, 0755, true, true);

            $zip = new ZipArchive();
            $openResult = $zip->open($stagingZip);
            if ($openResult !== true) {
                throw new \RuntimeException('Failed to open ZIP file (error code: ' . $openResult . '). File may be corrupted.');
            }

            $fileCount = $zip->numFiles;
            $session->addLog('✓ ZIP opened successfully (' . $fileCount . ' entries)');

            // Extract one file at a time to avoid memory spikes
            for ($i = 0; $i < $fileCount; $i++) {
                $entryName = $zip->getNameIndex($i);
                if ($entryName === false) {
                    continue;
                }
                $zip->extractTo($extractPath, $entryName);
            }
            $zip->close();
            $session->addLog('✓ ZIP extracted to staging (' . $fileCount . ' files)');

            // Step 4: Detect root inside ZIP (handle nested folders)
            $sourceRoot = $this->detectSourceRoot($extractPath);
            $session->addLog('✓ Source root: ' . basename($sourceRoot));

            // Step 5: Validate — must contain artisan file
            if (!File::exists($sourceRoot . '/artisan')) {
                throw new \RuntimeException(
                    'Invalid update package: missing "artisan" file. '
                    . 'Make sure you ZIP the project root, not a parent folder.'
                );
            }
            $session->addLog('✓ Package structure validated (artisan found)');

            // Step 6: Parse manifest if present
            $manifestPath = $sourceRoot . '/update_manifest.json';
            $manifest = null;
            if (File::exists($manifestPath)) {
                $manifestRaw = File::get($manifestPath);
                $manifest = json_decode($manifestRaw, true);
                if (!is_array($manifest)) {
                    $session->addLog('⚠ update_manifest.json exists but is not valid JSON — ignoring');
                    $manifest = null;
                } else {
                    $session->addLog('✓ Update manifest loaded (version: ' . ($manifest['version'] ?? 'unknown') . ')');
                }
            } else {
                $session->addLog('ℹ No update_manifest.json found — will auto-discover migrations');
            }

            $session->manifest = $manifest;

            // Step 7: Read new version from config/app.php in the package
            $newVersion = 'unknown';
            $newConfigPath = $sourceRoot . '/config/app.php';
            if (File::exists($newConfigPath)) {
                try {
                    // Safe read: don't execute, just pattern-match
                    $configContent = File::get($newConfigPath);
                    if (preg_match("/'version'\s*=>\s*'([^']+)'/", $configContent, $matches)) {
                        $newVersion = $matches[1];
                    }
                } catch (\Throwable $e) {
                    // Fall through with 'unknown'
                }
            }
            $session->newVersion = $newVersion;
            $session->addLog('✓ New version detected: ' . $newVersion);

            // Count files that will be deployed
            $deployableCount = $this->countDeployableFiles($sourceRoot);
            $session->addLog('✓ Deployable files: ' . $deployableCount);

            $session->transitionTo(UpdateSession::STATE_VERIFYING); // back to verified state
            $session->addLog('');
            $session->addLog('✅ Verification complete — ready to deploy');
            $session->save();

            return response()->json([
                'success'    => true,
                'session'    => $session->toArray(),
                'file_count' => $deployableCount,
                'new_version' => $newVersion,
                'manifest'   => $manifest,
            ]);

        } catch (\Throwable $e) {
            $session->markFailed($e->getMessage());
            Log::error('Update verify failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'session' => $session->toArray(),
            ], 500);
        }
    }

    // =========================================================================
    //  5. POST /deploy — The main deployment
    // =========================================================================

    /**
     * Deploy the verified update: backup → copy → migrate → seed → cache → relink.
     */
    public function deploy(Request $request): JsonResponse
    {
        set_time_limit(600);
        ini_set('memory_limit', '512M');

        $sessionId = (string) $request->input('session_id', '');
        $session = $this->loadSessionOrFail($sessionId);
        if ($session instanceof JsonResponse) {
            return $session;
        }

        // Must be in verifying state (just passed verification)
        if (!in_array($session->state, [UpdateSession::STATE_VERIFYING, UpdateSession::STATE_EXTRACTING], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Session is not ready for deployment (current: ' . $session->state . ').',
            ], 409);
        }

        $session->transitionTo(UpdateSession::STATE_DEPLOYING);
        $session->addLog('');
        $session->addLog('─── Deployment Phase ───');

        $maintenanceSecret = 'update-bypass-' . bin2hex(random_bytes(8));

        try {
            // Detect source root from extracted files
            $sourceRoot = $this->detectSourceRoot($session->extractPath());

            // --- Step 1: Pre-deploy manifest ---
            $manifest = [
                'session_id'       => $session->id,
                'deployed_at'      => now()->toIso8601String(),
                'previous_version' => $session->previousVersion,
                'new_version'      => $session->newVersion,
                'php_version'      => phpversion(),
                'server'           => php_uname(),
            ];
            File::put(
                storage_path('app/updates/deploy_manifest_' . $session->id . '.json'),
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
            $session->addLog('✓ Deploy manifest saved');

            // --- Step 2: Maintenance mode ---
            try {
                Artisan::call('down', ['--secret' => $maintenanceSecret]);
                $session->addLog('✓ Maintenance mode ON (bypass: /' . $maintenanceSecret . ')');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Could not enable maintenance mode: ' . $e->getMessage());
            }

            // --- Step 2b: Full database snapshot (BEFORE anything is modified) ---
            // If this fails we abort the whole deploy: at this point no file has
            // been copied and no migration has run, so aborting is 100% safe.
            $session->addLog('');
            $session->addLog('─── Database Snapshot ───');
            try {
                $dumper = app(DatabaseDumpService::class);
                $dumpStats = $dumper->dump(
                    $session->dbSnapshotPath(),
                    function (string $m) use ($session): void {
                        // Only surface milestone lines; per-table noise stays in file order
                        if (!str_contains($m, ': ')) {
                            $session->addLog('  ' . $m);
                        }
                    }
                );
                $session->dbSnapshot = true;
                $session->addLog('✓ Database snapshot created: '
                    . $dumpStats['tables'] . ' tables, ' . $dumpStats['rows'] . ' rows, '
                    . round($dumpStats['bytes'] / 1024 / 1024, 1) . ' MB');
            } catch (\Throwable $e) {
                throw new \RuntimeException(
                    'Database snapshot failed — deploy aborted BEFORE any file or database change was made. '
                    . 'Your application is untouched. Error: ' . $e->getMessage()
                );
            }

            // --- Step 3: Backup changed files ---
            $backupStats = $this->backupChangedFiles($sourceRoot, base_path(), $session->backupPath());
            $session->addLog('✓ Backed up ' . $backupStats['files'] . ' files that will be overwritten');

            // --- Step 4: Copy files ---
            $copyStats = $this->safeDirectoryCopy($sourceRoot, base_path());
            $session->addLog('✓ Files deployed: ' . $copyStats['files'] . ' files, ' . $copyStats['dirs'] . ' dirs (' . $copyStats['skipped'] . ' protected paths skipped)');

            // --- Step 5: Run migrations ---
            $session->addLog('');
            $session->addLog('─── Database Migrations ───');
            try {
                Artisan::call('migrate', ['--force' => true]);
                $migrationOutput = trim(Artisan::output());
                if (!empty($migrationOutput) && $migrationOutput !== 'Nothing to migrate.') {
                    // Split output into lines for the log
                    $lines = explode("\n", $migrationOutput);
                    foreach ($lines as $line) {
                        $trimmed = trim($line);
                        if (!empty($trimmed)) {
                            $session->addLog('  ' . $trimmed);
                        }
                    }
                    $session->addLog('✓ Migrations executed successfully');
                } else {
                    $session->addLog('✓ Database already up to date');
                }
            } catch (\Throwable $e) {
                $session->addLog('⚠ Migration error: ' . $e->getMessage());
                $session->addLog('ℹ A full database snapshot was taken before this deploy — '
                    . 'Rollback can restore both files AND the database to the pre-update state.');
                Log::error('Update migration error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                // Don't fail the entire update — migrations might be partially applied
            }

            // --- Step 6: Run seeders from manifest ---
            $seeders = $session->manifest['seeders'] ?? [];
            if (!empty($seeders)) {
                $session->addLog('');
                $session->addLog('─── Database Seeders ───');
                foreach ($seeders as $seederClass) {
                    try {
                        $fullClass = str_contains($seederClass, '\\')
                            ? $seederClass
                            : 'Database\\Seeders\\' . $seederClass;

                        Artisan::call('db:seed', [
                            '--class' => $fullClass,
                            '--force' => true,
                        ]);
                        $seederOutput = trim(Artisan::output());
                        $session->addLog('  ✓ ' . $seederClass . ($seederOutput ? ': ' . substr($seederOutput, 0, 100) : ''));
                    } catch (\Throwable $e) {
                        $session->addLog('  ⚠ ' . $seederClass . ' failed: ' . $e->getMessage());
                        Log::error('Update seeder error: ' . $seederClass, [
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }
                }
            }

            // --- Step 7: Clear all caches ---
            $session->addLog('');
            $session->addLog('─── Post-Deploy Cleanup ───');
            try {
                Artisan::call('optimize:clear');
                $session->addLog('✓ All caches cleared');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Cache clear warning: ' . $e->getMessage());
            }

            // --- Step 8: Fix storage link ---
            // Junction-aware: is_link() returns false for a Windows junction, so
            // the old is_link()-only check treated a healthy junction as a ghost
            // and ran File::deleteDirectory() through it — deleting the real
            // uploaded files in storage/app/public. Use the resolver instead.
            $storageState = \App\Services\SystemCompatibility::storageLinkState();
            if ($storageState === 'ghost') {
                \App\Services\SystemCompatibility::clearStoragePath(); // link-safe removal
                try {
                    Artisan::call('storage:link');
                    $session->addLog('✓ Ghost storage folder fixed and relinked');
                } catch (\Throwable $e) {
                    $session->addLog('⚠ Storage relink warning: ' . $e->getMessage());
                }
            } elseif ($storageState === 'missing') {
                try {
                    Artisan::call('storage:link');
                    $session->addLog('✓ Storage link created');
                } catch (\Throwable $e) {
                    $session->addLog('⚠ Storage link warning: ' . $e->getMessage());
                }
            } else {
                $session->addLog('✓ Storage link intact');
            }

            // --- Step 9: Bring back online ---
            try {
                Artisan::call('up');
                $session->addLog('✓ Application is back ONLINE');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Could not disable maintenance mode: ' . $e->getMessage());
            }

            // Read new version from the freshly deployed config
            $newVersion = $session->newVersion;
            $newConfigPath = base_path('config/app.php');
            if (File::exists($newConfigPath)) {
                try {
                    $newConfig = include $newConfigPath;
                    if (isset($newConfig['version'])) {
                        $newVersion = $newConfig['version'];
                        $session->newVersion = $newVersion;
                    }
                } catch (\Throwable $e) {
                    // Keep the version from verification phase
                }
            }

            $session->addLog('');
            $session->addLog('🎉 UPDATE COMPLETED SUCCESSFULLY');
            $session->addLog('Previous: v' . $session->previousVersion . ' → New: v' . $newVersion);

            $session->transitionTo(UpdateSession::STATE_FINALIZING);
            $session->save();

            return response()->json([
                'success'          => true,
                'message'          => 'Application updated successfully!',
                'session'          => $session->toArray(),
                'previous_version' => $session->previousVersion,
                'new_version'      => $newVersion,
            ]);

        } catch (\Throwable $e) {
            // CRITICAL: Always bring app back online on failure
            try {
                Artisan::call('up');
            } catch (\Throwable $upError) {
                Log::critical('Failed to bring app online after update crash: ' . $upError->getMessage());
            }

            $session->markFailed($e->getMessage());
            Log::error('Update deploy failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Deployment failed: ' . $e->getMessage(),
                'session' => $session->toArray(),
            ], 500);
        }
    }

    // =========================================================================
    //  6. POST /finalize — Cleanup
    // =========================================================================

    /**
     * Clean up staging files after a successful deployment.
     * Optionally keeps the backup for manual rollback.
     */
    public function finalize(Request $request): JsonResponse
    {
        $sessionId = (string) $request->input('session_id', '');
        $keepBackup = $request->boolean('keep_backup', false);

        $session = $this->loadSessionOrFail($sessionId);
        if ($session instanceof JsonResponse) {
            return $session;
        }

        $session->addLog('');
        $session->addLog('─── Finalization ───');

        // Delete staging ZIP
        if (File::exists($session->stagingZipPath())) {
            File::delete($session->stagingZipPath());
            $session->addLog('✓ Staging ZIP deleted');
        }

        // Delete extracted directory
        if (File::isDirectory($session->extractPath())) {
            File::deleteDirectory($session->extractPath());
            $session->addLog('✓ Staging directory cleaned');
        }

        // Optionally keep backup
        if (!$keepBackup && File::isDirectory($session->backupPath())) {
            File::deleteDirectory($session->backupPath());
            $session->addLog('✓ Backup deleted (not kept)');
        } elseif ($keepBackup) {
            $session->addLog('ℹ Backup preserved at: ' . $session->backupPath());
        }

        $session->transitionTo(UpdateSession::STATE_COMPLETE);
        $session->addLog('✅ Update fully finalized');

        // Record the deploy in the persisted history (skipped for discarded,
        // never-deployed sessions that carry no new version).
        $this->recordHistory($session, 'success');

        return response()->json([
            'success' => true,
            'message' => 'Update finalized and cleaned up.',
            'session' => $session->toArray(),
        ]);
    }

    // =========================================================================
    //  7. POST /rollback — Emergency restore
    // =========================================================================

    /**
     * Restore files from the backup created during deployment, and optionally
     * the full pre-deploy database snapshot (restore_database=true).
     */
    public function rollback(Request $request): JsonResponse
    {
        set_time_limit(600);

        $sessionId = (string) $request->input('session_id', '');
        $restoreDatabase = $request->boolean('restore_database', false);

        $session = $this->loadSessionOrFail($sessionId);
        if ($session instanceof JsonResponse) {
            return $session;
        }

        $backupPath = $session->backupPath();
        if (!File::isDirectory($backupPath)) {
            return response()->json([
                'success' => false,
                'message' => 'No backup found for this session. Rollback is not possible.',
            ], 404);
        }

        $session->addLog('');
        $session->addLog('─── ROLLBACK ───');

        try {
            // Enable maintenance mode during rollback
            try {
                Artisan::call('down');
                $session->addLog('✓ Maintenance mode ON for rollback');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Could not enable maintenance mode: ' . $e->getMessage());
            }

            // Restore backed-up files
            $restoredCount = $this->restoreFromBackup($backupPath, base_path());
            $session->addLog('✓ Restored ' . $restoredCount . ' files from backup');

            // Optionally restore the pre-deploy database snapshot.
            // Files are restored first: if the DB restore then fails midway the
            // admin can retry rollback — the snapshot file survives until finalize.
            if ($restoreDatabase) {
                $snapshotFile = $session->dbSnapshotPath();
                if (File::exists($snapshotFile)) {
                    $session->addLog('⏳ Restoring database snapshot (this may take a few minutes)...');
                    $statements = app(DatabaseDumpService::class)->restore(
                        $snapshotFile,
                        fn (string $m) => $session->addLog('  ' . $m)
                    );
                    $session->addLog('✓ Database restored to pre-update state (' . $statements . ' statements)');
                } else {
                    $session->addLog('⚠ Database restore requested but no snapshot exists for this session — files-only rollback performed.');
                }
            } elseif ($session->dbSnapshot) {
                $session->addLog('ℹ Database snapshot NOT restored (files-only rollback). '
                    . 'If migrations changed your schema, roll back again with database restore enabled.');
            }

            // Clear caches
            try {
                Artisan::call('optimize:clear');
                $session->addLog('✓ Caches cleared');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Cache clear warning: ' . $e->getMessage());
            }

            // Bring back online
            try {
                Artisan::call('up');
                $session->addLog('✓ Application is back ONLINE');
            } catch (\Throwable $e) {
                $session->addLog('⚠ Could not disable maintenance mode: ' . $e->getMessage());
            }

            $restoredWhat = $restoreDatabase && $session->dbSnapshot ? 'files and database' : 'files';

            $session->transitionTo(UpdateSession::STATE_ROLLED_BACK);
            $session->addLog('✅ Rollback complete — ' . $restoredWhat . ' restored to v' . $session->previousVersion);
            $this->recordHistory($session, 'rolled_back');

            return response()->json([
                'success'  => true,
                'message'  => 'Rollback completed. Restored ' . $restoredWhat . ' to v' . $session->previousVersion,
                'session'  => $session->toArray(),
                'restored' => $restoredCount,
            ]);

        } catch (\Throwable $e) {
            try {
                Artisan::call('up');
            } catch (\Throwable $upError) {
                Log::critical('Failed to bring app online after rollback: ' . $upError->getMessage());
            }

            $session->addLog('❌ Rollback failed: ' . $e->getMessage());
            $session->save();

            return response()->json([
                'success' => false,
                'message' => 'Rollback failed: ' . $e->getMessage(),
                'session' => $session->toArray(),
            ], 500);
        }
    }

    // =========================================================================
    //  Private Helpers
    // =========================================================================

    /**
     * Load a session by ID or return an error JsonResponse.
     */
    private function loadSessionOrFail(?string $sessionId): UpdateSession|JsonResponse
    {
        if (empty($sessionId)) {
            return response()->json([
                'success' => false,
                'message' => 'No session_id provided.',
            ], 400);
        }

        $session = UpdateSession::load($sessionId);
        if ($session === null) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found or expired.',
            ], 404);
        }

        return $session;
    }

    /**
     * Run pre-flight checks before allowing an upload session.
     *
     * @return list<string> Error messages (empty = all clear)
     */
    private function preflightChecks(int $expectedFileSize): array
    {
        $errors = [];

        // Check ZIP extension
        if (!extension_loaded('zip')) {
            $errors[] = 'PHP ZipArchive extension is not installed.';
        }

        // Check disk space: 3x the file size (staging + extract + backup) plus
        // room for the pre-deploy database snapshot (gzip typically compresses
        // a SQL dump well below half the on-disk table size).
        $dbEstimate = 0;
        try {
            $dbEstimate = (int) round(app(DatabaseDumpService::class)->estimatedDatabaseBytes() / 2);
        } catch (\Throwable $e) {
            // Estimation failure must never block an update — dump itself will
            // error cleanly if the disk truly fills up.
        }

        $diskFree = disk_free_space(storage_path());
        $required = $expectedFileSize * 3 + $dbEstimate;
        if ($diskFree !== false && $diskFree < $required) {
            $errors[] = 'Insufficient disk space. Need ' . round($required / 1024 / 1024) . ' MB '
                . '(update staging + database snapshot), '
                . 'available: ' . round($diskFree / 1024 / 1024) . ' MB.';
        }

        // Check storage is writable
        if (!is_writable(storage_path())) {
            $errors[] = 'Storage directory is not writable.';
        }

        return $errors;
    }

    /**
     * Detect the actual source root inside an extracted ZIP.
     * Handles ZIPs that wrap everything in a single subdirectory.
     */
    private function detectSourceRoot(string $extractPath): string
    {
        $dirs = File::directories($extractPath);

        if (count($dirs) === 1 && File::isDirectory($dirs[0])) {
            $inner = $dirs[0];
            if (File::exists($inner . '/artisan') || File::exists($inner . '/app')) {
                return $inner;
            }
        }

        return $extractPath;
    }

    /**
     * Count files that will be deployed (excluding protected paths).
     */
    private function countDeployableFiles(string $sourceRoot): int
    {
        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceRoot, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $item) {
            $relativePath = str_replace('\\', '/', ltrim(str_replace($sourceRoot, '', $item->getPathname()), '/\\'));
            if (!$this->isProtectedPath($relativePath)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Back up files in the destination that will be overwritten by the source.
     *
     * @return array{files: int}
     */
    private function backupChangedFiles(string $source, string $destination, string $backupDir): array
    {
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $stats = ['files' => 0];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $item) {
            $relativePath = str_replace('\\', '/', ltrim(str_replace($source, '', $item->getPathname()), '/\\'));

            if ($this->isProtectedPath($relativePath)) {
                continue;
            }

            $destFile = $destination . '/' . $relativePath;

            // Only backup if the destination file already exists (it will be overwritten)
            if (File::exists($destFile)) {
                $backupFile = $backupDir . '/' . $relativePath;
                $backupParent = dirname($backupFile);
                if (!File::isDirectory($backupParent)) {
                    File::makeDirectory($backupParent, 0755, true, true);
                }
                copy($destFile, $backupFile);
                $stats['files']++;
            }
        }

        return $stats;
    }

    /**
     * Recursively copy files from source to destination, skipping protected paths.
     *
     * Uses PHP's native copy() — does NOT call chmod/chown (shared hosting safe).
     *
     * @return array{files: int, dirs: int, skipped: int}
     */
    private function safeDirectoryCopy(string $source, string $destination): array
    {
        $stats = ['files' => 0, 'dirs' => 0, 'skipped' => 0];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $relativePath = str_replace('\\', '/', ltrim(str_replace($source, '', $item->getPathname()), '/\\'));

            if ($this->isProtectedPath($relativePath)) {
                $stats['skipped']++;
                continue;
            }

            $targetPath = $destination . '/' . $relativePath;

            if ($item->isDir()) {
                if (!File::isDirectory($targetPath)) {
                    File::makeDirectory($targetPath, 0755, true, true);
                }
                $stats['dirs']++;
            } else {
                $parentDir = dirname($targetPath);
                if (!File::isDirectory($parentDir)) {
                    File::makeDirectory($parentDir, 0755, true, true);
                }
                copy($item->getPathname(), $targetPath);
                $stats['files']++;
            }
        }

        return $stats;
    }

    /**
     * Restore files from a backup directory to the destination.
     */
    private function restoreFromBackup(string $backupDir, string $destination): int
    {
        $restoredCount = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($backupDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $item) {
            $relativePath = str_replace('\\', '/', ltrim(str_replace($backupDir, '', $item->getPathname()), '/\\'));

            // `_db/` holds the database snapshot, not project files — never
            // copy it into the application root.
            if ($relativePath === '_db' || str_starts_with($relativePath, '_db/')) {
                continue;
            }

            $targetPath = $destination . '/' . $relativePath;

            $parentDir = dirname($targetPath);
            if (!File::isDirectory($parentDir)) {
                File::makeDirectory($parentDir, 0755, true, true);
            }

            copy($item->getPathname(), $targetPath);
            $restoredCount++;
        }

        return $restoredCount;
    }

    /**
     * Check if a relative path falls under a protected root.
     */
    private function isProtectedPath(string $relativePath): bool
    {
        foreach (self::PROTECTED_PATHS as $protected) {
            if ($relativePath === $protected || str_starts_with($relativePath, $protected . '/')) {
                return true;
            }
        }
        return false;
    }
}
