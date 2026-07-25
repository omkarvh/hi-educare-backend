<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Computes an N-up print layout ("imposition") for fixed-size cards on a paper sheet.
 *
 * All math is done in millimetres so the rendered output is dimensionally
 * accurate when printed through Chrome/Browsershot. Cards are positioned
 * absolutely inside each page; cut-line tick marks are emitted for the
 * page margins so operators know where to cut.
 */
class CardImpositionService
{
    /** Paper sizes as [width_mm, height_mm] in portrait orientation. */
    public const PAPERS = [
        'a4'     => [210.0, 297.0],
        'a3'     => [297.0, 420.0],
        'letter' => [215.9, 279.4],
        'legal'  => [215.9, 355.6],
    ];

    /** Common card sizes as [width_mm, height_mm]. CR80 is the standard PVC ID card. */
    public const CARD_PRESETS = [
        'cr80_portrait'  => [54.0, 85.6],
        'cr80_landscape' => [85.6, 54.0],
        'a7_portrait'    => [74.0, 105.0],
        'a6_portrait'    => [105.0, 148.0],
        'a6_landscape'   => [148.0, 105.0],
        'a5_portrait'    => [148.0, 210.0],
    ];

    public const DEFAULTS = [
        'paper'        => 'a4',
        'orientation'  => 'portrait',
        'margin_mm'    => 10.0,
        'gap_mm'       => 3.0,
        'cut_marks'    => true,
        'align_center' => true,
        'stack_order'  => 'page',   // 'page' (row-major fill) | 'stack' (cut-and-stack sequential piles)
    ];

    /**
     * Resolve the card size in mm from request input + template metadata.
     *
     * Priority: explicit preset/custom from the form > template's stored size > CR80 portrait.
     *
     * @return array{0: float, 1: float} [width_mm, height_mm]
     */
    public function resolveCardSize(?string $sizeKey, ?float $customW, ?float $customH, ?float $templateW, ?float $templateH): array
    {
        if ($sizeKey === 'custom' && $customW > 0 && $customH > 0) {
            return [(float) $customW, (float) $customH];
        }

        if ($sizeKey && isset(self::CARD_PRESETS[$sizeKey])) {
            return self::CARD_PRESETS[$sizeKey];
        }

        // 'template' or anything else falls through to the template's own size
        if ($templateW > 0 && $templateH > 0) {
            return [(float) $templateW, (float) $templateH];
        }

        return self::CARD_PRESETS['cr80_portrait'];
    }

