<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Models\Setting;
use App\Services\ServerMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\File as HttpFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * App Distribution center — upload APK/EXE binaries and set store links for
 * the mobile/desktop apps, so every panel can offer downloads.
 *
 * Binaries land on the media_private disk and are served only through the
 * authenticated download route (AppDownloadController). Uploads use the same
 * chunked protocol as the software updater (init → chunk×N → finalize with
 * SHA-256 verify) so 100+ MB files work on shared hosting.
 *
 * App registry: config/app_distribution.php. Store links & visibility:
 * Setting appdist_* keys (see that config's header).
 */
class AppDistributionController extends Controller
{
    // =========================================================================
    //  Page
    // =========================================================================

    public function index(ServerMetrics $metrics): View
    {
        $apps = config('app_distribution.apps', []);

        $releases = AppRelease::query()
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (AppRelease $r) => $r->app_key . '|' . $r->platform);

        return view('superadmin.app-distribution', [
            'apps'        => $apps,
            'releases'    => $releases,
            'settings'    => Setting::where('key', 'LIKE', 'appdist_%')->pluck('value', 'key'),
            'updaterInfo' => $metrics->updaterInfo(),
            'maxBytes'    => (int) config('app_distribution.max_file_bytes'),
        ]);
    }

    // =========================================================================
    //  Store links & visibility (per app)
    // =========================================================================

    public function saveSettings(Request $request, string $appKey): RedirectResponse
    {
        $app = $this->appOrAbort($appKey);

        $validated = $request->validate([
            'play_url'     => 'nullable|url|max:500',
            'appstore_url' => 'nullable|url|max:500',
            'audiences'    => 'nullable|array',
            'audiences.*'  => 'string|in:school_admin,staff,parent',
        ]);

        // Only audiences the registry allows for this app may be enabled.
        $audiences = array_values(array_intersect(
            $validated['audiences'] ?? [],
            $app['audiences']
        ));

        Setting::updateOrCreate(['key' => "appdist_{$appKey}_enabled"], ['value' => $request->has('enabled') ? '1' : '0']);
        Setting::updateOrCreate(['key' => "appdist_{$appKey}_play_url"], ['value' => trim((string) ($validated['play_url'] ?? ''))]);
        Setting::updateOrCreate(['key' => "appdist_{$appKey}_appstore_url"], ['value' => trim((string) ($validated['appstore_url'] ?? ''))]);
        Setting::updateOrCreate(['key' => "appdist_{$appKey}_audiences"], ['value' => implode(',', $audiences)]);

        return back()->with('success', $app['label'] . ' distribution settings saved.');
    }

    // =========================================================================
    //  Chunked binary upload — init → chunk×N → finalize
    // =========================================================================

    /**
     * Start an upload session. Returns a session id the client passes with
     * every chunk. Session state is a directory under storage/app/app-dist:
     * meta.json + the growing .part file + one marker per received chunk.
     */
    public function uploadInit(Request $request): JsonResponse
    {
        $request->validate([
            'app_key'       => 'required|string',
            'platform'      => 'required|string|in:android_apk,windows_exe',
            'filename'      => 'required|string|max:255',
            'file_size'     => 'required|integer|min:1',
            'total_chunks'  => 'required|integer|min:1|max:10000',
            'chunk_size'    => 'required|integer|min:1024',
            'file_checksum' => 'required|string|size:64',
            'version'       => 'nullable|string|max:40',
            'release_notes' => 'nullable|string|max:2000',
        ]);

        $appKey   = (string) $request->input('app_key');
        $platform = (string) $request->input('platform');
        $app      = $this->appOrAbort($appKey);

        if (!in_array($platform, $app['platforms'], true)) {
            return response()->json(['success' => false, 'message' => 'This app does not distribute that platform.'], 422);
        }

        $ext = strtolower(pathinfo((string) $request->input('filename'), PATHINFO_EXTENSION));
        $allowed = config('app_distribution.extensions.' . $platform, []);
        if (!in_array($ext, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid file type .' . $ext . ' — expected: .' . implode(' / .', $allowed),
            ], 422);
        }

        $maxBytes = (int) config('app_distribution.max_file_bytes');
        if ($request->integer('file_size') > $maxBytes) {
            return response()->json([
                'success' => false,
                'message' => 'File exceeds the ' . round($maxBytes / 1048576) . ' MB limit.',
            ], 422);
        }

        $free = @disk_free_space(storage_path());
        if ($free !== false && $free < $request->integer('file_size') * 2) {
            return response()->json(['success' => false, 'message' => 'Insufficient disk space on the server.'], 422);
        }

        $sessionId = 'appdist_' . Str::random(24);
        $dir = $this->sessionDir($sessionId);
        File::makeDirectory($dir . '/chunks', 0755, true, true);

        File::put($dir . '/meta.json', json_encode([
            'app_key'       => $appKey,
            'platform'      => $platform,
            'filename'      => basename((string) $request->input('filename')),
            'file_size'     => $request->integer('file_size'),
            'total_chunks'  => $request->integer('total_chunks'),
            'chunk_size'    => $request->integer('chunk_size'),
            'file_checksum' => strtolower((string) $request->input('file_checksum')),
            'version'       => (string) $request->input('version', ''),
            'release_notes' => (string) $request->input('release_notes', ''),
            'started_at'    => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));

        $this->purgeStaleSessions();

        return response()->json(['success' => true, 'session_id' => $sessionId]);
    }

    /**
     * Receive one chunk (multipart field "chunk") and write it at its byte
     * offset in the staging file. Idempotent per chunk index.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        set_time_limit(120);

        $sessionId  = (string) $request->input('session_id', '');
        $chunkIndex = (int) $request->input('chunk_index', -1);

        $meta = $this->loadMeta($sessionId);
        if ($meta === null || $chunkIndex < 0 || $chunkIndex >= $meta['total_chunks']) {
            return response()->json(['success' => false, 'message' => 'Invalid session or chunk index.'], 400);
        }

        $dir = $this->sessionDir($sessionId);
        $marker = $dir . '/chunks/' . $chunkIndex . '.ok';

        if (!File::exists($marker)) {
            if (!$request->hasFile('chunk')) {
                return response()->json(['success' => false, 'message' => 'No chunk data received.'], 400);
            }

            $data = file_get_contents($request->file('chunk')->getRealPath());
            if ($data === false || $data === '') {
                return response()->json(['success' => false, 'message' => 'Received empty chunk data.'], 400);
            }

            $handle = fopen($dir . '/file.part', 'cb'); // create+binary, no truncate
            if ($handle === false) {
                return response()->json(['success' => false, 'message' => 'Failed to open staging file.'], 500);
            }
            fseek($handle, $chunkIndex * $meta['chunk_size']);
            fwrite($handle, $data);
            fclose($handle);

            File::put($marker, '1');
        }

        $received = count(File::files($dir . '/chunks'));

        return response()->json([
            'success'        => true,
            'received_count' => $received,
            'total_chunks'   => $meta['total_chunks'],
        ]);
    }

    /**
     * All chunks sent: verify size + SHA-256, move the file to the private
     * media disk and create the (active) AppRelease row.
     */
    public function uploadFinalize(Request $request): JsonResponse
    {
        set_time_limit(300);

        $sessionId = (string) $request->input('session_id', '');
        $meta = $this->loadMeta($sessionId);
        if ($meta === null) {
            return response()->json(['success' => false, 'message' => 'Session not found or expired.'], 404);
        }

        $dir = $this->sessionDir($sessionId);
        $part = $dir . '/file.part';

        try {
            $received = File::isDirectory($dir . '/chunks') ? count(File::files($dir . '/chunks')) : 0;
            if ($received < $meta['total_chunks']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Upload incomplete: ' . $received . '/' . $meta['total_chunks'] . ' chunks received.',
                ], 400);
            }

            if (!File::exists($part) || filesize($part) !== $meta['file_size']) {
                throw new \RuntimeException('Staged file size mismatch — please re-upload.');
            }

            $hash = hash_file('sha256', $part);
            if ($hash === false || !hash_equals($meta['file_checksum'], $hash)) {
                throw new \RuntimeException('SHA-256 checksum mismatch — the file was corrupted in transit. Please re-upload.');
            }

            // Move to the private disk (streamed — cloud-safe).
            $targetDir  = 'app-releases/' . $meta['app_key'] . '/' . $meta['platform'];
            $targetName = now()->format('YmdHis') . '_' . $meta['filename'];
            $storedPath = Storage::disk('media_private')->putFileAs($targetDir, new HttpFile($part), $targetName);
            if ($storedPath === false) {
                throw new \RuntimeException('Failed to store the file on the private media disk.');
            }

            $release = AppRelease::create([
                'app_key'       => $meta['app_key'],
                'platform'      => $meta['platform'],
                'version'       => $meta['version'] ?: null,
                'file_name'     => $meta['filename'],
                'file_path'     => $storedPath,
                'file_size'     => $meta['file_size'],
                'sha256'        => $hash,
                'release_notes' => $meta['release_notes'] ?: null,
                'uploaded_by'   => optional(Auth::user())->name ?: optional(Auth::user())->email,
            ]);
            $release->activate();

            File::deleteDirectory($dir);

            return response()->json([
                'success' => true,
                'message' => 'Release uploaded and activated.',
                'release' => [
                    'id'      => $release->id,
                    'version' => $release->version,
                    'size'    => $release->humanSize(),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('App release finalize failed', ['session' => $sessionId, 'error' => $e->getMessage()]);
            File::deleteDirectory($dir);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    //  Release management
    // =========================================================================

    public function activateRelease(AppRelease $release): RedirectResponse
    {
        $release->activate();

        return back()->with('success', 'Release ' . ($release->version ?: '#' . $release->id) . ' is now the served download.');
    }

    public function destroyRelease(AppRelease $release): RedirectResponse
    {
        try {
            Storage::disk('media_private')->delete($release->file_path);
        } catch (\Throwable $e) {
            Log::warning('Could not delete app release file', ['path' => $release->file_path, 'error' => $e->getMessage()]);
        }

        $release->delete();

        return back()->with('success', 'Release deleted.');
    }

    // =========================================================================
    //  Helpers
    // =========================================================================

    /** @return array{label:string,icon:string,blurb:string,platforms:array,stores:array,audiences:array} */
    private function appOrAbort(string $appKey): array
    {
        $app = config('app_distribution.apps.' . $appKey);
        abort_unless(is_array($app), 404);

        return $app;
    }

    private function sessionDir(string $sessionId): string
    {
        // Session ids are server-generated; the prefix check keeps a crafted
        // id from escaping the staging root.
        abort_unless(preg_match('/^appdist_[A-Za-z0-9]{24}$/', $sessionId) === 1, 400);

        return storage_path('app/app-dist/' . $sessionId);
    }

    /** @return array|null */
    private function loadMeta(string $sessionId): ?array
    {
        if (preg_match('/^appdist_[A-Za-z0-9]{24}$/', $sessionId) !== 1) {
            return null;
        }
        $path = storage_path('app/app-dist/' . $sessionId . '/meta.json');
        if (!File::exists($path)) {
            return null;
        }
        $meta = json_decode(File::get($path), true);

        return is_array($meta) ? $meta : null;
    }

    /** Remove abandoned staging sessions older than 24h. */
    private function purgeStaleSessions(): void
    {
        try {
            $root = storage_path('app/app-dist');
            if (!File::isDirectory($root)) {
                return;
            }
            foreach (File::directories($root) as $dir) {
                if (File::lastModified($dir) < now()->subDay()->getTimestamp()) {
                    File::deleteDirectory($dir);
                }
            }
        } catch (\Throwable $e) {
            // Housekeeping must never fail an upload.
        }
    }
}
