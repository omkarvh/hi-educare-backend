<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Apps\Tools\QuestionPaperGenerator\Services\BookletService;
use App\Apps\Tools\QuestionPaperGenerator\Services\PdfGeneratorService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QPGGeneratorController extends Controller
{
    public function __construct(
        private readonly PdfGeneratorService $pdf,
        private readonly BookletService $booklet,
    ) {}

    public function generate(QpPaper $paper): RedirectResponse
    {
        try {
            $this->pdf->generatePaper($paper);
            $this->pdf->generateAnswerKey($paper);
            return redirect()->route('school.apps.qpg.papers.preview', $paper)
                ->with('success', 'Paper and answer key generated successfully!');
        } catch (\Throwable $e) {
            return back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    public function download(QpPaper $paper, string $type): StreamedResponse|RedirectResponse
    {
        $path = match ($type) {
            'paper'      => $paper->pdf_path,
            'answer_key' => $paper->answer_key_path,
            default      => null,
        };

        if (!$path || !Storage::exists($path)) {
            return back()->with('error', 'File not found. Please generate the paper first.');
        }

        $filename = match ($type) {
            'paper'      => "Paper_{$paper->id}_{$paper->title}.pdf",
            'answer_key' => "AnswerKey_{$paper->id}_{$paper->title}.pdf",
            default      => 'download.pdf',
        };

        return Storage::download($path, $filename);
    }

    /**
     * Generate and download a booklet-imposed PDF.
     *
     * Takes the existing generated paper PDF and rearranges pages
     * into saddle-stitch booklet order (2-up, landscape A4).
     * Print double-sided → fold → staple → book.
     */
    public function downloadBooklet(QpPaper $paper): StreamedResponse|RedirectResponse
    {
        $sourcePath = $paper->pdf_path;

        if (!$sourcePath || !Storage::exists($sourcePath)) {
            return back()->with('error', 'Paper PDF not found. Generate the paper first.');
        }

        try {
            $bookletPath = $this->booklet->generateBooklet($sourcePath);

            $filename = "Booklet_{$paper->id}_{$paper->title}.pdf";
            return Storage::download($bookletPath, $filename);
        } catch (\Throwable $e) {
            return back()->with('error', 'Booklet generation failed: ' . $e->getMessage());
        }
    }
}
