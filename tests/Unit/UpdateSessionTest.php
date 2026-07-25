<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\UpdateSession;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Unit tests for the UpdateSession service.
 *
 * These test the session state machine, chunk tracking, persistence,
 * serialization, and cleanup — all without a database connection.
 * The session stores state as flat JSON files.
 */
class UpdateSessionTest extends TestCase
{
    /** Directory used by sessions during this test run */
    private string $sessionsDir;
    private string $stagingDir;
    private string $backupsDir;

    protected function setUp(): void
    {
        parent::setUp();

        // The UpdateSession uses storage_path('app/updates/sessions/')
        // Under testing, storage_path() points to the test storage.
        $this->sessionsDir = storage_path('app/updates/sessions');
        $this->stagingDir  = storage_path('app/updates/staging');
        $this->backupsDir  = storage_path('app/updates/backups');
    }

    protected function tearDown(): void
    {
        // Cleanup all test session files
        if (File::isDirectory($this->sessionsDir)) {
            File::deleteDirectory($this->sessionsDir);
        }
        if (File::isDirectory($this->stagingDir)) {
            File::deleteDirectory($this->stagingDir);
        }
        if (File::isDirectory($this->backupsDir)) {
            File::deleteDirectory($this->backupsDir);
        }

        parent::tearDown();
    }

    // =====================================================================
    //  Creation & Persistence
    // =====================================================================

    public function test_create_generates_valid_session(): void
    {
        $session = UpdateSession::create(
            filename:     'update-v3.0.0.zip',
            fileSize:     10485760,
            totalChunks:  5,
            chunkSize:    2097152,
            fileChecksum: str_repeat('a', 64),
        );

        $this->assertNotEmpty($session->id);
        $this->assertSame(UpdateSession::STATE_UPLOADING, $session->state);
        $this->assertSame('update-v3.0.0.zip', $session->filename);
        $this->assertSame(10485760, $session->fileSize);
        $this->assertSame(5, $session->totalChunks);
        $this->assertSame(2097152, $session->chunkSize);
        $this->assertSame(str_repeat('a', 64), $session->fileChecksum);
        $this->assertEmpty($session->receivedChunks);
        $this->assertNotEmpty($session->createdAt);
        $this->assertIsArray($session->log);
        $this->assertSame('', $session->errorMessage);
    }

    public function test_create_persists_to_disk(): void
    {
        $session = UpdateSession::create(
            filename:     'test.zip',
            fileSize:     1024,
            totalChunks:  1,
            chunkSize:    1024,
            fileChecksum: str_repeat('b', 64),
        );

        $filePath = $this->sessionsDir . '/' . $session->id . '.json';
        $this->assertFileExists($filePath);

        $data = json_decode(File::get($filePath), true);
        $this->assertSame($session->id, $data['id']);
        $this->assertSame('test.zip', $data['filename']);
    }

    public function test_load_returns_existing_session(): void
    {
        $original = UpdateSession::create(
            filename:     'load-test.zip',
            fileSize:     2048,
            totalChunks:  2,
            chunkSize:    1024,
            fileChecksum: str_repeat('c', 64),
        );

        $loaded = UpdateSession::load($original->id);
        $this->assertNotNull($loaded);
        $this->assertSame($original->id, $loaded->id);
        $this->assertSame('load-test.zip', $loaded->filename);
        $this->assertSame(2048, $loaded->fileSize);
        $this->assertSame(2, $loaded->totalChunks);
    }

    public function test_load_returns_null_for_nonexistent(): void
    {
        $this->assertNull(UpdateSession::load('nonexistent-id-12345'));
    }

    public function test_load_returns_null_for_corrupt_json(): void
    {
        // Create a corrupt file
        if (!File::isDirectory($this->sessionsDir)) {
            File::makeDirectory($this->sessionsDir, 0755, true, true);
        }
        File::put($this->sessionsDir . '/corrupt.json', 'not valid json {{');

        $this->assertNull(UpdateSession::load('corrupt'));
    }

    // =====================================================================
    //  Chunk Tracking
    // =====================================================================

    public function test_record_chunk_tracks_received_chunks(): void
    {
        $session = $this->createTestSession(totalChunks: 5);

        $this->assertFalse($session->hasChunk(0));
        $this->assertSame(0, $session->receivedCount());

        $session->recordChunk(0);
        $this->assertTrue($session->hasChunk(0));
        $this->assertFalse($session->hasChunk(1));
        $this->assertSame(1, $session->receivedCount());
    }

