<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;

/**
 * Booklet imposition service.
 *
 * Takes a standard portrait-A4 PDF and rearranges pages into
 * saddle-stitch booklet order on landscape-A4 sheets.
 *
 * When printed double-sided (flip on short edge) and folded,
 * the pages appear in correct reading order.
 */
class BookletService
{
    /**
     * Generate a booklet-imposed PDF from an existing PDF.
     *
     * @param string $sourcePath  Storage path of the source PDF
     * @return string             Storage path of the generated booklet PDF
     */
    public function generateBooklet(string $sourcePath): string
    {
        $absoluteSource = Storage::path($sourcePath);

        if (!file_exists($absoluteSource)) {
            throw new \RuntimeException("Source PDF not found: {$sourcePath}");
        }

        $fpdi = new Fpdi();
        $pageCount = $fpdi->setSourceFile($absoluteSource);

        // Pad to nearest multiple of 4 (required for saddle-stitch)
        $totalPages = (int) ceil($pageCount / 4) * 4;

        // Build imposition pairs: [leftPage, rightPage] per sheet side
        $pairs = $this->buildBookletPairs($totalPages);

        // Get source page dimensions (assume all pages same size)
        $tplFirst = $fpdi->importPage(1);
        $sourceSize = $fpdi->getTemplateSize($tplFirst);

        // Landscape A4: 297mm × 210mm — each half is 148.5mm × 210mm
        $sheetWidth = 297.0;
        $sheetHeight = 210.0;
        $halfWidth = $sheetWidth / 2;

        foreach ($pairs as [$leftPage, $rightPage]) {
            $fpdi->AddPage('L', [$sheetWidth, $sheetHeight]);

            // Place LEFT page (scaled to fit left half)
            if ($leftPage >= 1 && $leftPage <= $pageCount) {
                $tpl = $fpdi->importPage($leftPage);
                $fpdi->useTemplate($tpl, 0, 0, $halfWidth, $sheetHeight);
            }

            // Place RIGHT page (scaled to fit right half)
            if ($rightPage >= 1 && $rightPage <= $pageCount) {
                $tpl = $fpdi->importPage($rightPage);
                $fpdi->useTemplate($tpl, $halfWidth, 0, $halfWidth, $sheetHeight);
            }
        }

        // Save booklet PDF alongside the source
        $dir = dirname($sourcePath);
        $basename = pathinfo($sourcePath, PATHINFO_FILENAME);
        $bookletPath = "{$dir}/{$basename}_booklet.pdf";

        Storage::put($bookletPath, $fpdi->Output('S'));

        return $bookletPath;
    }

    /**
     * Build saddle-stitch booklet page pairs.
     *
     * For an 8-page booklet:
     *   Sheet 1 Front: [8, 1]  ← left=last, right=first
     *   Sheet 1 Back:  [2, 7]  ← left=second, right=second-to-last
     *   Sheet 2 Front: [6, 3]
     *   Sheet 2 Back:  [4, 5]
     *
     * @param int $totalPages Must be a multiple of 4
     * @return array<array{int, int}> Array of [leftPage, rightPage] pairs
     */
    private function buildBookletPairs(int $totalPages): array
    {
        $pairs = [];
        $left = 1;
        $right = $totalPages;

        while ($left < $right) {
            // Front of sheet: [right, left]
            $pairs[] = [$right, $left];
            // Back of sheet: [left+1, right-1]
            $pairs[] = [$left + 1, $right - 1];

            $left += 2;
            $right -= 2;
        }

        return $pairs;
    }
}
