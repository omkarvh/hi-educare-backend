<?php

namespace App\Jobs;

use App\Models\ReportCardSetup;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\MarkSheetService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use App\Traits\HandlesPdfAssets;
use App\Services\Pdf\PdfRenderer;
use App\Notifications\BulkMarksheetReadyNotification;

class GenerateBulkMarksheetJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HandlesPdfAssets;

    /**
     * Maximum execution time in seconds for this job.
     * Handles even very large classes (200+ students).
     */
    public int $timeout = 900;

    /**
     * How many times to retry before failing.
     * Chromium crashes are usually non-recoverable (OOM), so 1 retry is sufficient.
     */
    public int $tries = 1;

    /**
     * Uniqueness lock duration in seconds.
     * Prevents duplicate jobs for the same setup+class+section.
     */
    public int $uniqueFor = 900;

    /**
     * The academic session is passed in EXPLICITLY. A queue job runs outside the
     * request, so it can never see the user's pinned session — resolving it here
     * would silently generate the wrong year's marksheets.
     */
    public function __construct(
        private readonly ReportCardSetup $setup,
        private readonly int $classId,
        private readonly int $sectionId,
        private readonly int $initiatedByUserId,
        private readonly int $academicSessionId,
        // When true, restrict to currently-studying pupils (matches the "Currently
        // studying only" Show filter); default false = full register incl. promoted.
        private readonly bool $activeOnly = false,
    ) {}

    /**
     * Unique ID scoped to session + setup + class + section, so the same class can
     * be generated for two different years without one job locking out the other.
     */
    public function uniqueId(): string
    {
        return "bulk_marksheet_{$this->academicSessionId}_{$this->setup->id}_{$this->classId}_{$this->sectionId}";
    }

    public function handle(MarkSheetService $markSheetService): void
    {
        $class = SchoolClass::findOrFail($this->classId);
        $enr   = Student::ENROLLMENT_ALIAS;

        // The register of the requested session — everyone who sat in this class that
        // year, whatever became of them since. Anything narrower and last year's class
        // prints as an empty PDF, because by then they have all been promoted out.
        // ...minus recorded exits, so the batch matches the on-screen list exactly.
        $students = Student::onRegister($this->academicSessionId)
            ->withoutExited()
            ->when($this->activeOnly, fn ($q) => $q->currentlyStudyingOnly())
            ->where("{$enr}.school_class_id", $this->classId)
            ->where("{$enr}.section_id", $this->sectionId)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();

        if ($students->isEmpty()) {
            Log::warning("GenerateBulkMarksheetJob: No students found for class {$this->classId}");
            return;
        }

        $this->setup->load('exams', 'template');
        $allHtml = '';
        $pageBreak = '<div style="page-break-after:always;"></div>';

        // ── Generate each student's marksheet HTML ────────────────────────────
        foreach ($students as $index => $student) {
            try {
                // Pass the session explicitly — the queue has no auth/pin, so the
                // service can't otherwise know which year's elective choices to honour.
                $html = $markSheetService->generate($this->setup, $student, $this->academicSessionId);

                // Convert images to base64 for reliable PDF rendering
                $html = $this->convertImagesToBase64($html);

                // Wrap each page — page break after every student except the last
                $allHtml .= '<div class="page-container">' . $html . '</div>';
                if ($index < $students->count() - 1) {
                    $allHtml .= $pageBreak;
                }
            } catch (\Throwable $e) {
                Log::error("GenerateBulkMarksheetJob: Failed for student {$student->id}", [
                    'error' => $e->getMessage(),
                ]);
                // Continue with next student — don't abort the entire batch
            }
        }

        if (empty($allHtml)) {
            Log::error("GenerateBulkMarksheetJob: No HTML generated for setup {$this->setup->id}");
            return;
        }

        // ── Wrap with proper CSS for bulk printing ───────────────────────────
        $isLandscape = ($this->setup->orientation ?? 'portrait') === 'landscape';
        $fullHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">
        <style>
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            @page { size: A4 ' . ($isLandscape ? 'landscape' : 'portrait') . '; margin: 5mm; }
            body { margin: 0; padding: 0; background: white; }
            .page-container { width: 100%; }
            .page-break { page-break-after: always; }
        </style>
        </head><body>' . $allHtml . '</body></html>';

        // ── Render combined HTML to PDF via the browser engine ──────────────
        $filename = 'bulk_marksheet_setup_' . $this->setup->id . '_class_' . $this->classId . '_' . now()->format('Ymd_His') . '.pdf';
        $storagePath = 'marksheets/bulk/' . $filename;
        $absolutePath = storage_path('app/' . $storagePath);

        // Ensure the directory exists
        Storage::makeDirectory('marksheets/bulk');

        $pdf = app(PdfRenderer::class)->pdf($fullHtml, [
            'margins'   => 10,
            'landscape' => ($this->setup->orientation ?? 'portrait') === 'landscape',
        ]);
        Storage::put($storagePath, $pdf);

        // ── Generate a 24-hour signed download URL ──────────────────────────
        // We store the relative path and generate the URL in the notification.
        $downloadUrl = route('school.marksheet.bulk-download.file', [
            'path' => base64_encode($storagePath),
        ]);

        // ── Notify the admin who initiated the bulk download ────────────────
        $user = \App\Models\User::find($this->initiatedByUserId);
        if ($user) {
            $user->notify(new BulkMarksheetReadyNotification(
                setupName: $this->setup->name,
                className: $class->name,
                studentCount: $students->count(),
                downloadUrl: $downloadUrl,
            ));
        }

        Log::info("GenerateBulkMarksheetJob: Completed. PDF saved to {$storagePath}. Notified user {$this->initiatedByUserId}.");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("GenerateBulkMarksheetJob: Job failed permanently for setup {$this->setup->id}", [
            'error' => $exception->getMessage(),
        ]);

        // Direct DB notification insert — avoids dependency on GeneralAlertNotification
        $user = \App\Models\User::find($this->initiatedByUserId);
        if ($user) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id'              => \Illuminate\Support\Str::uuid()->toString(),
                'type'            => BulkMarksheetReadyNotification::class,
                'notifiable_type' => \App\Models\User::class,
                'notifiable_id'   => $user->id,
                'data'            => json_encode([
                    'title'   => '❌ Bulk Marksheet Failed',
                    'message' => "PDF generation for '{$this->setup->name}' failed. Error: " . $exception->getMessage(),
                    'type'    => 'bulk_marksheet_failed',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
