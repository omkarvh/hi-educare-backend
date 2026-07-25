<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBulkStaffDocuments;
use App\Models\ImportTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use ZipArchive;

class BulkStaffDocumentController extends Controller
{
    /**
     * Show the bulk document upload form.
     */
    public function create(): View
    {
        $school = Auth::user()->school;

        $recentImports = ImportTask::where('school_id', $school->id)
            ->where('type', 'staff_document')
            ->latest()
            ->limit(10)
            ->get();

        $serverLimits = $this->getServerUploadLimits();

        return view('school.human-resource.staff.bulk-document-upload.create', compact(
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
            200 * 1024, // 200 MB app limit (docs can be larger)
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
            $filename = 'bulk_staff_documents_' . $school->id . '_' . time() . '.zip';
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
            $csvIndex = $zip->locateName('document_mapping.csv');
            if ($csvIndex === false) {
                $csvIndex = $this->findFileInZip($zip, 'document_mapping.csv');
            }

            if ($csvIndex === false) {
                $zip->close();
                Storage::delete($path);
                return redirect()->back()->with('error',
                    'Missing required file: document_mapping.csv. ' .
                    'Your ZIP must contain a CSV file named "document_mapping.csv" with columns: staff_id_card, document_name, file_name. ' .
                    'Download the template for reference.'
                );
            }

            // Count mapping rows (excluding header)
            $csvContent = $zip->getFromIndex($csvIndex);
            $lines = array_filter(explode("\n", trim($csvContent)));
            $totalRows = max(0, count($lines) - 1);

            if ($totalRows === 0) {
                $zip->close();
                Storage::delete($path);
                return redirect()->back()->with('error', 'The document_mapping.csv file is empty (no data rows found after header).');
            }

            // Count actual document files in ZIP (for info)
            $docCount = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'webp', 'gif'])) {
                    $docCount++;
                }
            }

            $zip->close();

            // Create ImportTask record
            $importTask = ImportTask::create([
                'school_id'  => $school->id,
                'type'       => 'staff_document',
                'file_path'  => $path,
                'status'     => 'pending',
                'total_rows' => $totalRows,
                'created_by' => Auth::id(),
            ]);

            // Dispatch background job
            ProcessBulkStaffDocuments::dispatch($importTask);

            return redirect()->back()->with('success',
                "Document upload started! Processing {$totalRows} mapping entries ({$docCount} document files detected). " .
                "This will run in the background — check the Import History below for progress."
            );
        } catch (\Throwable $e) {
            Log::error('Bulk staff document upload failed', [
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ]);

            if (isset($path) && Storage::exists($path)) {
                Storage::delete($path);
            }

            return redirect()->back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Download CSV template for document mapping.
     */
    public function downloadTemplate(): Response
    {
        $filename = 'staff_document_mapping_template.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $content = "staff_id_card,document_name,file_name\n";
        $content .= "STF-001,Offer Letter,STF-001_offer.pdf\n";
        $content .= "STF-001,Aadhaar Card,STF-001_aadhaar.pdf\n";
        $content .= "STF-002,Offer Letter,STF-002_offer.pdf\n";
        $content .= "STF-002,Degree Certificate,STF-002_degree.jpg\n";

        return response($content, 200, $headers);
    }

    /**
     * Download a sample ZIP showing the expected structure.
     */
    public function downloadSampleZip(): Response
    {
        $zip = new ZipArchive();
        $tempPath = tempnam(sys_get_temp_dir(), 'sample_staff_docs_');
        $zipPath = $tempPath . '.zip';

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return response('Failed to create sample ZIP file.', 500);
        }

        // Both layouts are shown: flat files with unique names, and the
        // folder-per-staff layout written as a full path in file_name.
        $csvContent = "staff_id_card,document_name,file_name\n";
        $csvContent .= "STF-001,Offer Letter,STF-001_offer.pdf\n";
        $csvContent .= "STF-001,Aadhaar Card,STF-001/aadhaar.pdf\n";
        $csvContent .= "STF-002,Aadhaar Card,STF-002/aadhaar.pdf\n";
        $csvContent .= "STF-002,Degree Certificate,STF-002_degree.jpg\n";
        $zip->addFromString('document_mapping.csv', $csvContent);

        $readme = "=== Bulk Staff Document Upload - Sample Structure ===\n\n";
        $readme .= "1. Place your document_mapping.csv in the root of this ZIP\n";
        $readme .= "2. Place all document files alongside it, or in one folder per staff member\n";
        $readme .= "3. The CSV maps each staff_id_card + document_name to a file\n";
        $readme .= "4. One staff member can have MULTIPLE documents (multiple CSV rows)\n";
        $readme .= "5. Supported formats: pdf, jpg, jpeg, png, webp, gif, doc, docx\n";
        $readme .= "6. Max recommended file size: 5MB per document\n\n";
        $readme .= "--- IMPORTANT: naming files ---\n\n";
        $readme .= "If you use one folder per staff member, several files will share the\n";
        $readme .= "same name (every folder has an 'aadhaar.pdf'). In that case file_name\n";
        $readme .= "MUST include the folder, exactly as it appears in the ZIP:\n\n";
        $readme .= "    STF-001/aadhaar.pdf      <- correct\n";
        $readme .= "    aadhaar.pdf              <- rejected: which one?\n\n";
        $readme .= "A bare file name is only accepted when exactly one file in the ZIP has\n";
        $readme .= "it. Rows with an ambiguous name are reported as errors and skipped, so\n";
        $readme .= "the wrong person's document is never attached.\n\n";
        $readme .= "Example layout:\n\n";
        $readme .= "    document_mapping.csv\n";
        $readme .= "    STF-001_offer.pdf\n";
        $readme .= "    STF-002_degree.jpg\n";
        $readme .= "    STF-001/aadhaar.pdf\n";
        $readme .= "    STF-002/aadhaar.pdf\n";
        $zip->addFromString('README.txt', $readme);

        $zip->close();

        $content = file_get_contents($zipPath);
        @unlink($tempPath);
        @unlink($zipPath);

        return response($content, 200, [
            'Content-Type'        => 'application/zip',
            'Content-Disposition' => 'attachment; filename="sample_staff_documents.zip"',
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
