<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Concerns\ResolvesZipEntries;
use App\Models\ImportTask;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ProcessBulkStudentDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ResolvesZipEntries;

    /**
     * Number of seconds the job can run before timing out.
     */
    public int $timeout = 900;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Allowed document extensions.
     */
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx'];

    /**
     * Maximum allowed file size per document (10 MB).
     */
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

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
        $csvIndex = $this->findFileInZip($zip, 'document_mapping.csv');
        if ($csvIndex === false) {
            $zip->close();
            $this->failTask(['Missing required file: document_mapping.csv inside the ZIP archive.']);
            return;
        }

        $csvContent = $zip->getFromIndex($csvIndex);
        if ($csvContent === false) {
            $zip->close();
            $this->failTask(['Failed to read document_mapping.csv from the ZIP archive.']);
            return;
        }

        // Build an index of all files in the ZIP for fast lookup
        $zipFileIndex = $this->buildZipFileIndex($zip);

        // Parse CSV
        $lines = explode("\n", $csvContent);
        $headerLine = array_shift($lines);

        // Validate header
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', trim($headerLine ?? ''));
        $headerColumns = str_getcsv($headerLine);
        $headerColumns = array_map(fn(string $col): string => strtolower(trim($col)), $headerColumns);

        $requiredHeaders = ['admission_no', 'document_name', 'file_name'];
        $missingHeaders = array_diff($requiredHeaders, $headerColumns);

        if (!empty($missingHeaders)) {
            $zip->close();
            $this->failTask([
                'Invalid CSV header. Missing columns: ' . implode(', ', $missingHeaders) . '. ' .
                'Expected: admission_no, document_name, file_name. Found: ' . implode(', ', $headerColumns)
            ]);
            return;
        }

        $admissionNoIdx  = array_search('admission_no', $headerColumns);
        $docNameIdx      = array_search('document_name', $headerColumns);
        $fileNameIdx     = array_search('file_name', $headerColumns);

        $schoolId     = $this->importTask->school_id;
        $successCount = 0;
        $failedCount  = 0;
        $processedCount = 0;
        $errors       = [];
        $maxErrors    = 100;

        // Cache student lookups to avoid repeated DB queries for same admission_no
        $studentCache = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $processedCount++;
            $columns = str_getcsv($line);

            $admissionNo = '';
            $documentName = '';
            $fileName = '';

            try {
                $admissionNo  = trim($columns[$admissionNoIdx] ?? '');
                $documentName = trim($columns[$docNameIdx] ?? '');
                $fileName     = trim($columns[$fileNameIdx] ?? '');

                // Validate required fields
                if ($admissionNo === '') {
                    throw new \RuntimeException('admission_no is empty.');
                }
                if ($documentName === '') {
                    throw new \RuntimeException('document_name is empty.');
                }
                if ($fileName === '') {
                    throw new \RuntimeException('file_name is empty.');
                }

                // Validate file extension
                $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
                    throw new \RuntimeException(
                        "Invalid file format '{$extension}' for '{$fileName}'. Allowed: " .
                        implode(', ', self::ALLOWED_EXTENSIONS)
                    );
                }

                // Look up student (with cache)
                if (!isset($studentCache[$admissionNo])) {
                    $studentCache[$admissionNo] = Student::where('school_id', $schoolId)
                        ->where('admission_no', $admissionNo)
                        ->first();
                }

                $student = $studentCache[$admissionNo];
                if (!$student) {
                    throw new \RuntimeException("Student with admission_no '{$admissionNo}' not found.");
                }

                // Find the file in ZIP (exact path preferred; ambiguous bare
                // names are rejected rather than guessed at).
                $zipEntryIndex = $this->locateZipEntry($zipFileIndex, $fileName, 'Document file');

                // Extract file content
                $fileContent = $zip->getFromIndex($zipEntryIndex);
                if ($fileContent === false) {
                    throw new \RuntimeException("Failed to extract '{$fileName}' from the ZIP archive.");
                }

                // Validate file size
                $fileSize = strlen($fileContent);
                if ($fileSize > self::MAX_FILE_SIZE) {
                    $sizeMb = round($fileSize / 1048576, 1);
                    throw new \RuntimeException(
                        "Document file '{$fileName}' is too large ({$sizeMb} MB). Maximum allowed: " .
                        round(self::MAX_FILE_SIZE / 1048576) . " MB per document."
                    );
                }

                // Validate it's not an empty file
                if ($fileSize === 0) {
                    throw new \RuntimeException("Document file '{$fileName}' is empty (0 bytes).");
                }

                // Store the document. The name is slugged (the raw basename could
                // carry spaces or unicode straight into the storage path) and the
                // suffix is random, since a bulk run writes many files inside the
                // same second and time() alone would let two rows collide.
                $safeName = Str::slug(pathinfo(basename($fileName), PATHINFO_FILENAME))
                    . '_' . Str::random(12) . '.' . $extension;
                $storagePath = 'student_documents/' . $student->id . '/' . $safeName;
                Storage::disk(\App\Support\Media::diskFor($storagePath))->put($storagePath, $fileContent);

                // Create StudentDocument record
                StudentDocument::create([
                    'student_id' => $student->id,
                    'name'       => $documentName,
                    'file_path'  => $storagePath,
                ]);

                $successCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                if (count($errors) < $maxErrors) {
                    $label = $admissionNo !== '' ? $admissionNo : 'unknown';
                    $errors[] = "Row {$processedCount} (admission_no: {$label}): " . $e->getMessage();
                }
                Log::warning("BulkDocumentImport #{$this->importTask->id} - Row {$processedCount} failed", [
                    'admission_no'  => $admissionNo,
                    'document_name' => $documentName,
                    'error'         => $e->getMessage(),
                ]);
            }

            // Update progress every 25 rows
            if ($processedCount % 25 === 0) {
                $this->importTask->update([
                    'processed_rows' => $processedCount,
                    'success_count'  => $successCount,
                    'failed_count'   => $failedCount,
                ]);
            }
        }

        $zip->close();

        // Final status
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

        Log::info("BulkDocumentImport #{$this->importTask->id} completed", [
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
        Log::error("BulkDocumentImport #{$this->importTask->id} job failed with exception", [
            'error' => $exception->getMessage(),
            'file'  => $exception->getFile(),
            'line'  => $exception->getLine(),
        ]);

        $this->importTask->update([
            'status' => 'failed',
            'errors' => ['Job failed unexpectedly: ' . $exception->getMessage()],
        ]);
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
        $index = $zip->locateName($filename);
        if ($index !== false) {
            return $index;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (basename($zip->getNameIndex($i)) === $filename) {
                return $i;
            }
        }
        return false;
    }
}