    public function test_all_chunks_received_detects_completion(): void
    {
        $session = $this->createTestSession(totalChunks: 3);

        $this->assertFalse($session->allChunksReceived());

        $session->recordChunk(0);
        $session->recordChunk(1);
        $this->assertFalse($session->allChunksReceived());

        $session->recordChunk(2);
        $this->assertTrue($session->allChunksReceived());
    }

    public function test_missing_chunks_returns_correct_indexes(): void
    {
        $session = $this->createTestSession(totalChunks: 5);

        $session->recordChunk(0);
        $session->recordChunk(2);
        $session->recordChunk(4);

        $missing = $session->missingChunks();
        $this->assertSame([1, 3], $missing);
    }

    public function test_missing_chunks_empty_when_all_received(): void
    {
        $session = $this->createTestSession(totalChunks: 2);
        $session->recordChunk(0);
        $session->recordChunk(1);

        $this->assertEmpty($session->missingChunks());
    }

    public function test_upload_progress_percentage(): void
    {
        $session = $this->createTestSession(totalChunks: 4);

        $this->assertSame(0.0, $session->uploadProgress());

        $session->recordChunk(0);
        $this->assertSame(25.0, $session->uploadProgress());

        $session->recordChunk(1);
        $this->assertSame(50.0, $session->uploadProgress());

        $session->recordChunk(2);
        $session->recordChunk(3);
        $this->assertSame(100.0, $session->uploadProgress());
    }

    public function test_upload_progress_zero_for_zero_chunks(): void
    {
        $session = $this->createTestSession(totalChunks: 0);
        $this->assertSame(0.0, $session->uploadProgress());
    }

    public function test_record_chunk_persists_to_disk(): void
    {
        $session = $this->createTestSession(totalChunks: 3);
        $session->recordChunk(1);

        // Load from disk and verify
        $reloaded = UpdateSession::load($session->id);
        $this->assertNotNull($reloaded);
        $this->assertTrue($reloaded->hasChunk(1));
        $this->assertFalse($reloaded->hasChunk(0));
    }

    public function test_idempotent_chunk_recording(): void
    {
        $session = $this->createTestSession(totalChunks: 3);

        $session->recordChunk(0);
        $session->recordChunk(0); // Record same chunk again
        $session->recordChunk(0); // Third time

        $this->assertSame(1, $session->receivedCount()); // Still only 1
        $this->assertTrue($session->hasChunk(0));
    }

    // =====================================================================
    //  State Machine
    // =====================================================================

    public function test_initial_state_is_uploading(): void
    {
        $session = $this->createTestSession();
        $this->assertSame(UpdateSession::STATE_UPLOADING, $session->state);
    }

    public function test_transition_to_changes_state(): void
    {
        $session = $this->createTestSession();

        $session->transitionTo(UpdateSession::STATE_VERIFYING);
        $this->assertSame(UpdateSession::STATE_VERIFYING, $session->state);

        // Verify persisted
        $reloaded = UpdateSession::load($session->id);
        $this->assertSame(UpdateSession::STATE_VERIFYING, $reloaded->state);
    }

    public function test_mark_failed_sets_state_and_error(): void
    {
        $session = $this->createTestSession();

        $session->markFailed('Disk full');
        $this->assertSame(UpdateSession::STATE_FAILED, $session->state);
        $this->assertSame('Disk full', $session->errorMessage);

        // Check log contains the error
        $lastLog = end($session->log);
        $this->assertStringContainsString('Disk full', $lastLog);
    }

    public function test_is_terminal_for_terminal_states(): void
    {
        $session = $this->createTestSession();
        $this->assertFalse($session->isTerminal());

        $session->transitionTo(UpdateSession::STATE_VERIFYING);
        $this->assertFalse($session->isTerminal());

        $session->transitionTo(UpdateSession::STATE_DEPLOYING);
        $this->assertFalse($session->isTerminal());

        $session->transitionTo(UpdateSession::STATE_COMPLETE);
        $this->assertTrue($session->isTerminal());
    }

    public function test_is_terminal_for_failed(): void
    {
        $session = $this->createTestSession();
        $session->markFailed('test error');
        $this->assertTrue($session->isTerminal());
    }

    public function test_is_terminal_for_rolled_back(): void
    {
        $session = $this->createTestSession();
        $session->transitionTo(UpdateSession::STATE_ROLLED_BACK);
        $this->assertTrue($session->isTerminal());
    }