    /**
     * Lay out the given rendered card documents onto pages.
     *
     * When $backDocs is given, output pages alternate front/back for
     * long-edge duplex printing: each back page's columns are MIRRORED so
     * front and back line up when the sheet is flipped. Callers should force
     * align_center for duplex (mirroring assumes a symmetric grid).
     *
     * 'stack_order' => 'stack' reorders cards position-major so that after
     * cutting, each pile of cards is sequential (cut-and-stack).
     *
     * @param  string[]      $docs     Rendered card HTML fragments (one per person)
     * @param  array         $options  paper, orientation, margin_mm, gap_mm, cut_marks, align_center, card_w_mm, card_h_mm, stack_order
     * @param  string[]|null $backDocs Back-side fragments aligned by index with $docs (duplex mode)
     * @return array{
     *     paper_w: float, paper_h: float, card_w: float, card_h: float,
     *     cols: int, rows: int, per_page: int,
     *     cells: array<int, array{x: float, y: float}>,
     *     v_cuts: float[], h_cuts: float[],
     *     cut_marks: bool, margin_mm: float, duplex: bool,
     *     pages: array<int, string[]>
     * }
     */
    public function impose(array $docs, array $options, ?array $backDocs = null): array
    {
        $options = array_merge(self::DEFAULTS, $options);

        [$paperW, $paperH] = self::PAPERS[$options['paper']] ?? self::PAPERS['a4'];
        if ($options['orientation'] === 'landscape') {
            [$paperW, $paperH] = [$paperH, $paperW];
        }

        $margin = max(0.0, (float) $options['margin_mm']);
        $gap    = max(0.0, (float) $options['gap_mm']);
        $cardW  = max(10.0, (float) $options['card_w_mm']);
        $cardH  = max(10.0, (float) $options['card_h_mm']);

        $printW = $paperW - 2 * $margin;
        $printH = $paperH - 2 * $margin;

        // A card larger than the printable area is clamped so at least one fits;
        // the client-side auto-fit scaling shrinks the content into the cell.
        $cardW = min($cardW, $printW);
        $cardH = min($cardH, $printH);

        $cols = max(1, (int) floor(($printW + $gap) / ($cardW + $gap)));
        $rows = max(1, (int) floor(($printH + $gap) / ($cardH + $gap)));

        $usedW = $cols * $cardW + ($cols - 1) * $gap;
        $usedH = $rows * $cardH + ($rows - 1) * $gap;

        $offsetX = $options['align_center'] ? $margin + ($printW - $usedW) / 2 : $margin;
        $offsetY = $options['align_center'] ? $margin + ($printH - $usedH) / 2 : $margin;

        // Cell origin (x, y) for each slot on a page, row-major order.
        $cells = [];
        $vCuts = [];
        $hCuts = [];
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $cells[] = [
                    'x' => round($offsetX + $c * ($cardW + $gap), 2),
                    'y' => round($offsetY + $r * ($cardH + $gap), 2),
                ];
            }
        }

        // Cut-line positions: every card edge, deduplicated.
        for ($c = 0; $c < $cols; $c++) {
            $x = $offsetX + $c * ($cardW + $gap);
            $vCuts[] = round($x, 2);
            $vCuts[] = round($x + $cardW, 2);
        }
        for ($r = 0; $r < $rows; $r++) {
            $y = $offsetY + $r * ($cardH + $gap);
            $hCuts[] = round($y, 2);
            $hCuts[] = round($y + $cardH, 2);
        }

        $perPage = $cols * $rows;
        $stack = ($options['stack_order'] ?? 'page') === 'stack';

        $frontPages = $stack ? self::stackPages($docs, $perPage) : array_chunk($docs, $perPage);

        if ($backDocs !== null) {
            $backDocs = array_pad($backDocs, count($docs), '');
            $backPages = $stack ? self::stackPages($backDocs, $perPage) : array_chunk($backDocs, $perPage);
            $pages = [];
            foreach ($frontPages as $i => $frontPage) {
                $pages[] = $frontPage;
                $pages[] = self::mirrorColumns($backPages[$i] ?? [], $cols);
            }
        } else {
            $pages = $frontPages;
        }

        return [
            'paper'       => isset(self::PAPERS[$options['paper']]) ? $options['paper'] : 'a4',
            'orientation' => $options['orientation'] === 'landscape' ? 'landscape' : 'portrait',
            'paper_w'   => $paperW,
            'paper_h'   => $paperH,
            'card_w'    => $cardW,
            'card_h'    => $cardH,
            'cols'      => $cols,
            'rows'      => $rows,
            'per_page'  => $perPage,
            'cells'     => $cells,
            'v_cuts'    => array_values(array_unique($vCuts)),
            'h_cuts'    => array_values(array_unique($hCuts)),
            'cut_marks' => (bool) $options['cut_marks'],
            'margin_mm' => $margin,
            'duplex'    => $backDocs !== null,
            'pages'     => $pages,
        ];
    }

    /**
     * Position-major ordering: cell k across all pages holds consecutive
     * cards, so after cutting, each position's pile is sequential.
     * Unfilled cells become '' (empty cell) to keep positions aligned.
     *
     * @param  string[] $docs
     * @return array<int, string[]>
     */
    private static function stackPages(array $docs, int $perPage): array
    {
        $count = count($docs);
        $pageCount = max(1, (int) ceil($count / $perPage));
        $pages = [];
        for ($p = 0; $p < $pageCount; $p++) {
            $page = [];
            for ($k = 0; $k < $perPage; $k++) {
                $i = $k * $pageCount + $p;
                $page[$k] = $i < $count ? $docs[$i] : '';
            }
            $pages[] = $page;
        }

        return $pages;
    }

    /**
     * Reverse the column order of a page's cells (row by row) so a duplex
     * back page aligns with its front when the sheet flips on the long edge.
     *
     * @param  string[] $page
     * @return string[]
     */
    private static function mirrorColumns(array $page, int $cols): array
    {
        $out = [];
        $rows = (int) ceil(max(count($page), 1) / $cols);
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $out[$r * $cols + $c] = $page[$r * $cols + ($cols - 1 - $c)] ?? '';
            }
        }

        return $out;
    }
}
