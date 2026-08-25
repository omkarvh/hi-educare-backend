<?php

declare(strict_types=1);

namespace App\Services;

/**
 * How many admit cards go on one sheet, and at what scale.
 *
 * This is real N-up imposition, the same thing a printer driver does: each card
 * keeps its full A4 page canvas and the whole canvas is scaled down to fit its
 * slot. The first attempt instead gave each slot a fixed height and clipped the
 * overflow, which quietly cut the exam schedule off mid-row — a printed admit
 * card missing half its timetable is worse than no feature at all.
 *
 * Numbers come from the A4 content area at 6mm margins: 198 x 285mm portrait,
 * 285 x 198mm landscape.
 *
 * Shared by the browser print wrapper and the queued PDF job so both produce the
 * identical sheet.
 */
class AdmitCardSheetLayout
{
    /** A4 content area at 6mm margins, in mm. */
    public const CANVAS_WIDTH = 198.0;
    public const CANVAS_HEIGHT = 285.0;

    public const ALLOWED = [1, 2, 4];

    /**
     * @return array{perPage:int, columns:int, landscape:bool, scale:float, slotWidth:float, slotHeight:float}
     */
    public static function for(int $perPage): array
    {
        $perPage = in_array($perPage, self::ALLOWED, true) ? $perPage : 1;

        // 2-up puts two portrait cards side by side on a LANDSCAPE sheet, which
        // is what "2 per sheet" means everywhere else in printing. Stacking two
        // portrait A4s on a portrait A4 would halve the height and squash them.
        [$columns, $landscape] = match ($perPage) {
            2 => [2, true],
            4 => [2, false],
            default => [1, false],
        };

        $rows = (int) ceil($perPage / $columns);

        $sheetWidth = $landscape ? self::CANVAS_HEIGHT : self::CANVAS_WIDTH;
        $sheetHeight = $landscape ? self::CANVAS_WIDTH : self::CANVAS_HEIGHT;

        // Uniform scale — never distort a card to make it fit.
        $scale = $perPage === 1 ? 1.0 : min(
            ($sheetWidth / $columns) / self::CANVAS_WIDTH,
            ($sheetHeight / $rows) / self::CANVAS_HEIGHT,
        );

        // Round FIRST, then derive the slot from the rounded value. Deriving the
        // slot from full precision while the CSS transform uses the rounded scale
        // leaves the painted card a hair smaller than its slot — invisible, but it
        // means the numbers in the stylesheet no longer agree with each other.
        $scale = round($scale, 4);

        return [
            'perPage'    => $perPage,
            'columns'    => $columns,
            'landscape'  => $landscape,
            'scale'      => $scale,
            'slotWidth'  => round(self::CANVAS_WIDTH * $scale, 2),
            'slotHeight' => round(self::CANVAS_HEIGHT * $scale, 2),
        ];
    }

    /**
     * The CSS both renderers share, so the browser print and the queued PDF can
     * never drift into producing different sheets.
     */
    public static function css(array $layout): string
    {
        $orientation = $layout['landscape'] ? 'landscape' : 'portrait';
        $canvasWidth = self::CANVAS_WIDTH;
        $canvasHeight = self::CANVAS_HEIGHT;

        return <<<CSS
            @page { size: A4 {$orientation}; margin: 6mm; }
            .slots { display: flex; flex-wrap: wrap; align-items: flex-start; }
            .slot {
                width: {$layout['slotWidth']}mm;
                height: {$layout['slotHeight']}mm;
                box-sizing: border-box;
                page-break-inside: avoid;
                break-inside: avoid;
                /* Required, and it clips nothing visible: `transform` is a paint-time
                   effect, so .card-canvas still occupies its FULL untransformed
                   198x285mm box in layout. Without this the oversized boxes push
                   extra pages — 18 cards at 2-up came out as 10 sheets, not 9.
                   The slot is sized to exactly canvas x scale, so the only thing
                   hidden is the transparent overhang of that layout box. */
                overflow: hidden;
            }
            /* The card keeps a full A4 canvas and the canvas is scaled — so a card
               that is too tall shrinks rather than losing its bottom half. A design
               that overflows a single A4 page at 1-up will still be cut here;
               that is a property of the design, not of the imposition. */
            .card-canvas {
                width: {$canvasWidth}mm;
                min-height: {$canvasHeight}mm;
                transform: scale({$layout['scale']});
                transform-origin: top left;
            }
        CSS;
    }
}
