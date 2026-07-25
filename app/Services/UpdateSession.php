<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Manages update session lifecycle for the chunked upload system.
 *
 * State is persisted as flat JSON files in storage/app/updates/sessions/
 * so it works even when the database is unreachable.
 *
 * State machine:
 *   uploading → verifying → extracting → deploying → finalizing → complete
 *                                          ↓
 *                                        failed → rolled_back
 */
final class UpdateSession
{
    // ----- Allowed states -----
    public const STATE_UPLOADING  = 'uploading';
    public const STATE_VERIFYING  = 'verifying';
    public const STATE_EXTRACTING = 'extracting';
    public const STATE_DEPLOYING  = 'deploying';
    public const STATE_FINALIZING = 'finalizing';
    public const STATE_COMPLETE   = 'complete';
    public const STATE_FAILED     = 'failed';
    public const STATE_ROLLED_BACK = 'rolled_back';

    private const SESSIONS_DIR = 'app/updates/sessions';
    private const STAGING_DIR  = 'app/updates/staging';
    private const BACKUPS_DIR  = 'app/updates/backups';

    // ----- Session properties -----
    public string $id;
    public string $state;
    public string $filename;
    public int    $fileSize;
    public int    $totalChunks;
    public int    $chunkSize;
    public string $fileChecksum;      // SHA-256 of the complete file
    /** @var array<int, bool> Tracks which chunk indexes have been received */
    public array  $receivedChunks;
    public string $createdAt;
    public string $updatedAt;
    /** @var list<string> Log lines accumulated during the session */
    public array  $log;
    public string $previousVersion;
    public string $newVersion;
    /** @var array<string, mixed>|null Parsed update_manifest.json from the ZIP */
    public ?array $manifest;
    public string $errorMessage;
    /** Whether a full pre-deploy database snapshot was created for this session. */
    public bool $dbSnapshot = false;

    private function __construct()
    {
        // Use named constructors below
    }

    // =========================================================================
    //  Factory Methods
    // =========================================================================

    /**
     * Create a brand-new upload session.
     */
    public static function create(
        string $filename,
        int    $fileSize,
        int    $totalChunks,
        int    $chunkSize,
        string $fileChecksum,
    ): self {
        $session = new self();
        $session->id             = Str::uuid()->toString();
        $session->state          = self::STATE_UPLOADING;
        $session->filename       = $filename;
        $session->fileSize       = $fileSize;
        $session->totalChunks    = $totalChunks;
        $session->chunkSize      = $chunkSize;
        $session->fileChecksum   = $fileChecksum;
        $session->receivedChunks = [];
        $session->createdAt      = now()->toIso8601String();
        $session->updatedAt      = now()->toIso8601String();
        $session->log            = [];
        $session->previousVersion = config('app.version', 'unknown');
        $session->newVersion     = 'unknown';
        $session->manifest       = null;
        $session->errorMessage   = '';

        $session->ensureDirectories();
        $session->save();

        return $session;
    }

    /**
     * Load an existing session from disk.
     *
     * @return self|null Null if the session file does not exist.
     */
    public static function load(string $sessionId): ?self
    {
        $path = self::sessionFilePath($sessionId);
        if (!File::exists($path)) {
            return null;
        }

        $data = json_decode(File::get($path), true);
        if (!is_array($data) || empty($data['id'])) {
            return null;
        }

        $session = new self();
        $session->id             = $data['id'];
        $session->state          = $data['state'] ?? self::STATE_FAILED;
        $session->filename       = $data['filename'] ?? '';
        $session->fileSize       = (int) ($data['file_size'] ?? 0);
        $session->totalChunks    = (int) ($data['total_chunks'] ?? 0);
        $session->chunkSize      = (int) ($data['chunk_size'] ?? 0);
        $session->fileChecksum   = $data['file_checksum'] ?? '';
        $session->receivedChunks = $data['received_chunks'] ?? [];
        $session->createdAt      = $data['created_at'] ?? now()->toIso8601String();
        $session->updatedAt      = $data['updated_at'] ?? now()->toIso8601String();
        $session->log            = $data['log'] ?? [];
        $session->previousVersion = $data['previous_version'] ?? 'unknown';
        $session->newVersion     = $data['new_version'] ?? 'unknown';
        $session->manifest       = $data['manifest'] ?? null;
        $session->errorMessage   = $data['error_message'] ?? '';
        $session->dbSnapshot     = (bool) ($data['db_snapshot'] ?? false);

        return $session;
    }

