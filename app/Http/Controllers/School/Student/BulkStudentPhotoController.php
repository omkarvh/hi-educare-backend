<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBulkStudentPhotos;
use App\Models\ImportTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use ZipArchive;

class BulkStudentPhotoController extends Controller
{
    /**
     * Show the bulk photo upload form.
     */
    public function create(): View
    {
        $school = Auth::user()->school;

        $recentImports = ImportTask::where('school_id', $school->id)
            ->where('type', 'student_photo')
            ->latest()
            ->limit(10)
            ->get();

        // Detect server upload limits for UI guidance
        $serverLimits = $this->getServerUploadLimits();

        return view('school.student.bulk-photo-upload.create', compact(
            'recentImports',
            'serverLimits'
        ));
    }

    /**
     * Process the uploaded ZIP file.
     */
    public function store(Request $request): RedirectResponse
    {
        $serverLimits = $this->getServerUploadLimits();

        // Pre-flight: Check if PHP even received the file (post_max_size exceeded = empty $_POST + $_FILES)
        if (empty($_FILES) && empty($_POST) && $request->server('CONTENT_LENGTH') > 0) {
            $maxPost = $serverLimits['post_max_size_human'];
            return redirect()->back()->with('error',
                "Upload failed: The file exceeds the server's maximum POST size ({$maxPost}). " .
                "Please reduce the ZIP file size or contact your hosting provider to increase the limit."
            );
        }

        // Check for PHP upload errors before Laravel validation
        if ($request->hasFile('zip_file') && $request->file('zip_file')->getError() !== UPLOAD_ERR_OK) {
            $errorMessage = $this->getUploadErrorMessage($request->file('zip_file')->getError(), $serverLimits);
            return redirect()->back()->with('error', $errorMessage);
        }

        // Enforce the LOWER of our app limit and PHP's limit
        $maxSizeKb = min(
            100 * 1024, // 100 MB app limit
            $serverLimits['upload_max_filesize_bytes'] / 1024
        );

        $request->validate([
            'zip_file' => [
                'required',
                'file',
                'mimes:zip',
                "max:{$maxSizeKb}",
            ],
        ], [
            'zip_file.required' => 'Please select a ZIP file to upload.',
            'zip_file.mimes'    => 'Only .zip files are accepted.',
            'zip_file.max'      => "The ZIP file must not exceed " . round($maxSizeKb / 1024) . " MB.",
        ]);

        $school = Auth::user()->school;

        try {
            $file = $request->file('zip_file');
            $filename = 'bulk_photos_' . $school->id . '_' . time() . '.zip';
            $path = $file->storeAs('imports', $filename);

            // Quick validation: verify it's a valid ZIP and contains a CSV mapping file
            $zipPath = Storage::path($path);
            $zip = new ZipArchive();
            $openResult = $zip->open($zipPath);

            if ($openResult !== true) {
                Storage::delete($path);
                return redirect()->back()->with('error', 'The uploaded file is not a valid ZIP archive. Error code: ' . $openResult);
            }

            // Look for the CSV mapping file
            $csvIndex = $zip->locateName('photo_mapping.csv');
            if ($csvIndex === false) {
                // Also check in subdirectories
                $csvIndex = $this->findFileInZip($zip, 'photo_mapping.csv');
            }

            if ($csvIndex === false) {
                $zip->close();
                Storage::delete($path);
                return redirect()->back()->with('error',
                    'Missing required file: photo_mapping.csv. ' .
                    'Your ZIP must contain a CSV file named "photo_mapping.csv" with columns: admission_no, photo_file_name. ' .
                    'Download the template for reference.'
                );
            }

            // Count mapping rows (excluding header)
            $csvContent = $zip->getFromIndex($csvIndex);
            $lines = array_filter(explode("\n", trim($csvContent)));
            $totalRows = max(0, count($lines) - 1); // Subtract header

            if ($totalRows === 0) {
                $zip->close();
                Storage::delete($path);
                return redirect()->back()->with('error', 'The photo_mapping.csv file is empty (no data rows found after header).');
            }

            // Count actual image files in ZIP (for info)
            $imageCount = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $imageCount++;
                }
            }

            $zip->close();

            // Create ImportTask record
            $importTask = ImportTask::create([
                'school_id'  => $school->id,
                'type'       => 'student_photo',
                'file_path'  => $path,
                'status'     => 'pending',
                'total_rows' => $totalRows,
                'created_by' => Auth::id(),
            ]);

            // Dispatch background job
            ProcessBulkStudentPhotos::dispatch($importTask);