    // =====================================================================
    //  Active Session Discovery
    // =====================================================================

    public function test_find_active_returns_null_when_no_sessions(): void
    {
        $this->assertNull(UpdateSession::findActive());
    }

    public function test_find_active_returns_uploading_session(): void
    {
        $session = $this->createTestSession();

        $found = UpdateSession::findActive();
        $this->assertNotNull($found);
        $this->assertSame($session->id, $found->id);
    }

    public function test_find_active_ignores_complete_sessions(): void
    {
        $session = $this->createTestSession();
        $session->transitionTo(UpdateSession::STATE_COMPLETE);

        $this->assertNull(UpdateSession::findActive());
    }

    public function test_find_active_ignores_failed_sessions(): void
    {
        $session = $this->createTestSession();
        $session->markFailed('test');

        $this->assertNull(UpdateSession::findActive());
    }

    public function test_find_active_returns_most_recent(): void
    {
        $old = $this->createTestSession();
        sleep(1); // Ensure different timestamps
        $new = $this->createTestSession();

        $found = UpdateSession::findActive();
        $this->assertNotNull($found);
        $this->assertSame($new->id, $found->id);
    }

    // =====================================================================
    //  Logging
    // =====================================================================

    public function test_add_log_appends_messages(): void
    {
        $session = $this->createTestSession();
        $this->assertEmpty($session->log);

        $session->addLog('First message');
        $session->addLog('Second message');

        $this->assertCount(2, $session->log);
        $this->assertSame('First message', $session->log[0]);
        $this->assertSame('Second message', $session->log[1]);
    }

    public function test_log_persists_across_reload(): void
    {
        $session = $this->createTestSession();
        $session->addLog('Persisted message');

        $reloaded = UpdateSession::load($session->id);
        $this->assertNotEmpty($reloaded->log);
        $this->assertSame('Persisted message', $reloaded->log[0]);
    }

    // =====================================================================
    //  Paths
    // =====================================================================

    public function test_staging_zip_path_contains_session_id(): void
    {
        $session = $this->createTestSession();
        $this->assertStringContainsString($session->id, $session->stagingZipPath());
        $this->assertStringEndsWith('.zip', $session->stagingZipPath());
    }

    public function test_extract_path_contains_session_id(): void
    {
        $session = $this->createTestSession();
        $this->assertStringContainsString($session->id, $session->extractPath());
        $this->assertStringContainsString('_extracted', $session->extractPath());
    }

    public function test_backup_path_contains_session_id(): void
    {
        $session = $this->createTestSession();
        $this->assertStringContainsString($session->id, $session->backupPath());
    }

    // =====================================================================
    //  Destroy & Cleanup
    // =====================================================================

    public function test_destroy_removes_session_file(): void
    {
        $session = $this->createTestSession();
        $id = $session->id;

        $filePath = $this->sessionsDir . '/' . $id . '.json';
        $this->assertFileExists($filePath);

        $session->destroy();
        $this->assertFileDoesNotExist($filePath);
    }

    public function test_destroy_removes_staging_files(): void
    {
        $session = $this->createTestSession();

        // Create fake staging files
        $zipPath = $session->stagingZipPath();
        File::ensureDirectoryExists(dirname($zipPath));
        File::put($zipPath, 'fake zip data');

        $extractPath = $session->extractPath();
        File::ensureDirectoryExists($extractPath);
        File::put($extractPath . '/test.txt', 'test');

        $this->assertFileExists($zipPath);
        $this->assertDirectoryExists($extractPath);

        $session->destroy();

        $this->assertFileDoesNotExist($zipPath);
        $this->assertDirectoryDoesNotExist($extractPath);
    }

    public function test_destroy_removes_backup_files(): void
    {
        $session = $this->createTestSession();

        // Create fake backup
        $backupPath = $session->backupPath();
        File::ensureDirectoryExists($backupPath);
        File::put($backupPath . '/file.txt', 'backup');

        $this->assertDirectoryExists($backupPath);

        $session->destroy();

        $this->assertDirectoryDoesNotExist($backupPath);
    }

    // =====================================================================
    //  Serialization
    // =====================================================================

