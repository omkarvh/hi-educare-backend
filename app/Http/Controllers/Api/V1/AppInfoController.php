<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Models\Setting;
use App\Support\AppDistribution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Public version-check endpoint for the mobile apps (App Distribution
 * Phase 4). The apps call this on startup with their own version and show an
 * "update available" prompt when the platform hosts something newer.
 *
 * Public like /branding — it leaks nothing beyond what the "Get the Apps"
 * drawer already shows, and the apps check before/without a login. Respects
 * the per-app kill switch (appdist_{key}_enabled): a disabled app reports no
 * update, so prompts can be silenced platform-wide instantly.
 */
class AppInfoController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'app'      => 'required|string',
            'platform' => 'nullable|string|in:android_apk,windows_exe',
            'current'  => 'nullable|string|max:40',
        ]);

        $appKey   = $validated['app'];
        $platform = $validated['platform'] ?? 'android_apk';
        $current  = $validated['current'] ?? null;

        $app = config('app_distribution.apps.' . $appKey);
        abort_unless(is_array($app), 404, 'Unknown app.');

        $enabled = (string) Setting::where('key', "appdist_{$appKey}_enabled")->value('value') === '1';
        $release = $enabled ? AppRelease::activeFor($appKey, $platform) : null;

        $latest = $release?->version;
        $updateAvailable = null;
        if ($latest !== null && $current !== null) {
            $cmp = AppDistribution::compareVersions($latest, $current);
            $updateAvailable = $cmp === null ? null : $cmp > 0;
        }

        // 24h signed link: the app fetches fresh info on every check, so the
        // expiry never bites; keeps the binary un-hotlinkable long-term.
        $downloadUrl = $release
            ? URL::temporarySignedRoute('downloads.app.qr', now()->addDay(), [
                'appKey' => $appKey, 'platform' => $platform,
            ])
            : null;

        $playUrl  = trim((string) Setting::where('key', "appdist_{$appKey}_play_url")->value('value'));
        $storeUrl = trim((string) Setting::where('key', "appdist_{$appKey}_appstore_url")->value('value'));

        return response()->json([
            'app'              => $appKey,
            'platform'         => $platform,
            'enabled'          => $enabled,
            'latest_version'   => $latest,
            'update_available' => $updateAvailable,
            'file_size'        => $release?->file_size,
            'release_notes'    => $release?->release_notes,
            'play_url'         => $enabled && $playUrl !== '' ? $playUrl : null,
            'appstore_url'     => $enabled && $storeUrl !== '' ? $storeUrl : null,
            'download_url'     => $downloadUrl,
            'checked_at'       => now()->toIso8601String(),
        ]);
    }
}