            return redirect()->back()->with('success',
                "Photo upload started! Processing {$totalRows} mapping entries ({$imageCount} image files detected). " .
                "This will run in the background — check the Import History below for progress."
            );
        } catch (\Throwable $e) {
            Log::error('Bulk photo upload failed', [
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ]);

            // Clean up stored file on failure
            if (isset($path) && Storage::exists($path)) {
                Storage::delete($path);
            }

            return redirect()->back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Download CSV template for photo mapping.
     */
    public function downloadTemplate(): Response
    {
        $filename = 'photo_mapping_template.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $content = "admission_no,photo_file_name\n";
        $content .= "ADM-1001,ADM-1001.jpg\n";
        $content .= "ADM-1002,student_photo_1002.png\n";
        $content .= "ADM-1003,john_doe.jpeg\n";

        return response($content, 200, $headers);
    }

    /**
     * Download a sample ZIP showing the expected structure.
     */
    public function downloadSampleZip(): Response
    {
        $zip = new ZipArchive();
        $tempPath = tempnam(sys_get_temp_dir(), 'sample_photos_');
        $zipPath = $tempPath . '.zip';

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return response('Failed to create sample ZIP file.', 500);
        }

        // Add the CSV mapping template
        $csvContent = "admission_no,photo_file_name\n";
        $csvContent .= "ADM-1001,ADM-1001.jpg\n";
        $csvContent .= "ADM-1002,student_1002.png\n";
        $zip->addFromString('photo_mapping.csv', $csvContent);

        // Add a README
        $readme = "=== Bulk Student Photo Upload - Sample Structure ===\n\n";
        $readme .= "1. Place your photo_mapping.csv in the root of this ZIP\n";
        $readme .= "2. Place all student photo files alongside it\n";
        $readme .= "3. The CSV maps each admission_no to a photo filename\n";
        $readme .= "4. Supported formats: jpg, jpeg, png, webp, gif\n";
        $readme .= "5. Max recommended photo size: 2MB per file\n";
        $zip->addFromString('README.txt', $readme);

        $zip->close();

        $content = file_get_contents($zipPath);
        @unlink($tempPath);
        @unlink($zipPath);

        return response($content, 200, [
            'Content-Type'        => 'application/zip',
            'Content-Disposition' => 'attachment; filename="sample_student_photos.zip"',
            'Content-Length'      => strlen($content),
        ]);
    }

    /**
     * Detect PHP/server upload limits and return them for UI display.
     *
     * @return array{upload_max_filesize_bytes: int, upload_max_filesize_human: string, post_max_size_bytes: int, post_max_size_human: string, effective_max_bytes: int, effective_max_human: string}
     */
    private function getServerUploadLimits(): array
    {
        $uploadMax = $this->parseIniSize(ini_get('upload_max_filesize') ?: '2M');
        $postMax   = $this->parseIniSize(ini_get('post_max_size') ?: '8M');
        $effective = min($uploadMax, $postMax);

        return [
            'upload_max_filesize_bytes' => $uploadMax,
            'upload_max_filesize_human' => $this->formatBytes($uploadMax),
            'post_max_size_bytes'       => $postMax,
            'post_max_size_human'       => $this->formatBytes($postMax),
            'effective_max_bytes'       => $effective,
            'effective_max_human'       => $this->formatBytes($effective),
        ];
    }

    /**
     * Parse PHP ini size values (e.g., '128M', '2G') to bytes.
     */
    private function parseIniSize(string $size): int
    {
        $unit = strtolower(substr($size, -1));
        $value = (int) $size;

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /**
     * Format bytes to human-readable string.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 1) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576) . ' MB';
        }
        return round($bytes / 1024) . ' KB';
    }

    /**
     * Translate PHP upload error codes to user-friendly messages.
     */
    private function getUploadErrorMessage(int $errorCode, array $serverLimits): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE   => "Upload failed: File exceeds the server's upload limit ({$serverLimits['upload_max_filesize_human']}). Please compress your ZIP or contact your hosting provider.",
            UPLOAD_ERR_FORM_SIZE  => "Upload failed: File exceeds the maximum allowed form size.",
            UPLOAD_ERR_PARTIAL    => "Upload failed: The file was only partially uploaded. Please check your internet connection and try again.",
            UPLOAD_ERR_NO_FILE    => "No file was uploaded. Please select a ZIP file.",
            UPLOAD_ERR_NO_TMP_DIR => "Upload failed: Server temporary directory is missing. Please contact your hosting provider.",
            UPLOAD_ERR_CANT_WRITE => "Upload failed: Failed to write file to disk. Please contact your hosting provider.",
            UPLOAD_ERR_EXTENSION  => "Upload failed: A server extension stopped the file upload.",
            default               => "Upload failed with unknown error (code: {$errorCode}). Please try again.",
        };
    }

    /**
     * Search for a file by basename in any directory within the ZIP.
     */
    private function findFileInZip(ZipArchive $zip, string $filename): int|false
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (basename($entryName) === $filename) {
                return $i;
            }
        }
        return false;
    }
}
