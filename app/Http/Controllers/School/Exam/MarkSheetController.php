<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateBulkMarksheetJob;
use App\Models\AcademicSession;
use App\Models\ReportCardSetup;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\MarkSheetService;
use App\Support\AcademicContext;
use App\Traits\HandlesPdfAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Spatie\Browsershot\Browsershot;

/**
 * Handles the generation of student marksheets and report cards.
 */
class MarkSheetController extends Controller
{
    use HandlesPdfAssets;

    /**
     * The session the user is actually working in: the AcademicContext override
     * when one is set (multi-session support), otherwise the `is_current` session.
     */
    private function workingSession(): ?AcademicSession
    {
        return ($sid = AcademicContext::getSessionId())
            ? AcademicSession::find($sid)
            : AcademicSession::where('is_current', true)->first();
    }

    /**
     * Display the marksheet generation form, allowing users to select
     * the report card setup, class, section, and student.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $reportCardSetups = ReportCardSetup::all();
        $classes = SchoolClass::all();
        $students = collect();
        $sections = collect();
        $selectedSetupId = $request->input('report_card_setup_id');
        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        if ($selectedSetupId && $selectedClassId && $selectedSectionId) {
            $currentSession = $this->workingSession();
            if ($currentSession) {
                // The REGISTER of the session being viewed: everyone who sat in this
                // class that year, including those since promoted, graduated or gone.
                // Filtering on enrollment status here is what made last year's class
                // marksheet unprintable — by the time you want it, the whole class has
                // been promoted out of the year it belongs to.
                $enr = Student::ENROLLMENT_ALIAS;

                $students = Student::onRegister($currentSession->id)
                    ->where("{$enr}.school_class_id", $selectedClassId)
                    ->where("{$enr}.section_id", $selectedSectionId)
                    ->orderByRaw('CAST(students.roll_no AS UNSIGNED) ASC')
                    ->get();
            }
        }

        // Check if Node is installed for Browsershot
        $hasNode = $this->isNodeInstalled();

        return view('school.exams.marksheet.index', compact(
            'reportCardSetups',
            'classes',
            'sections',
            'students',
            'selectedSetupId',
            'selectedClassId',
            'selectedSectionId',
            'hasNode'
        ));
    }

    /**
     * Helper to determine if Node.js is available for Browsershot
     */
    private function isNodeInstalled(): bool
    {
        $nodePath = config('browsershot.node_path');

        // First check if the explicitly defined path exists
        if (!empty($nodePath) && file_exists($nodePath)) {
            return true;
        }

        // Fallback: check if node is in the system PATH
        $process = \Symfony\Component\Process\Process::fromShellCommandline('node -v');
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * Generate and display the final, rendered report card HTML.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    // The generate() method for the web preview remains unchanged.
    public function generate(Request $request, MarkSheetService $markSheetService)
    {
        // If accessed via GET without required parameters (e.g. refresh), redirect to selection page
        if ($request->isMethod('get') && (!$request->has('student_id') || !$request->has('report_card_setup_id'))) {
            return redirect()->route('school.marksheet.index')->with('info', 'Please select a student and report card type to generate.');
        }

        $request->validate([
            'student_id' => 'required|exists:students,id',
            'report_card_setup_id' => 'required|exists:report_card_setups,id',
        ]);

        $setup = ReportCardSetup::findOrFail($request->report_card_setup_id);
        $student = Student::findOrFail($request->student_id);

        // All complex logic is now handled by the service
        $content = $markSheetService->generate($setup, $student);

        // Archive the exact HTML trace if requested — mirrors the certificate
        // generator. Stored in generated_documents so it surfaces (and is
        // printable) in Student 360 and the Generated Documents ledger.
        if ($request->input('archive_document') == '1') {
            \App\Models\GeneratedDocument::create([
                'school_id'      => auth()->user()->school_id,
                'student_id'     => $student->id,
                'certificate_id' => null,
                'document_type'  => 'Report Card — ' . $setup->name,
                'html_content'   => $content,
                'generated_by'   => auth()->id(),
                'status'         => 'active',
            ]);
        }

        // Check if Node is installed for PDF generation button
        $hasNode = $this->isNodeInstalled();

        // Pass student and setup to the view for the download button
        return view('school.exams.marksheet.show', compact('content', 'student', 'setup', 'hasNode'));
    }



    public function download(Request $request, MarkSheetService $markSheetService): \Symfony\Component\HttpFoundation\Response
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'report_card_setup_id' => 'required|exists:report_card_setups,id',
        ]);

        $setup = ReportCardSetup::findOrFail($request->report_card_setup_id);
        $student = Student::findOrFail($request->student_id);

        try {
            $content = $markSheetService->generate($setup, $student);

            // Convert image URLs to base64 data URIs for reliable PDF rendering
            $content = $this->convertImagesToBase64($content);

            // Wrap content with proper HTML structure for Browsershot/DomPDF
            $pdfHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">
            <style>
                * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                body { margin: 0; padding: 10px; background: white; }
            </style>
            </head><body>' . $content . '</body></html>';

            // Build filename: class-studentname-admissionno.pdf
            $student->loadMissing('currentSession.schoolClass');
            $className = optional($student->currentSession->schoolClass)->name ?? 'Class';
            $studentFullName = trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? ''));
            if (empty($studentFullName)) {
                $studentFullName = 'Student';
            }
            $studentName = preg_replace('/[^A-Za-z0-9]/', '_', $studentFullName);
            $studentName = preg_replace('/_+/', '_', $studentName);
            $filename = $className . '-' . $studentName . '-' . $student->admission_no . '.pdf';

            // 1. Try Spatie Browsershot (Puppeteer)
            try {
                $pdfRenderer = Browsershot::html($pdfHtml);
                $this->configureBrowsershot($pdfRenderer);
                $pdfRenderer->margins(8, 8, 8, 8)->scale(0.95);

                if (($setup->orientation ?? 'portrait') === 'landscape') {
                    $pdfRenderer->landscape();
                }

                $pdf = $pdfRenderer->pdf();

                return response($pdf)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
            } catch (\Exception $browsershotException) {
                Log::warning('Browsershot PDF generation failed for Marksheet. Falling back to DomPDF. Error: ' . $browsershotException->getMessage());

                // 2. Fallback to Barryvdh DomPDF
                $dompdf = Pdf::loadHTML($pdfHtml)
                    ->setPaper('a4', ($setup->orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait');

                return $dompdf->download($filename);
            }

        } catch (\Exception $e) {
            Log::error('Marksheet PDF generation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to generate PDF. Details: ' . $e->getMessage());
        }
    }

    /**
     * Process HTML content for DomPDF compatibility.
     * Converts unsupported CSS like flexbox, grid, linear-gradient to DomPDF-compatible alternatives.
     */
    private function processPdfContent(string $content): string
    {
        // 1. Replace linear-gradient with solid background colors in CSS
        $content = preg_replace_callback(
            '/background:\s*linear-gradient\s*\([^;]+\);?/i',
            function ($matches) {
                preg_match_all('/#[a-fA-F0-9]{3,6}/i', $matches[0], $colors);
                if (!empty($colors[0])) {
                    return 'background: ' . $colors[0][0] . ';';
                }
                return 'background: #1a5c1a;';
            },
            $content
        );

        // 2. Convert the ENTIRE premium-header div structure to a table
        // Match: <div class="premium-header">...<div class="header-logo-section">...<img>...</div>...<div class="header-text-section">...content...</div>...</div>
        $content = preg_replace_callback(
            '/<div class="premium-header">.*?<div class="header-logo-section">\s*<img[^>]+src="([^"]+)"[^>]*>.*?<\/div>\s*<div class="header-text-section">(.*?)<\/div>\s*<\/div>/s',
            function ($matches) {
                $logoSrc = $matches[1];
                $textContent = $matches[2];

                return '<div class="premium-header" style="background: #1a5c1a; padding: 0;">
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #1a5c1a;">
                        <tr>
                            <td width="100" style="padding: 10px; vertical-align: middle;">
                                <img src="' . $logoSrc . '" style="height: 70px; border-radius: 8px; border: 2px solid rgba(255,255,255,0.3);">
                            </td>
                            <td style="text-align: center; vertical-align: middle; color: white; padding: 10px;">
                                ' . $textContent . '
                            </td>
                        </tr>
                    </table>
                </div>';
            },
            $content
        );

        // 3. Inject PDF-compatible CSS overrides
        $pdfCssOverrides = '
        <style type="text/css">
            /* DomPDF Compatibility Overrides */
            .premium-header { background: #1a5c1a !important; color: white !important; }
            .premium-header::before { display: none !important; }
            .header-text-section h1 { color: white !important; font-size: 28px !important; margin: 0 !important; }
            .header-affiliation { color: white !important; font-size: 11px !important; }
            .header-address { color: white !important; font-size: 13px !important; }
            
            /* Grid to block conversion */
            .student-info-grid { display: block !important; }
            .student-info-grid > div { display: inline-block !important; width: 48% !important; vertical-align: top !important; }
            .info-row { display: block !important; margin-bottom: 4px !important; }
            .info-label { display: inline-block !important; width: 100px !important; }
            .info-val { display: inline-block !important; }
            
            /* Flexbox to inline-block */
            .side-by-side { display: block !important; }
            .side-block { display: inline-block !important; width: 48% !important; vertical-align: top !important; }
            .signatures { display: block !important; text-align: center !important; margin-top: 30px !important; }
            .sig-box { display: inline-block !important; width: 28% !important; vertical-align: top !important; margin: 0 8px !important; }
            
            /* Hide watermark - DomPDF doesnt support position:absolute well */
            .watermark-layer { display: none !important; }
            
            /* Container styling */
            .compact-container { max-width: 100% !important; border: 4px solid #165402 !important; }
        </style>';

        // Insert the CSS overrides after the first </style> tag
        if (preg_match('/<\/style>/i', $content)) {
            $content = preg_replace('/<\/style>/i', '</style>' . $pdfCssOverrides, $content, 1);
        } else {
            $content = $pdfCssOverrides . $content;
        }

        return $content;
    }

    /**
     * NEW: Bulk download - generates all students' report cards in a single PDF.
     */
    public function bulkDownload(Request $request, MarkSheetService $markSheetService)
    {
        $request->validate([
            'report_card_setup_id' => 'required|exists:report_card_setups,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
        ]);

        $setup = ReportCardSetup::findOrFail($request->report_card_setup_id);
        $currentSession = $this->workingSession();

        if (!$currentSession) {
            return back()->with('error', 'No active academic session found.');
        }

        // Everyone on that class's register for the session being viewed — see index().
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister($currentSession->id)
            ->where("{$enr}.school_class_id", $request->class_id)
            ->where("{$enr}.section_id", $request->section_id)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED) ASC')
            ->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'No students found for the selected criteria.');
        }

        try {
            // Allow extra time for large classes
            set_time_limit(300);

            // Generate combined HTML with page breaks
            $isLandscape = ($setup->orientation ?? 'portrait') === 'landscape';
            $combinedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
                * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                @page { size: A4 ' . ($isLandscape ? 'landscape' : 'portrait') . '; margin: 8mm; }
                body { margin: 0; padding: 0; }
                .page-break { page-break-after: always; }
                .page-break:last-child { page-break-after: avoid; }
                .compact-container {
                    max-width: 194mm !important;
                    margin: 0 auto !important;
                    border: 4px solid #165402 !important;
                }
            </style></head><body>';

            foreach ($students as $student) {
                $content = $markSheetService->generate($setup, $student);
                $content = $this->convertImagesToBase64($content);
                $content = $this->processPdfContent($content);
                $combinedHtml .= '<div class="page-break">' . $content . '</div>';
            }

            $combinedHtml .= '</body></html>';

            // Get class and section names for filename
            $class = SchoolClass::find($request->class_id);
            $section = Section::find($request->section_id);
            $filename = 'Report-Cards-' . $class->name . '-' . $section->name . '-' . now()->format('Y-m-d') . '.pdf';

            // Use DomPDF for fast bulk generation
            $pdf = Pdf::loadHTML($combinedHtml)->setPaper('a4', $isLandscape ? 'landscape' : 'portrait');
            return $pdf->stream($filename);
        } catch (\Exception $e) {
            Log::error('Bulk marksheet download failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to generate bulk PDF. The class may be too large, try a smaller section.');
        }
    }
    /**
     * POST /school/marksheet/bulk-download-queued
     *
     * Non-blocking bulk download: dispatches a background job that:
     *   1. Generates each student's marksheet via Browsershot
     *   2. Merges all PDFs into one file in storage
     *   3. Sends a notification to the current user with a download link
     *
     * This replaces the synchronous bulkDownload() that used DomPDF with
     * set_time_limit(300) — a fragile workaround prone to gateway timeouts.
     */
    public function bulkDownloadQueued(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_card_setup_id' => 'required|exists:report_card_setups,id',
            'class_id'             => 'required|exists:school_classes,id',
            'section_id'           => 'required|exists:sections,id',
        ]);

        $setup  = ReportCardSetup::with('exams')->findOrFail($validated['report_card_setup_id']);
        $classId = (int) $validated['class_id'];

        $session = $this->workingSession();

        if (! $session) {
            return back()->with('error', 'No active academic session found.');
        }

        // Hand the job the session the user is actually looking at. It runs on the
        // queue, outside the request, where the pin is invisible.
        GenerateBulkMarksheetJob::dispatch(
            $setup,
            $classId,
            (int) $validated['section_id'],
            Auth::id(),
            $session->id,
        );

        return back()->with(
            'success',
            '✅ Bulk marksheet generation has started in the background. You will receive a notification with the download link when it is ready (usually within 2-5 minutes for a full class).',
        );
    }

    /**
     * GET /school/marksheet/bulk-download-file?path={base64_path}
     *
     * Serves a stored bulk marksheet PDF to the admin.
     * Called from the notification link sent by GenerateBulkMarksheetJob.
     *
     * Security: validates that the resolved path is inside the
     * marksheets/bulk/ directory to prevent path traversal attacks.
     */
    public function downloadBulkFile(Request $request)
    {
        $encoded = $request->query('path');
        if (!$encoded) {
            abort(400, 'Missing file path.');
        }

        $relativePath = base64_decode($encoded, strict: true);
        if ($relativePath === false) {
            abort(400, 'Invalid file path encoding.');
        }

        // ── Path traversal protection ────────────────────────────────────────
        $allowedPrefix = 'marksheets/bulk/';
        if (!str_starts_with($relativePath, $allowedPrefix)) {
            abort(403, 'Access denied.');
        }

        // Disallow directory traversal
        if (str_contains($relativePath, '..')) {
            abort(403, 'Access denied.');
        }

        $absolutePath = \Illuminate\Support\Facades\Storage::disk('local')->path($relativePath);

        if (!file_exists($absolutePath)) {
            abort(404, 'The bulk marksheet PDF was not found. It may have been deleted after 24 hours.');
        }

        return response()->download($absolutePath, basename($absolutePath), [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
