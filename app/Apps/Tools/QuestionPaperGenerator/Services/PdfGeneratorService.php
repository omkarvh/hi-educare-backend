<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PdfGeneratorService
{
    public function generatePaper(QpPaper $paper): string
    {
        $paper->load(['subject', 'schoolClass', 'template', 'sections.paperQuestions.question.options']);
        $school = School::withoutGlobalScopes()->find(Auth::user()->school_id);
        $template = $paper->template;
        $styleType = $template?->style_type ?? 'cbse';
        $viewBase = "apps.tools.question-paper-generator.templates.{$styleType}";

        $data = [
            'paper'      => $paper,
            'sections'   => $paper->sections,
            'template'   => $template?->config ?? $this->defaultConfig(),
            'school'     => $school,
            'schoolLogo' => $this->logoDataUri($school),
            'language'   => $paper->language_mode,
        ];

        $pdf = Pdf::loadView("{$viewBase}.paper", $data)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $dir = "apps/qpg/{$school->id}/papers";
        $filename = "paper_{$paper->id}_" . time() . '.pdf';
        $path = "{$dir}/{$filename}";

        Storage::makeDirectory($dir);
        Storage::put($path, $pdf->output());

        $paper->update(['pdf_path' => $path]);
        return $path;
    }

    public function generateAnswerKey(QpPaper $paper): string
    {
        $paper->load(['subject', 'schoolClass', 'template', 'sections.paperQuestions.question.options']);
        $school = School::withoutGlobalScopes()->find(Auth::user()->school_id);
        $styleType = $paper->template?->style_type ?? 'cbse';
        $viewBase = "apps.tools.question-paper-generator.templates.{$styleType}";

        $data = [
            'paper'      => $paper,
            'sections'   => $paper->sections,
            'template'   => $paper->template?->config ?? $this->defaultConfig(),
            'school'     => $school,
            'schoolLogo' => $this->logoDataUri($school),
            'language'   => $paper->language_mode,
        ];

        $pdf = Pdf::loadView("{$viewBase}.answer_key", $data)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $dir = "apps/qpg/{$school->id}/keys";
        $filename = "key_{$paper->id}_" . time() . '.pdf';
        $path = "{$dir}/{$filename}";

        Storage::makeDirectory($dir);
        Storage::put($path, $pdf->output());

        $paper->update(['answer_key_path' => $path]);
        return $path;
    }

    /**
     * The school logo as a base64 data URI, or null if there's no readable file.
     *
     * DomPDF's chroot refuses to follow the public/storage → storage/app/public
     * symlink, so a plain path renders as a broken image. Embedding the bytes
     * sidesteps every path/chroot/symlink issue.
     */
    private function logoDataUri(?School $school): ?string
    {
        if (!$school || empty($school->logo)) {
            return null;
        }

        foreach ([public_path('storage/' . $school->logo), storage_path('app/public/' . $school->logo)] as $path) {
            if (is_file($path)) {
                $mime = @mime_content_type($path) ?: 'image/png';
                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
            }
        }

        return null;
    }

    private function defaultConfig(): array
    {
        return [
            'cover_page' => ['show' => true, 'logo_position' => 'left', 'show_watermark' => false],
            'typography' => ['font_family' => 'Times New Roman', 'question_font_size' => 11, 'heading_font_size' => 13, 'line_spacing' => 1.5],
            'language'   => ['bilingual_layout' => 'stacked'],
            'sections'   => ['show_marks_breakup_header' => true, 'show_per_section_instructions' => true, 'page_break_between_sections' => false],
            'colors'     => ['header_bg' => '#1a3c5e', 'header_text' => '#ffffff', 'section_divider' => '#1a3c5e', 'body_text' => '#000000'],
        ];
    }
}