    /**
     * Find the most recent active (non-terminal) session, if any.
     */
    public static function findActive(): ?self
    {
        $dir = storage_path(self::SESSIONS_DIR);
        if (!File::isDirectory($dir)) {
            return null;
        }

        $terminalStates = [self::STATE_COMPLETE, self::STATE_FAILED, self::STATE_ROLLED_BACK];
        $latest = null;

        foreach (File::files($dir) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }

            $data = json_decode(File::get($file->getPathname()), true);
            if (!is_array($data) || empty($data['id'])) {
                continue;
            }

            if (in_array($data['state'] ?? '', $terminalStates, true)) {
                continue;
            }

            // Skip sessions older than 24 hours (stale)
            $createdAt = strtotime($data['created_at'] ?? '');
            if ($createdAt && (time() - $createdAt) > 86400) {
                continue;
            }

            if ($latest === null || ($data['updated_at'] ?? '') > ($latest['updated_at'] ?? '')) {
                $latest = $data;
            }
        }

        if ($latest === null) {
            return null;
        }

        return self::load($latest['id']);
    }

    // =========================================================================
    //  State Transitions
    // =========================================================================

    public function transitionTo(string $newState): void
    {
        $this->state = $newState;
        $this->updatedAt = now()->toIso8601String();
        $this->save();
    }

    public function markFailed(string $error): void
    {
        $this->state = self::STATE_FAILED;
        $this->errorMessage = $error;
        $this->addLog('❌ FAILED: ' . $error);
        $this->updatedAt = now()->toIso8601String();
        $this->save();
    }

    public function isTerminal(): bool
    {
        return in_array($this->state, [
            self::STATE_COMPLETE,
            self::STATE_FAILED,
            self::STATE_ROLLED_BACK,
        ], true);
    }

    // =========================================================================
    //  Chunk Tracking
    // =========================================================================

    /**
     * Record that a chunk was successfully received.
     */
    public function recordChunk(int $index): void
    {
        $this->receivedChunks[$index] = true;
        $this->updatedAt = now()->toIso8601String();
        $this->save();
    }

    /**
     * Check if a specific chunk has been received.
     */
    public function hasChunk(int $index): bool
    {
        return isset($this->receivedChunks[$index]) && $this->receivedChunks[$index] === true;
    }

    /**
     * Total chunks received so far.
     */
    public function receivedCount(): int
    {
        return count(array_filter($this->receivedChunks));
    }

    /**
     * Whether all chunks have been received.
     */
    public function allChunksReceived(): bool
    {
        return $this->receivedCount() >= $this->totalChunks;
    }

    /**
     * Return chunk indexes that are still missing.
     *
     * @return list<int>
     */
    public function missingChunks(): array
    {
        $missing = [];
        for ($i = 0; $i < $this->totalChunks; $i++) {
            if (!$this->hasChunk($i)) {
                $missing[] = $i;
            }
        }
        return $missing;
    }

    /**
     * Upload progress as a percentage (0–100).
     */
    public function uploadProgress(): float
    {
        if ($this->totalChunks <= 0) {
            return 0.0;
        }
        return round(($this->receivedCount() / $this->totalChunks) * 100, 1);
    }

    // =========================================================================
    //  Logging
    // =========================================================================

    public function addLog(string $message): void
    {
        $this->log[] = $message;
        $this->updatedAt = now()->toIso8601String();
        $this->save();
    }

    // =========================================================================
    //  Paths
    // =========================================================================

    /** Path to the staging ZIP file being assembled from chunks. */
    public function stagingZipPath(): string
    {
        return storage_path(self::STAGING_DIR . '/' . $this->id . '.zip');
    }

    /** Path to the extracted staging directory. */
    public function extractPath(): string
    {
        return storage_path(self::STAGING_DIR . '/' . $this->id . '_extracted');
    }

    /** Path to the backup directory for this session. */
    public function backupPath(): string
    {
        return storage_path(self::BACKUPS_DIR . '/' . $this->id);
    }

    /**
     * Path to the full pre-deploy database snapshot. Lives in a `_db/`
     * subfolder of the backup dir so file rollback (which copies the backup
     * tree onto the project root) can recognise and skip it.
     */
    public function dbSnapshotPath(): string
    {
        return $this->backupPath() . '/_db/database-snapshot.sql.gz';
    }

    // =========================================================================
    //  Persistence
    // =========================================================================

    public function save(): void
    {
        $this->ensureDirectories();

        $data = [
            'id'               => $this->id,
            'state'            => $this->state,
            'filename'         => $this->filename,
            'file_size'        => $this->fileSize,
            'total_chunks'     => $this->totalChunks,
            'chunk_size'       => $this->chunkSize,
            'file_checksum'    => $this->fileChecksum,
            'received_chunks'  => $this->receivedChunks,
            'created_at'       => $this->createdAt,
            'updated_at'       => $this->updatedAt,
            'log'              => $this->log,
            'previous_version' => $this->previousVersion,
            'new_version'      => $this->newVersion,
            'manifest'         => $this->manifest,
            'error_message'    => $this->errorMessage,
            'db_snapshot'      => $this->dbSnapshot,
        ];

        File::put(
            self::sessionFilePath($this->id),
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Delete this session's JSON file and all associated staging/backup files.
     */
    public function destroy(): void
    {
        // Session JSON
        $jsonPath = self::sessionFilePath($this->id);
        if (File::exists($jsonPath)) {
            File::delete($jsonPath);
        }

        // Staging ZIP
        if (File::exists($this->stagingZipPath())) {
            File::delete($this->stagingZipPath());
        }

        // Extracted directory
        if (File::isDirectory($this->extractPath())) {
            File::deleteDirectory($this->extractPath());
        }

        // Backup directory
        if (File::isDirectory($this->backupPath())) {
            File::deleteDirectory($this->backupPath());
        }
    }

    /**
     * Purge all sessions older than $hours that are in a terminal state.
     */
    public static function purgeStale(int $hours = 24): int
    {
        $dir = storage_path(self::SESSIONS_DIR);
        if (!File::isDirectory($dir)) {
            return 0;
        }

        $purged = 0;
        $cutoff = time() - ($hours * 3600);

        foreach (File::files($dir) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }

            $data = json_decode(File::get($file->getPathname()), true);
            if (!is_array($data)) {
                continue;
            }

            $createdAt = strtotime($data['created_at'] ?? '');
            if ($createdAt && $createdAt < $cutoff) {
                $session = self::load($data['id'] ?? '');
                if ($session) {
                    $session->destroy();
                    $purged++;
                }
            }
        }

        return $purged;
    }

    // =========================================================================
    //  Serialization (for JSON API responses)
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'              => $this->id,
            'state'           => $this->state,
            'filename'        => $this->filename,
            'file_size'       => $this->fileSize,
            'file_size_mb'    => round($this->fileSize / 1024 / 1024, 1),
            'total_chunks'    => $this->totalChunks,
            'chunk_size'      => $this->chunkSize,
            'received_count'  => $this->receivedCount(),
            'missing_chunks'  => $this->missingChunks(),
            'upload_progress' => $this->uploadProgress(),
            'created_at'      => $this->createdAt,
            'updated_at'      => $this->updatedAt,
            'log'             => $this->log,
            'previous_version' => $this->previousVersion,
            'new_version'     => $this->newVersion,
            'manifest'        => $this->manifest,
            'error_message'   => $this->errorMessage,
            'db_snapshot'     => $this->dbSnapshot,
        ];
    }

    // =========================================================================
    //  Private Helpers
    // =========================================================================

    private static function sessionFilePath(string $sessionId): string
    {
        return storage_path(self::SESSIONS_DIR . '/' . $sessionId . '.json');
    }

    private function ensureDirectories(): void
    {
        $dirs = [
            storage_path(self::SESSIONS_DIR),
            storage_path(self::STAGING_DIR),
            storage_path(self::BACKUPS_DIR),
        ];

        foreach ($dirs as $dir) {
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true, true);
            }
        }
    }
}