    public function test_to_array_returns_complete_data(): void
    {
        $session = $this->createTestSession(totalChunks: 3);
        $session->recordChunk(0);
        $session->addLog('test log');

        $arr = $session->toArray();

        $this->assertArrayHasKey('id', $arr);
        $this->assertArrayHasKey('state', $arr);
        $this->assertArrayHasKey('filename', $arr);
        $this->assertArrayHasKey('file_size', $arr);
        $this->assertArrayHasKey('file_size_mb', $arr);
        $this->assertArrayHasKey('total_chunks', $arr);
        $this->assertArrayHasKey('chunk_size', $arr);
        $this->assertArrayHasKey('received_count', $arr);
        $this->assertArrayHasKey('missing_chunks', $arr);
        $this->assertArrayHasKey('upload_progress', $arr);
        $this->assertArrayHasKey('log', $arr);
        $this->assertArrayHasKey('previous_version', $arr);
        $this->assertArrayHasKey('new_version', $arr);
        $this->assertArrayHasKey('manifest', $arr);
        $this->assertArrayHasKey('error_message', $arr);

        $this->assertSame(1, $arr['received_count']);
        $this->assertSame([1, 2], $arr['missing_chunks']);
        $this->assertEqualsWithDelta(33.3, $arr['upload_progress'], 0.1);
    }

    public function test_to_array_file_size_mb_conversion(): void
    {
        $session = UpdateSession::create(
            filename:     'big.zip',
            fileSize:     104857600, // 100 MB
            totalChunks:  50,
            chunkSize:    2097152,
            fileChecksum: str_repeat('f', 64),
        );

        $arr = $session->toArray();
        $this->assertSame(100.0, $arr['file_size_mb']);
    }

    // =====================================================================
    //  Stale Session Purge
    // =====================================================================

    public function test_purge_stale_removes_old_sessions(): void
    {
        $session = $this->createTestSession();

        // Manually backdate the session
        $filePath = $this->sessionsDir . '/' . $session->id . '.json';
        $data = json_decode(File::get($filePath), true);
        $data['created_at'] = now()->subHours(48)->toIso8601String();
        File::put($filePath, json_encode($data));

        $purged = UpdateSession::purgeStale(24);
        $this->assertSame(1, $purged);
        $this->assertNull(UpdateSession::load($session->id));
    }

    public function test_purge_stale_keeps_recent_sessions(): void
    {
        $session = $this->createTestSession();

        $purged = UpdateSession::purgeStale(24);
        $this->assertSame(0, $purged);
        $this->assertNotNull(UpdateSession::load($session->id));
    }

    // =====================================================================
    //  Edge Cases
    // =====================================================================

    public function test_multiple_sessions_coexist(): void
    {
        $s1 = $this->createTestSession();
        $s2 = $this->createTestSession();

        $this->assertNotSame($s1->id, $s2->id);

        $loaded1 = UpdateSession::load($s1->id);
        $loaded2 = UpdateSession::load($s2->id);

        $this->assertNotNull($loaded1);
        $this->assertNotNull($loaded2);
        $this->assertSame($s1->id, $loaded1->id);
        $this->assertSame($s2->id, $loaded2->id);
    }

    public function test_manifest_roundtrip(): void
    {
        $session = $this->createTestSession();
        $session->manifest = [
            'version' => '3.0.0',
            'seeders' => ['PermissionSeeder', 'MenuSeeder'],
            'changelog' => 'Added accounting module',
        ];
        $session->save();

        $reloaded = UpdateSession::load($session->id);
        $this->assertSame('3.0.0', $reloaded->manifest['version']);
        $this->assertSame(['PermissionSeeder', 'MenuSeeder'], $reloaded->manifest['seeders']);
    }

    public function test_empty_string_checksum_rejected_gracefully(): void
    {
        // The controller validates checksum is 64 chars, but the session itself
        // should still work with any value (validation is at the controller layer).
        $session = UpdateSession::create(
            filename:     'test.zip',
            fileSize:     100,
            totalChunks:  1,
            chunkSize:    100,
            fileChecksum: '',
        );

        $this->assertSame('', $session->fileChecksum);
        $loaded = UpdateSession::load($session->id);
        $this->assertSame('', $loaded->fileChecksum);
    }

    // =====================================================================
    //  Helper
    // =====================================================================

    private function createTestSession(int $totalChunks = 5): UpdateSession
    {
        return UpdateSession::create(
            filename:     'test-' . uniqid() . '.zip',
            fileSize:     $totalChunks * 2097152,
            totalChunks:  $totalChunks,
            chunkSize:    2097152,
            fileChecksum: hash('sha256', 'test-' . uniqid()),
        );
    }
}
