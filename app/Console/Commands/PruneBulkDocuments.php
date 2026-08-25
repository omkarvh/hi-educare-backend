<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Delete generated bulk PDFs once their download links have expired.
 *
 * Bulk marksheets and admit cards are rendered to disk and handed to the admin
 * as a link in a notification. Nothing has ever removed them: a single class
 * print is ~5 MB, an exam season is hundreds, and they accumulate forever on
 * servers where nobody looks in storage/app.
 *
 * The notification tells admins the link lasts 24 hours. This is the command
 * that makes that true rather than merely stated.
 */
class PruneBulkDocuments extends Command
{
    protected $signature = 'documents:prune-bulk
                            {--hours=24 : Delete files older than this many hours}
                            {--dry-run : List what would be deleted without deleting it}';

    protected $description = 'Delete expired bulk marksheet and admit card PDFs';

    /**
     * Directories whose contents are disposable regenerable output.
     * Anything added here MUST be re-creatable on demand.
     */
    private const DIRECTORIES = [
        'marksheets/bulk',
        'admit-cards/bulk',
    ];

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours)->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');

        $deleted = 0;
        $bytes = 0;

        foreach (self::DIRECTORIES as $directory) {
            foreach (Storage::files($directory) as $file) {
                if (Storage::lastModified($file) >= $cutoff) {
                    continue;
                }

                $size = Storage::size($file);

                if ($dryRun) {
                    $this->line("would delete {$file} (" . $this->human($size) . ')');
                } else {
                    Storage::delete($file);
                }

                $deleted++;
                $bytes += $size;
            }
        }

        $verb = $dryRun ? 'Would free' : 'Freed';
        $this->info("{$verb} " . $this->human($bytes) . " across {$deleted} expired bulk document(s) older than {$hours}h.");

        return self::SUCCESS;
    }

    private function human(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;

        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'GB') {
                return round($value, 1) . ' ' . $unit;
            }
            $value /= 1024;
        }

        return $bytes . ' B';
    }
}
