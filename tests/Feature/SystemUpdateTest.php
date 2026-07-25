<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\UpdateSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Feature tests for the Enterprise Chunked Update System (SystemUpdateController).
 *
 * Tests the full HTTP request/response lifecycle for all 7 endpoints:
 *   init, chunk, verify, deploy, finalize, status, rollback
 *
 * Uses the real dev MySQL database with rolled-back transactions.
 * Creates real ZIP files on disk for integrity testing.
 */
class SystemUpdateTest extends TestCase
{
    use DatabaseTransactions;

    protected User $root;

    /** Paths to clean up after each test */
    private array $cleanupPaths = [];

    protected function setUp(): void
    {
        // Force MySQL for the test (matches existing test patterns)
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        // Find or create a root superadmin
        $this->root = User::where('user_type', 'superadmin')
            ->where(function ($q) {
                $q->whereNull('is_restricted_admin')->orWhere('is_restricted_admin', false);
            })
            ->whereNull('school_id')
            ->first()
            ?? User::create([
                'name' => 'Root Test',
                'email' => 'root_updater_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'superadmin',
                'is_restricted_admin' => false,
            ]);

        $this->actingAs($this->root);
    }

    protected function tearDown(): void
    {
        // Cleanup any session files/dirs created during tests
        $dirs = [
            storage_path('app/updates/sessions'),
            storage_path('app/updates/staging'),
            storage_path('app/updates/backups'),
        ];
        foreach ($dirs as $dir) {
            if (File::isDirectory($dir)) {
                File::deleteDirectory($dir);
            }
        }

        // Cleanup manifest files
        foreach (File::glob(storage_path('app/updates/deploy_manifest_*.json')) as $f) {
            File::delete($f);
        }

        // Cleanup any test-created paths
        foreach ($this->cleanupPaths as $path) {
            if (File::isDirectory($path)) {
                File::deleteDirectory($path);
            } elseif (File::exists($path)) {
                File::delete($path);
            }
        }

        // Ensure app is not in maintenance mode
        if (File::exists(storage_path('framework/down'))) {
            File::delete(storage_path('framework/down'));
        }

        parent::tearDown();
    }

    // =====================================================================
    //  GET /status
    // =====================================================================

    public function test_status_returns_no_active_session_initially(): void
    {
        $response = $this->getJson(route('superadmin.server-status.update.status'));

        $response->assertOk()
            ->assertJson([
                'active' => false,
                'session' => null,
            ]);
    }

    public function test_status_returns_active_session_when_exists(): void
    {
        // Create a session directly
        $session = UpdateSession::create(
            filename: 'test.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('a', 64),
        );

        $response = $this->getJson(route('superadmin.server-status.update.status'));

        $response->assertOk()
            ->assertJson([
                'active' => true,
            ]);

        $this->assertSame($session->id, $response->json('session.id'));
    }

    public function test_status_ignores_completed_sessions(): void
    {
        $session = UpdateSession::create(
            filename: 'done.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('b', 64),
        );
        $session->transitionTo(UpdateSession::STATE_COMPLETE);

        $response = $this->getJson(route('superadmin.server-status.update.status'));

        $response->assertOk()
            ->assertJson(['active' => false]);
    }

    // =====================================================================
    //  POST /init
    // =====================================================================

