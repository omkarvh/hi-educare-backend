<?php

namespace App\Http\Controllers;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Stream a PRIVATE media file on local storage.
     *
     * The file lives under storage/app/private (or a legacy copy still under
     * storage/app/public) and is NOT symlinked, so this signed route is the
     * only way to reach it. The `signed` middleware guarantees the link was
     * produced by App\Support\Media::signedUrl() and has not expired — the same
     * short-lived, tamper-proof access model as a presigned S3 URL.
     *
     * (On cloud installs private files are served by presigned bucket URLs and
     * never hit this route.)
     */
    public function private(Request $request, string $path)
    {
        // Reject traversal defensively even though the signature already pins
        // the exact path we generated the link for.
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || preg_match('#(^|/)\.\.(/|$)#', $path)) {
            abort(404);
        }

        // New files are on the private disk; legacy files may still be on the
        // public disk (not yet migrated) — serve from wherever it actually is.
        foreach ([Media::PRIVATE_DISK, 'public'] as $diskName) {
            try {
                $disk = Storage::disk($diskName);
                if ($disk->exists($path)) {
                    return $disk->response($path, null, [
                        'Cache-Control' => 'private, max-age=0, no-store',
                    ]);
                }
            } catch (\Throwable $e) {
                // try the next disk
            }
        }

        abort(404);
    }
}
