<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Support\AppDistribution;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Panel-facing side of App Distribution: the "Get the Apps" drawer content
 * and the binary downloads (session-authenticated + signed-URL for QR).
 *
 * Binaries live on the private media disk and are only reachable here —
 * per-app audience gating comes from App\Support\AppDistribution.
 */
class AppDownloadController extends Controller
{
    /**
     * Drawer content (AJAX): the app cards for the current audience.
     * The drawer shell (partials/get-apps-drawer) lazy-loads this on open.
     */
    public function drawer(): View
    {
        $audience = AppDistribution::currentAudience();
        abort_if($audience === null, 403);

        return view('partials.get-apps-content', [
            'apps' => AppDistribution::appsFor($audience),
        ]);
    }

    /** Session-authenticated download (panel buttons). */
    public function download(string $appKey, string $platform): StreamedResponse
    {
        abort_unless(is_array(config('app_distribution.apps.' . $appKey)), 404);

        $audience = AppDistribution::currentAudience();
        $allowed = AppDistribution::isEnabledFor($appKey, $audience)
            // Superadmins may test-download an app that is still disabled.
            || ($audience === 'superadmin');
        abort_unless($allowed, 403, 'This download is not enabled for your account.');

        return $this->stream($appKey, $platform);
    }

    /**
     * Signed-URL download for QR codes — the phone scanning the QR has no
     * panel session, so the temporary signature IS the authorization
     * ('signed' middleware on the route). Links expire (see drawer view).
     */
    public function downloadSigned(string $appKey, string $platform): StreamedResponse
    {
        abort_unless(is_array(config('app_distribution.apps.' . $appKey)), 404);

        return $this->stream($appKey, $platform);
    }

    private function stream(string $appKey, string $platform): StreamedResponse
    {
        $release = AppRelease::activeFor($appKey, $platform);
        abort_if($release === null, 404, 'No release has been published for this app yet.');

        $disk = Storage::disk('media_private');
        abort_unless($disk->exists($release->file_path), 404, 'Release file is missing from storage.');

        $mime = $platform === 'android_apk'
            ? 'application/vnd.android.package-archive'
            : 'application/octet-stream';

        return $disk->download($release->file_path, $release->file_name, [
            'Content-Type' => $mime,
        ]);
    }
}
