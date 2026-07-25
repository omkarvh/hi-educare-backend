<?php

declare(strict_types=1);

namespace App\Services\Osm;

use App\Models\OsmAnswerSheet;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;

/**
 * Burns OSM annotations + marks onto the original answer sheet and returns a
 * downloadable "evaluated copy" PDF.
 *
 * Implementation notes (see docs/osm_plan.md §6):
 *  - Uses FPDI to import the original PDF pages (or place the uploaded image) and
 *    stamps annotations on top — no rasterization, works on any host.
 *  - Annotation coordinates are stored as PERCENTAGES of the page, so they map
 *    cleanly onto the PDF page dimensions regardless of the screen they were
 *    drawn on.
 *  - Annotations are drawn with line/rect primitives (not glyphs) because FPDF
 *    core fonts can't render ✓/✗ — this keeps output reliable everywhere.
 *  - A final summary page always lists every question's marks + comments, so the
 *    copy is useful even when positional stamping is sparse or the source PDF
 *    can't be imported (e.g. encrypted).
 */
class EvaluatedPdfGenerator
{
    /** Returns the PDF as a binary string. */
    public function generate(OsmAnswerSheet $sheet): string
    {
        $sheet->loadMissing(['session.questions', 'student', 'assignedEvaluator.user', 'pages.annotations', 'marks']);

        $disk = Storage::disk(AnswerSheetService::DISK);
        $abs = $sheet->file_path ? $disk->path($sheet->file_path) : null;
        $annByPage = $sheet->pages->keyBy('page_number');

        $pdf = new Fpdi('P', 'pt');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetCreator('OSM Digital Evaluation');

        $stamped = false;

        if ($sheet->is_pdf && $abs && is_file($abs)) {
            $stamped = $this->stampPdf($pdf, $abs, $sheet, $annByPage);
        } elseif ($abs && is_file($abs)) {
            $stamped = $this->stampImage($pdf, $abs, $sheet, $annByPage);
        }

        // Summary page (always present).
        $this->summaryPage($pdf, $sheet, $stamped);

        return $pdf->Output('S');
    }

    // ------------------------------------------------------------------

