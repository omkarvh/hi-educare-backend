<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Concerns\ResolvesZipEntries;
use App\Models\ImportTask;
use App\Models\Staff;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ProcessBulkStaffPhotos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ResolvesZipEntries;

    /**
     * Number of seconds the job can run before timing out.
     */
    public int $timeout = 600;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Allowed image extensions.
     */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * Maximum allowed file size per image (5 MB).
     */
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    protected ImportTask $importTask;

    public function __construct(ImportTask $importTask)
    {
        $this->importTask = $importTask;
    }

    public function handle(): void
    {
        $this->importTask->update(['status' => 'processing']);

        $zipPath = Storage::path($this->importTask->file_path);

        if (!file_exists($zipPath)) {
            $this->failTask(['ZIP file not found at path: ' . $this->importTask->file_path]);
            return;
        }

        $zip = new ZipArchive();
        $openResult = $zip->open($zipPath);

        if ($openResult !== true) {
            $this->failTask(['Cannot open ZIP file. Archive may be corrupted. Error code: ' . $openResult]);
            return;
        }

        // Locate the CSV mapping file
        $csvIndex = $this->findFileInZip($zip, 'photo_mapping.csv');
        if ($csvIndex === false) {
            $zip->close();
            $this->failTask(['Missing required file: photo_mapping.csv inside the ZIP archive.']);
            return;
        }

        $csvContent = $zip->getFromIndex($csvIndex);
        if ($csvContent === false) {
            $zip->close();
            $this->failTask(['Failed to read photo_mapping.csv from the ZIP archive.']);
            return;
        }

        // Build an index of all files in the ZIP for fast lookup (case-insensitive basename)
        $zipFileIndex = $this->buildZipFileIndex($zip);

        // Parse CSV
        $lines = explode("\n", $csvContent);
        $headerLine = array_shift($lines); // Remove header

        // Validate header
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', trim($headerLine ?? ''));
        $headerColumns = str_getcsv($headerLine);
        $headerColumns = array_map(fn(string $col): string => strtolower(trim($col)), $headerColumns);

        if (!in_array('staff_id_card', $headerColumns) || !in_array('photo_file_name', $headerColumns)) {
            $zip->close();
            $this->failTask([
                'Invalid CSV header. Expected columns: staff_id_card, photo_file_name. ' .
                'Found: ' . implode(', ', $headerColumns)
            ]);
            return;
        }

        $staffIdIdx   = array_search('staff_id_card', $headerColumns);
        $photoFileIdx = array_search('photo_file_name', $headerColumns);

        $schoolId     = $this->importTask->school_id;
        $successCount = 0;
        $failedCount  = 0;
        $processedCount = 0;
        $errors       = [];
        $maxErrors    = 100; // Cap error log to prevent memory bloat

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $processedCount++;
            $columns = str_getcsv($line);

            $staffIdCard = '';

            try {
                $staffIdCard = trim($columns[$staffIdIdx] ?? '');
                $photoFileName = trim($columns[$photoFileIdx] ?? '');

                // Validate required fields
                if ($staffIdCard === '') {
                    throw new \RuntimeException('staff_id_card is empty.');
                }
                if ($photoFileName === '') {
                    throw new \RuntimeException('photo_file_name is empty.');
                }

                // Validate file extension
                $extension = strtolower(pathinfo($photoFileName, PATHINFO_EXTENSION));
                if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
                    throw new \RuntimeException(
                        "Invalid file format '{$extension}' for '{$photoFileName}'. Allowed: " .
                        implode(', ', self::ALLOWED_EXTENSIONS)
                    );
                }

                // Look up staff
                $staff = Staff::where('school_id', $schoolId)
                    ->where('staff_id_card', $staffIdCard)
                    ->first();

                if (!$staff) {
                    throw new \RuntimeException("Staff with staff_id_card '{$staffIdCard}' not found.");
                }

                // Find the file in ZIP (exact path preferred; ambiguous bare
                // names are rejected rather than guessed at).
                $zipEntryIndex = $this->locateZipEntry($zipFileIndex, $photoFileName, 'Photo file');

                // Extract file content
                $fileContent = $zip->getFromIndex($zipEntryIndex);
                if ($fileContent === false) {
                    throw new \RuntimeException("Failed to extract '{$photoFileName}' from the ZIP archive.");
                }

                // Validate file size
                $fileSize = strlen($fileContent);
                if ($fileSize > self::MAX_FILE_SIZE) {
                    $sizeMb = round($fileSize / 1048576, 1);
                    throw new \RuntimeException(
                        "Photo file '{$photoFileName}' is too large ({$sizeMb} MB). Maximum allowed: " .
                        round(self::MAX_FILE_SIZE / 1048576) . " MB per photo."
                    );
                }

                // Validate it's actually an image by checking magic bytes
                if (!$this->isValidImage($fileContent)) {
                    throw new \RuntimeException("File '{$photoFileName}' is not a valid image file (corrupt or wrong format).");
                }

                // Store the photo — delete old one if exists. The suffix is random
                // rather than time()-based so two rows for the same staff member
                // inside one second cannot collide on the same path.
                $storagePath = 'staff_photos/' . $schoolId . '_' . $staff->id . '_'
                    . Str::random(12) . '.' . $extension;

                if ($staff->photo && Storage::disk('public')->exists($staff->photo)) {
                    Storage::disk('public')->delete($staff->photo);
                }

                Storage::disk('public')->put($storagePath, $fileContent);
                $staff->update(['photo' => $storagePath]);

                $successCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                if (count($errors) < $maxErrors) {
                    $label = $staffIdCard !== '' ? $staffIdCard : 'unknown';
                    $errors[] = "Row {$processedCount} (staff_id_card: {$label}): " . $e->getMessage();
                }
                Log::warning("BulkStaffPhotoImport #{$this->importTask->id} - Row {$processedCount} failed", [
                    'staff_id_card' => $staffIdCard,
                    'error'         => $e->getMessage(),
                ]);
            }

            // Update progress every 25 rows for responsive UI
            if ($processedCount % 25 === 0) {
                $this->importTask->update([
                    'processed_rows' => $processedCount,
                    'success_count'  => $successCount,
                    'failed_count'   => $failedCount,
                ]);
            }
        }

        $zip->close();

        // Final status update
        $status = 'completed';
        if ($failedCount > 0 && $successCount > 0) {
            $status = 'completed_with_errors';
        } elseif ($failedCount > 0 && $successCount === 0) {
            $status = 'failed';
        }

        if (count($errors) >= $maxErrors) {
            $errors[] = '... and more errors (log truncated at ' . $maxErrors . ' entries).';
        }

        $this->importTask->update([
            'status'         => $status,
            'processed_rows' => $processedCount,
            'success_count'  => $successCount,
            'failed_count'   => $failedCount,
            'errors'         => $errors,
        ]);

        // Cleanup: delete the uploaded ZIP
        if (Storage::exists($this->importTask->file_path)) {
            Storage::delete($this->importTask->file_path);
        }

        Log::info("BulkStaffPhotoImport #{$this->importTask->id} completed", [
            'status'    => $status,
            'processed' => $processedCount,
            'success'   => $successCount,
            'failed'    => $failedCount,
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("BulkStaffPhotoImport #{$this->importTask->id} job failed with exception", [
            'error' => $exception->getMessage(),
            'file'  => $exception->getFile(),
            'line'  => $exception->getLine(),
        ]);

        $this->importTask->update([
            'status' => 'failed',
            'errors' => ['Job failed unexpectedly: ' . $exception->getMessage()],
        ]);
    }

    /**
     * Validate image content by checking magic bytes/signature.
     */
    private function isValidImage(string $content): bool
    {
        if (strlen($content) < 8) {
            return false;
        }

        $header = substr($content, 0, 8);

        // JPEG: FF D8 FF
        if (str_starts_with($header, "\xFF\xD8\xFF")) {
            return true;
        }
        // PNG: 89 50 4E 47
        if (str_starts_with($header, "\x89\x50\x4E\x47")) {
            return true;
        }
        // GIF: GIF87a or GIF89a
        if (str_starts_with($header, 'GIF87a') || str_starts_with($header, 'GIF89a')) {
            return true;
        }
        // WebP: RIFF....WEBP
        if (str_starts_with($header, 'RIFF') && substr($content, 8, 4) === 'WEBP') {
            return true;
        }

        return false;
    }

    private function failTask(array $errors): void
    {
        $this->importTask->update([
            'status' => 'failed',
            'errors' => $errors,
        ]);
    }

    private function findFileInZip(ZipArchive $zip, string $filename): int|false
    {
        // First try exact root match
        $index = $zip->locateName($filename);
        if ($index !== false) {
            return $index;
        }
        // Then search by basename in any directory
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (basename($zip->getNameIndex($i)) === $filename) {
                return $i;
            }
        }
        return false;
    }
}