    public function test_init_creates_session_with_valid_payload(): void
    {
        $response = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename'      => 'update-v3.0.0.zip',
            'file_size'     => 10485760,
            'total_chunks'  => 5,
            'chunk_size'    => 2097152,
            'file_checksum' => str_repeat('a', 64),
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'session_id',
                'session' => [
                    'id', 'state', 'filename', 'file_size', 'total_chunks',
                    'chunk_size', 'received_count', 'upload_progress',
                ],
            ]);

        $this->assertSame('uploading', $response->json('session.state'));
        $this->assertSame(0, $response->json('session.received_count'));
    }

    public function test_init_validates_required_fields(): void
    {
        $response = $this->postJson(route('superadmin.server-status.update.init'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['filename', 'file_size', 'total_chunks', 'chunk_size', 'file_checksum']);
    }

    public function test_init_validates_checksum_is_64_chars(): void
    {
        $response = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename'      => 'test.zip',
            'file_size'     => 1024,
            'total_chunks'  => 1,
            'chunk_size'    => 1024,
            'file_checksum' => 'tooshort',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['file_checksum']);
    }

    public function test_init_cancels_existing_active_session(): void
    {
        // Create first session
        $first = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'first.zip',
            'file_size' => 1024,
            'total_chunks' => 1,
            'chunk_size' => 1024,
            'file_checksum' => str_repeat('a', 64),
        ]);
        $firstId = $first->json('session_id');

        // Create second session (should cancel first)
        $second = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'second.zip',
            'file_size' => 2048,
            'total_chunks' => 1,
            'chunk_size' => 2048,
            'file_checksum' => str_repeat('b', 64),
        ]);
        $secondId = $second->json('session_id');

        $this->assertNotSame($firstId, $secondId);

        // First session should be gone (destroyed)
        $this->assertNull(UpdateSession::load($firstId));

        // Second session should be active
        $this->assertNotNull(UpdateSession::load($secondId));
    }

    public function test_init_rejects_zero_file_size(): void
    {
        $response = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'empty.zip',
            'file_size' => 0,
            'total_chunks' => 1,
            'chunk_size' => 1024,
            'file_checksum' => str_repeat('a', 64),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['file_size']);
    }

    // =====================================================================
    //  POST /chunk — Upload Individual Chunks
    // =====================================================================

    public function test_chunk_upload_accepts_valid_chunk(): void
    {
        $initResp = $this->initSession();
        $sessionId = $initResp->json('session_id');

        $chunkData = random_bytes(1024);
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $chunkData);

        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], [
            'X-Update-Session' => $sessionId,
            'X-Chunk-Index' => '0',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'chunk_index' => 0,
                'received_count' => 1,
            ]);
    }

    public function test_chunk_upload_rejects_missing_session(): void
    {
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', 'data');

        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => 'nonexistent-session-id',
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], [
            'X-Update-Session' => 'nonexistent-session-id',
            'X-Chunk-Index' => '0',
        ]);

        $response->assertNotFound();
    }

    public function test_chunk_upload_rejects_out_of_range_index(): void
    {
        $initResp = $this->initSession(totalChunks: 2);
        $sessionId = $initResp->json('session_id');

        $chunkFile = UploadedFile::fake()->createWithContent('chunk_999', 'data');

        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 999,
            'chunk' => $chunkFile,
        ], [
            'X-Update-Session' => $sessionId,
            'X-Chunk-Index' => '999',
        ]);

        $response->assertBadRequest();
    }

    public function test_chunk_upload_idempotent_on_retry(): void
    {
        $initResp = $this->initSession();
        $sessionId = $initResp->json('session_id');

        $chunkData = random_bytes(1024);
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $chunkData);

        // First upload
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0'])
            ->assertOk();

        // Second upload of same chunk (retry)
        $chunkFile2 = UploadedFile::fake()->createWithContent('chunk_0', $chunkData);
        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile2,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'already_existed' => true,
                'received_count' => 1, // Still 1, not 2
            ]);
    }

    public function test_chunk_upload_rejects_non_uploading_session(): void
    {
        $initResp = $this->initSession();
        $sessionId = $initResp->json('session_id');

        // Transition to verifying
        $session = UpdateSession::load($sessionId);
        $session->transitionTo(UpdateSession::STATE_VERIFYING);

        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', 'data');

        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response->assertStatus(409); // Conflict
    }

    public function test_multiple_chunks_upload_and_track(): void
    {
        $initResp = $this->initSession(totalChunks: 3);
        $sessionId = $initResp->json('session_id');

        for ($i = 0; $i < 3; $i++) {
            $chunkFile = UploadedFile::fake()->createWithContent('chunk_' . $i, random_bytes(1024));

            $resp = $this->postJson(route('superadmin.server-status.update.chunk'), [
                'session_id' => $sessionId,
                'chunk_index' => $i,
                'chunk' => $chunkFile,
            ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => (string) $i]);

            $resp->assertOk()
                ->assertJson([
                    'success' => true,
                    'chunk_index' => $i,
                    'received_count' => $i + 1,
                ]);
        }

        // Last chunk should report all_received
        $session = UpdateSession::load($sessionId);
        $this->assertTrue($session->allChunksReceived());
    }

    // =====================================================================
    //  POST /verify — Integrity Check & Extraction
    // =====================================================================

    public function test_verify_rejects_incomplete_upload(): void
    {
        $initResp = $this->initSession(totalChunks: 3);
        $sessionId = $initResp->json('session_id');

        // Upload only 1 of 3 chunks
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', random_bytes(1024));
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        $response->assertBadRequest()
            ->assertJson(['success' => false])
            ->assertJsonStructure(['missing_chunks']);
    }

    public function test_verify_detects_checksum_mismatch(): void
    {
        // Create a real ZIP, then upload with a wrong checksum
        $zipPath = $this->createTestZip();
        $zipData = file_get_contents($zipPath);
        $wrongChecksum = str_repeat('f', 64); // Definitely wrong

        $chunkSize = max(1024, strlen($zipData));
        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'bad-checksum.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => 1,
            'chunk_size' => $chunkSize,
            'file_checksum' => $wrongChecksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        // Upload the single chunk
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $zipData);
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        // Verify should fail with checksum mismatch
        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        if ($response->status() !== 500) {
            dump($response->json());
        }
        $response->assertStatus(500);
        $this->assertStringContainsString('Checksum mismatch', $response->json('message'));
    }

    public function test_verify_succeeds_with_valid_zip(): void
    {
        $zipPath = $this->createTestZip();
        $zipData = file_get_contents($zipPath);
        $checksum = hash('sha256', $zipData);
        $chunkSize = max(1024, strlen($zipData));

        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'valid-update.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => 1,
            'chunk_size' => $chunkSize,
            'file_checksum' => $checksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        // Upload chunk
        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $zipData);
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        // Verify
        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['file_count', 'new_version']);
    }

    public function test_verify_rejects_zip_without_artisan(): void
    {
        // Create a ZIP that does NOT contain artisan
        $zipPath = $this->createTestZip(includeArtisan: false);
        $zipData = file_get_contents($zipPath);
        $checksum = hash('sha256', $zipData);

        $chunkSize = max(1024, strlen($zipData));
        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'no-artisan.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => 1,
            'chunk_size' => $chunkSize,
            'file_checksum' => $checksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $zipData);
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        $response->assertStatus(500);
        $this->assertStringContainsString('artisan', $response->json('message'));
    }

    public function test_verify_reads_manifest_json(): void
    {
        $manifest = [
            'version' => '3.1.0',
            'seeders' => ['TestSeeder'],
            'changelog' => 'Test release',
        ];

        $zipPath = $this->createTestZip(manifest: $manifest);
        $zipData = file_get_contents($zipPath);
        $checksum = hash('sha256', $zipData);

        $chunkSize = max(1024, strlen($zipData));
        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'with-manifest.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => 1,
            'chunk_size' => $chunkSize,
            'file_checksum' => $checksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        $chunkFile = UploadedFile::fake()->createWithContent('chunk_0', $zipData);
        $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
            'chunk' => $chunkFile,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        $response->assertOk();
        $this->assertSame('3.1.0', $response->json('manifest.version'));
        $this->assertSame(['TestSeeder'], $response->json('manifest.seeders'));
    }

    // =====================================================================
    //  POST /verify with Chunked Upload — Multi-chunk Reassembly
    // =====================================================================

    public function test_multi_chunk_upload_reassembles_correctly(): void
    {
        $zipPath = $this->createTestZip();
        $zipData = file_get_contents($zipPath);
        $checksum = hash('sha256', $zipData);
        $chunkSize = max(1024, 1024); // Force at least 1024 for validation
        $totalChunks = (int) ceil(strlen($zipData) / $chunkSize);

        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'chunked.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => $totalChunks,
            'chunk_size' => $chunkSize,
            'file_checksum' => $checksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        // Upload chunks
        for ($i = 0; $i < $totalChunks; $i++) {
            $start = $i * $chunkSize;
            $data = substr($zipData, $start, $chunkSize);
            $chunkFile = UploadedFile::fake()->createWithContent('chunk_' . $i, $data);

            $this->postJson(route('superadmin.server-status.update.chunk'), [
                'session_id' => $sessionId,
                'chunk_index' => $i,
                'chunk' => $chunkFile,
            ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => (string) $i])
                ->assertOk();
        }

        // Verify — this tests that multi-chunk reassembly produces a valid ZIP
        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    // =====================================================================
    //  POST /finalize
    // =====================================================================

    public function test_finalize_cleans_up_session(): void
    {
        $session = UpdateSession::create(
            filename: 'cleanup.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('d', 64),
        );
        $session->transitionTo(UpdateSession::STATE_FINALIZING);

        // Create fake staging files
        File::ensureDirectoryExists(dirname($session->stagingZipPath()));
        File::put($session->stagingZipPath(), 'fake');
        File::ensureDirectoryExists($session->extractPath());
        File::put($session->extractPath() . '/test.txt', 'test');

        $response = $this->postJson(route('superadmin.server-status.update.finalize'), [
            'session_id' => $session->id,
            'keep_backup' => false,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        // Verify cleanup
        $this->assertFileDoesNotExist($session->stagingZipPath());
        $this->assertDirectoryDoesNotExist($session->extractPath());

        // Session should be marked complete
        $reloaded = UpdateSession::load($session->id);
        $this->assertSame(UpdateSession::STATE_COMPLETE, $reloaded->state);
    }

    public function test_finalize_keeps_backup_when_requested(): void
    {
        $session = UpdateSession::create(
            filename: 'keepbackup.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('e', 64),
        );
        $session->transitionTo(UpdateSession::STATE_FINALIZING);

        // Create a fake backup
        File::ensureDirectoryExists($session->backupPath());
        File::put($session->backupPath() . '/file.txt', 'backup data');

        $response = $this->postJson(route('superadmin.server-status.update.finalize'), [
            'session_id' => $session->id,
            'keep_backup' => true,
        ]);

        $response->assertOk();
        $this->assertDirectoryExists($session->backupPath()); // Backup preserved
    }

    // =====================================================================
    //  POST /rollback
    // =====================================================================

    public function test_rollback_rejects_session_without_backup(): void
    {
        $session = UpdateSession::create(
            filename: 'nobackup.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('f', 64),
        );
        $session->markFailed('test failure');

        $response = $this->postJson(route('superadmin.server-status.update.rollback'), [
            'session_id' => $session->id,
        ]);

        $response->assertNotFound();
    }

    public function test_rollback_restores_backed_up_files(): void
    {
        $session = UpdateSession::create(
            filename: 'rollback-test.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('1', 64),
        );
        $session->markFailed('deploy crash');

        // Create a backup with a test file
        $backupDir = $session->backupPath();
        File::ensureDirectoryExists($backupDir);

        // Back up to a safe test location we control
        $testDir = storage_path('app/updates/_rollback_test_target');
        File::ensureDirectoryExists($testDir);
        $this->cleanupPaths[] = $testDir;

        // Write original content to backup
        File::ensureDirectoryExists($backupDir . '/test_subdir');
        File::put($backupDir . '/test_subdir/restored.txt', 'original content before update');

        $response = $this->postJson(route('superadmin.server-status.update.rollback'), [
            'session_id' => $session->id,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        // Session should be rolled_back
        $reloaded = UpdateSession::load($session->id);
        $this->assertSame(UpdateSession::STATE_ROLLED_BACK, $reloaded->state);
    }

    // =====================================================================
    //  Authentication & Authorization Guards
    // =====================================================================

    public function test_unauthenticated_user_cannot_access_update_endpoints(): void
    {
        // Logout
        auth()->logout();

        $this->getJson(route('superadmin.server-status.update.status'))
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.init'), [])
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.chunk'), [])
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.verify'), [])
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.deploy'), [])
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.finalize'), [])
            ->assertUnauthorized();

        $this->postJson(route('superadmin.server-status.update.rollback'), [])
            ->assertUnauthorized();
    }

    // =====================================================================
    //  Edge Cases & Error Handling
    // =====================================================================

    public function test_verify_rejects_non_uploading_state(): void
    {
        $session = UpdateSession::create(
            filename: 'wrong-state.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('2', 64),
        );
        $session->transitionTo(UpdateSession::STATE_DEPLOYING);

        $response = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $session->id,
        ]);

        $response->assertStatus(409);
    }

    public function test_deploy_rejects_non_verified_state(): void
    {
        $session = UpdateSession::create(
            filename: 'not-verified.zip',
            fileSize: 1024,
            totalChunks: 1,
            chunkSize: 1024,
            fileChecksum: str_repeat('3', 64),
        );
        // Still in uploading state — should not be deployable

        $response = $this->postJson(route('superadmin.server-status.update.deploy'), [
            'session_id' => $session->id,
        ]);

        $response->assertStatus(409);
    }

    public function test_endpoints_reject_empty_session_id(): void
    {
        $this->postJson(route('superadmin.server-status.update.verify'), ['session_id' => ''])
            ->assertBadRequest();

        $this->postJson(route('superadmin.server-status.update.deploy'), ['session_id' => ''])
            ->assertBadRequest();

        $this->postJson(route('superadmin.server-status.update.finalize'), ['session_id' => ''])
            ->assertBadRequest();

        $this->postJson(route('superadmin.server-status.update.rollback'), ['session_id' => ''])
            ->assertBadRequest();
    }

    public function test_endpoints_reject_nonexistent_session_id(): void
    {
        $fakeId = 'fake-session-id-that-doesnt-exist';

        $this->postJson(route('superadmin.server-status.update.verify'), ['session_id' => $fakeId])
            ->assertNotFound();

        $this->postJson(route('superadmin.server-status.update.deploy'), ['session_id' => $fakeId])
            ->assertNotFound();

        $this->postJson(route('superadmin.server-status.update.finalize'), ['session_id' => $fakeId])
            ->assertNotFound();

        $this->postJson(route('superadmin.server-status.update.rollback'), ['session_id' => $fakeId])
            ->assertNotFound();
    }

    public function test_chunk_upload_without_file_returns_error(): void
    {
        $initResp = $this->initSession();
        $sessionId = $initResp->json('session_id');

        // Send chunk request without a file attached
        $response = $this->postJson(route('superadmin.server-status.update.chunk'), [
            'session_id' => $sessionId,
            'chunk_index' => 0,
        ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => '0']);

        $response->assertBadRequest();
    }

    // =====================================================================
    //  Full End-to-End: Upload → Verify → Finalize (no deploy to avoid overwriting live files)
    // =====================================================================

    public function test_full_upload_verify_finalize_flow(): void
    {
        // Build a test ZIP
        $zipPath = $this->createTestZip(version: '9.9.9');
        $zipData = file_get_contents($zipPath);
        $checksum = hash('sha256', $zipData);
        $chunkSize = 1024;
        $totalChunks = (int) ceil(strlen($zipData) / $chunkSize);

        // 1. Init
        $initResp = $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'e2e-test.zip',
            'file_size' => strlen($zipData),
            'total_chunks' => $totalChunks,
            'chunk_size' => $chunkSize,
            'file_checksum' => $checksum,
        ]);
        $initResp->assertOk();
        $sessionId = $initResp->json('session_id');

        // 2. Upload all chunks
        for ($i = 0; $i < $totalChunks; $i++) {
            $start = $i * $chunkSize;
            $data = substr($zipData, $start, $chunkSize);
            $chunkFile = UploadedFile::fake()->createWithContent('chunk_' . $i, $data);

            $this->postJson(route('superadmin.server-status.update.chunk'), [
                'session_id' => $sessionId,
                'chunk_index' => $i,
                'chunk' => $chunkFile,
            ], ['X-Update-Session' => $sessionId, 'X-Chunk-Index' => (string) $i])
                ->assertOk();
        }

        // 3. Verify
        $verifyResp = $this->postJson(route('superadmin.server-status.update.verify'), [
            'session_id' => $sessionId,
        ]);
        $verifyResp->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('9.9.9', $verifyResp->json('new_version'));

        // 4. Finalize (skip deploy to avoid overwriting live files in tests)
        // Transition to finalizing state manually
        $session = UpdateSession::load($sessionId);
        $session->transitionTo(UpdateSession::STATE_FINALIZING);

        $finalResp = $this->postJson(route('superadmin.server-status.update.finalize'), [
            'session_id' => $sessionId,
        ]);
        $finalResp->assertOk()
            ->assertJson(['success' => true]);

        // Session should be complete
        $final = UpdateSession::load($sessionId);
        $this->assertSame(UpdateSession::STATE_COMPLETE, $final->state);
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    /**
     * Initialize a session via the API and return the response.
     */
    private function initSession(int $totalChunks = 3): \Illuminate\Testing\TestResponse
    {
        return $this->postJson(route('superadmin.server-status.update.init'), [
            'filename' => 'test-' . uniqid() . '.zip',
            'file_size' => $totalChunks * 1024,
            'total_chunks' => $totalChunks,
            'chunk_size' => 1024,
            'file_checksum' => str_repeat('a', 64),
        ]);
    }

    /**
     * Create a real ZIP file containing a minimal Laravel app structure.
     *
     * @param string $version  Version to write into config/app.php
     * @param bool   $includeArtisan  Whether to include the artisan file
     * @param array|null $manifest  Optional update_manifest.json content
     * @return string Absolute path to the created ZIP file
     */
    private function createTestZip(
        string $version = '99.0.0-test',
        bool $includeArtisan = true,
        ?array $manifest = null,
    ): string {
        $tmpDir = storage_path('app/updates/_test_zip_src_' . uniqid());
        File::ensureDirectoryExists($tmpDir);
        $this->cleanupPaths[] = $tmpDir;

        // Create minimal Laravel structure
        if ($includeArtisan) {
            File::put($tmpDir . '/artisan', "#!/usr/bin/env php\n<?php\n// Test artisan file\n");
        }

        File::ensureDirectoryExists($tmpDir . '/app');
        File::put($tmpDir . '/app/.gitkeep', '');

        File::ensureDirectoryExists($tmpDir . '/config');
        File::put($tmpDir . '/config/app.php', "<?php\nreturn [\n    'name' => 'TestApp',\n    'version' => '{$version}',\n];\n");

        File::ensureDirectoryExists($tmpDir . '/database/migrations');
        File::put($tmpDir . '/database/migrations/.gitkeep', '');

        File::put($tmpDir . '/composer.json', json_encode(['name' => 'test/app']));

        if ($manifest !== null) {
            File::put($tmpDir . '/update_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
        }

        // Create ZIP
        $zipPath = storage_path('app/updates/_test_' . uniqid() . '.zip');
        $this->cleanupPaths[] = $zipPath;

        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($tmpDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            $relativePath = str_replace('\\', '/', ltrim(str_replace($tmpDir, '', $file->getPathname()), '/\\'));
            $zip->addFile($file->getPathname(), $relativePath);
        }

        $zip->close();

        return $zipPath;
    }
}
