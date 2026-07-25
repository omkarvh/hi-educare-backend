<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupDownloadController extends Controller
{
    /**
     * Handle the incoming request to download a backup file.
     *
     * @param Request $request
     * @param string $school_slug
     * @param string $filename
     * @return StreamedResponse|\Illuminate\Http\RedirectResponse
     */
public function download(Request $request, int $school_id, string $filename)
{
    // The download link is a temporary signed URL (see BackupSchoolData::sendBackupNotification).
    // Reject anything without a valid, unexpired signature.
    if (! $request->hasValidSignature()) {
        abort(403, 'Invalid or expired download link.');
    }

    // Strip any path components — only a bare filename is ever valid here.
    $filename = basename($filename);

    // Construct the file path using the school ID
    $filePath = "school-backups/school_{$school_id}/{$filename}";

    $disk = Storage::disk('backups');
    if (! $disk->exists($filePath)) {
        abort(404, 'Backup file not found.');
    }

    return $disk->download($filePath);
}
}