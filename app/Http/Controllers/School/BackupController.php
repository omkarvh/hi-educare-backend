<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolBackupDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    /**
     * Display a list of all available backups for the current school.
     */
    public function index()
    {
        $school = auth()->user()->school;
        $disk = Storage::disk('backups');
        $backupDirectory = "school-backups/school_{$school->id}";

        try {
            // Get all files from the school's backup directory
            $files = $disk->files($backupDirectory);

            // Map files to a more usable collection with size and date
            $backups = collect($files)->map(function ($file) use ($disk) {
                return [
                    'path' => $file,
                    'filename' => basename($file),
                    'size' => round($disk->size($file) / 1024 / 1024, 2), // Size in MB
                    'last_modified' => date('Y-m-d H:i:s', $disk->lastModified($file)),
                ];
            })->sortByDesc('last_modified')->values(); // Sort by newest first

        } catch (\League\Flysystem\UnableToListContents $e) {
            $backups = collect();
            session()->flash('error', 'Permission Denied: FastCGI/PHP cannot read the backup directory. Please SSH into your server and run: chown -R www:www storage/app/backups');
        } catch (\Exception $e) {
            $backups = collect();
            session()->flash('error', 'Could not read backup directory: ' . $e->getMessage());
        }

        // Per-school off-site destinations (R2 / B2 / Telegram). Scoped by BelongsToSchool.
        $destinations = SchoolBackupDestination::orderBy('label')->get();

        return view('school.backups.index', compact('backups', 'destinations'));
    }

    /**
     * Trigger a new manual backup for the current school.
     */
    public function create()
    {
        $schoolId = auth()->user()->school_id;

        // Queue the backup command to run in the background
        // This prevents the user's browser from timing out on large backups
        Artisan::queue('school:backup', ['--school' => [$schoolId]]);

        return back()->with('success', 'A new backup has been initiated. It will appear in the list shortly.');
    }

    /**
     * Download a specific backup file.
     */
    public function download($filename)
    {
        $school = auth()->user()->school;
        $filename = basename($filename); // prevent path traversal into other tenants
        $filePath = "school-backups/school_{$school->id}/{$filename}";

        $disk = Storage::disk('backups');

        if (! $disk->exists($filePath)) {
            abort(404, 'The requested backup file does not exist.');
        }

        return $disk->download($filePath);
    }

    /**
     * Delete a specific backup file.
     */
    public function destroy($filename)
    {
        $school = auth()->user()->school;
        $filename = basename($filename); // prevent path traversal into other tenants
        $filePath = "school-backups/school_{$school->id}/{$filename}";

        $disk = Storage::disk('backups');

        if ($disk->exists($filePath)) {
            $disk->delete($filePath);
            return back()->with('success', 'The backup file has been deleted.');
        }

        return back()->with('error', 'The backup file could not be found.');
    }

    /**
     * Update the scheduling settings for backups and daily summaries.
     */
    public function updateSettings(Request $request)
    {
        $school = auth()->user()->school;

        $request->validate([
            'daily_summary_time' => 'nullable|string',
            'daily_summary_channels' => 'nullable|array',
            'backup_time' => 'nullable|string',
        ]);

        $school->update([
            'daily_summary_enabled' => $request->has('daily_summary_enabled'),
            'daily_summary_time' => $request->daily_summary_time,
            'daily_summary_channels' => $request->daily_summary_channels ?? [],
            'backup_enabled' => $request->has('backup_enabled'),
            'backup_time' => $request->backup_time,
        ]);

        return back()->with('success', 'Scheduling settings have been updated successfully.');
    }
}