    private function stampPdf(Fpdi $pdf, string $abs, OsmAnswerSheet $sheet, $annByPage): bool
    {
        try {
            $pageCount = $pdf->setSourceFile($abs);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        for ($n = 1; $n <= $pageCount; $n++) {
            $tpl = $pdf->importPage($n);
            $size = $pdf->getTemplateSize($tpl);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($tpl);

            $this->stampAnnotations($pdf, optional($annByPage->get($n))->annotations, $size['width'], $size['height']);
            if ($n === 1) {
                $this->scoreFooter($pdf, $sheet, $size['width'], $size['height']);
            }
        }

        return true;
    }

    private function stampImage(Fpdi $pdf, string $abs, OsmAnswerSheet $sheet, $annByPage): bool
    {
        $info = @getimagesize($abs);
        if (!$info) {
            return false;
        }
        [$w, $h] = $info;

        $pdf->AddPage('P', 'A4');
        $pw = $pdf->GetPageWidth();
        $ph = $pdf->GetPageHeight();
        $ratio = min($pw / $w, $ph / $h);
        $iw = $w * $ratio;
        $ih = $h * $ratio;

        try {
            $pdf->Image($abs, 0, 0, $iw, $ih);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        $this->stampAnnotations($pdf, optional($annByPage->get(1))->annotations, $iw, $ih);
        $this->scoreFooter($pdf, $sheet, $pw, $ph);

        return true;
    }

    /** Draw each annotation on the current page. $W/$H = page dimensions in pt. */
    private function stampAnnotations(Fpdi $pdf, $annotations, float $W, float $H): void
    {
        if (!$annotations) {
            return;
        }

        foreach ($annotations as $a) {
            $d = is_array($a->data) ? $a->data : (array) json_decode($a->data, true);
            $x = (float) ($d['xPct'] ?? 0) * $W;
            $y = (float) ($d['yPct'] ?? 0) * $H;
            $w = (float) ($d['wPct'] ?? 0.02) * $W;
            $h = (float) ($d['hPct'] ?? 0.02) * $H;
            [$r, $g, $b] = $this->hex2rgb($d['color'] ?? null, $a->type);
            $lw = max(1.0, $H * 0.0025);

            $pdf->SetDrawColor($r, $g, $b);
            $pdf->SetLineWidth($lw);

            switch ($a->type) {
                case 'pen':
                    $this->drawPenPath($pdf, $d, $W, $H);
                    break;
                case 'tick':
                    $pdf->Line($x + 0.15 * $w, $y + 0.55 * $h, $x + 0.40 * $w, $y + 0.90 * $h);
                    $pdf->Line($x + 0.40 * $w, $y + 0.90 * $h, $x + 0.95 * $w, $y + 0.10 * $h);
                    break;
                case 'cross':
                    $pdf->Line($x, $y, $x + $w, $y + $h);
                    $pdf->Line($x + $w, $y, $x, $y + $h);
                    break;
                case 'underline':
                    $pdf->Line($x, $y + $h, $x + $w, $y + $h);
                    break;
                case 'circle':
                    $pdf->Rect($x, $y, $w, $h, 'D');
                    break;
                case 'highlight':
                    // Fat translucent-looking band (no alpha in core FPDF → thick line).
                    $pdf->SetLineWidth(max(2.0, $h * 0.6));
                    $pdf->Line($x, $y + $h / 2, $x + $w, $y + $h / 2);
                    break;
                case 'text':
                case 'stamp':
                    $font = max(7.0, min(40.0, (float) ($d['fontPct'] ?? 0.02) * $H));
                    $pdf->SetTextColor($r, $g, $b);
                    $pdf->SetFont('Helvetica', '', $font);
                    $pdf->Text($x, $y + $font, $this->latin1((string) ($d['text'] ?? '')));
                    break;
            }
        }
    }

    /**
     * Draw a freehand pen stroke by joining the endpoint of each stored path
     * command. Coordinates are percentages of the page; we approximate the
     * smooth curve with straight segments (good enough for an evaluated copy).
     */
    private function drawPenPath(Fpdi $pdf, array $d, float $W, float $H): void
    {
        $cmds = $d['path'] ?? [];
        if (!is_array($cmds) || count($cmds) < 2) {
            return;
        }

        $pdf->SetLineWidth(max(1.0, (float) ($d['strokeWidthPct'] ?? 0.004) * $H));

        $prev = null;
        foreach ($cmds as $seg) {
            if (!is_array($seg) || count($seg) < 3) {
                continue;
            }
            // Last numeric pair in the command is the segment endpoint.
            $n = count($seg);
            $x = (float) $seg[$n - 2] * $W;
            $y = (float) $seg[$n - 1] * $H;
            if ($prev !== null) {
                $pdf->Line($prev[0], $prev[1], $x, $y);
            }
            $prev = [$x, $y];
        }
    }

    /** Compact score band at the bottom of the first answer page. */
    private function scoreFooter(Fpdi $pdf, OsmAnswerSheet $sheet, float $W, float $H): void
    {
        $score = $sheet->total_score !== null ? $this->num($sheet->total_score) : '—';
        $max = $this->num($sheet->session->total_marks);
        $who = $sheet->session->anonymous_mode ? ('Code ' . $sheet->code) : ($sheet->student?->full_name ?? '');

        $bandH = 18;
        $pdf->SetFillColor(124, 58, 237); // violet
        $pdf->Rect(0, $H - $bandH, $W, $bandH, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetXY(6, $H - $bandH + 4);
        $pdf->Cell(0, 10, $this->latin1("Score: {$score} / {$max}    {$who}"), 0, 0, 'L');
    }

    private function summaryPage(Fpdi $pdf, OsmAnswerSheet $sheet, bool $stamped): void
    {
        $pdf->AddPage('P', 'A4');
        $pdf->SetTextColor(15, 23, 42);

        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->Cell(0, 22, 'Evaluation Summary', 0, 1, 'L');

        $session = $sheet->session;
        $who = $session->anonymous_mode ? ('Code: ' . $sheet->code) : ($sheet->student?->full_name ?? '—');
        $evaluator = $sheet->assignedEvaluator?->user?->name
            ?? trim(($sheet->assignedEvaluator->first_name ?? '') . ' ' . ($sheet->assignedEvaluator->last_name ?? '')) ?: '—';

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(0, 14, $this->latin1($session->title), 0, 1);
        $pdf->Cell(0, 14, $this->latin1("{$who}    Evaluator: {$evaluator}"), 0, 1);
        $pdf->Ln(6);

        // Marks table.
        $marksByQ = $sheet->marks->keyBy('osm_question_id');
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->Cell(60, 18, 'Q. No.', 1, 0, 'L', true);
        $pdf->Cell(70, 18, 'Awarded', 1, 0, 'C', true);
        $pdf->Cell(70, 18, 'Max', 1, 0, 'C', true);
        $pdf->Cell(0, 18, 'Comment', 1, 1, 'L', true);

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(15, 23, 42);
        foreach ($session->questions as $q) {
            $m = $marksByQ->get($q->id);
            $awarded = ($m && $m->marks_awarded !== null) ? $this->num($m->marks_awarded) : '—';
            $pdf->Cell(60, 16, $this->latin1($q->question_number), 1, 0, 'L');
            $pdf->Cell(70, 16, $awarded, 1, 0, 'C');
            $pdf->Cell(70, 16, $this->num($q->max_marks), 1, 0, 'C');
            $pdf->Cell(0, 16, $this->latin1(\Illuminate\Support\Str::limit((string) ($m->comment ?? ''), 70)), 1, 1, 'L');
        }

        // Total.
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetFillColor(237, 233, 254);
        $pdf->Cell(60, 18, 'Total', 1, 0, 'L', true);
        $pdf->Cell(70, 18, $sheet->total_score !== null ? $this->num($sheet->total_score) : '—', 1, 0, 'C', true);
        $pdf->Cell(70, 18, $this->num($session->total_marks), 1, 0, 'C', true);
        $pdf->Cell(0, 18, '', 1, 1, 'L', true);

        if (!$stamped) {
            $pdf->Ln(10);
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->MultiCell(0, 12, $this->latin1('Note: the original answer-sheet file could not be embedded; marks are summarized above.'));
        }
    }

    // ------------------------------------------------------------------

    private function hex2rgb(?string $hex, string $type): array
    {
        $defaults = [
            'tick' => [22, 163, 74], 'cross' => [225, 29, 72], 'highlight' => [234, 179, 8],
        ];
        if (!$hex || !preg_match('/^#?[0-9a-fA-F]{6}$/', $hex)) {
            return $defaults[$type] ?? [225, 29, 72];
        }
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private function latin1(string $s): string
    {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s) ?: $s;
    }

    private function num(float|int|string|null $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    }
}
