<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CardImpositionService;
use PHPUnit\Framework\TestCase;

/**
 * Duplex (back side) + cut-and-stack ordering math. DB-free — safe standalone:
 *   php artisan test tests/Unit/CardImpositionDuplexTest.php
 * (never run the whole suite against the dev DB — see memory: test-suite DB safety)
 */
class CardImpositionDuplexTest extends TestCase
{
    private function options(array $overrides = []): array
    {
        // A4 portrait + CR80 portrait + 10mm margin + 3mm gap = 3×3 grid
        return array_merge([
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10.0,
            'gap_mm' => 3.0,
            'cut_marks' => true,
            'align_center' => true,
            'card_w_mm' => 54.0,
            'card_h_mm' => 85.6,
        ], $overrides);
    }

    private function docs(string $prefix, int $n): array
    {
        return array_map(fn ($i) => $prefix . $i, range(0, $n - 1));
    }

    public function test_duplex_interleaves_front_and_mirrored_back_pages(): void
    {
        $svc = new CardImpositionService();
        $result = $svc->impose($this->docs('f', 9), $this->options(), $this->docs('b', 9));

        $this->assertTrue($result['duplex']);
        $this->assertCount(2, $result['pages']);
        $this->assertSame(['f0', 'f1', 'f2', 'f3', 'f4', 'f5', 'f6', 'f7', 'f8'], array_values($result['pages'][0]));
        // Back page columns mirrored row by row (3 cols): b2 b1 b0 / b5 b4 b3 / b8 b7 b6
        $this->assertSame(['b2', 'b1', 'b0', 'b5', 'b4', 'b3', 'b8', 'b7', 'b6'], array_values($result['pages'][1]));
    }

    public function test_duplex_pads_partial_pages_with_empty_cells(): void
    {
        $svc = new CardImpositionService();
        $result = $svc->impose($this->docs('f', 4), $this->options(), $this->docs('b', 4));

        $this->assertCount(2, $result['pages']);
        // Front page: f0..f3 then nothing; back page row 1: '' b1 b0? — row-major:
        // fronts row0 = f0 f1 f2, row1 = f3; backs row0 mirrored = b2 b1 b0, row1 = '' '' b3
        $back = array_values($result['pages'][1]);
        $this->assertSame(['b2', 'b1', 'b0'], array_slice($back, 0, 3));
        $this->assertSame('b3', $back[5]);
        $this->assertSame('', $back[3]);
        $this->assertSame('', $back[4]);
    }

    public function test_stack_order_makes_each_position_pile_sequential(): void
    {
        $svc = new CardImpositionService();
        // 20 docs / 9 per page = 3 pages; position k holds docs k*3 + p
        $result = $svc->impose($this->docs('d', 20), $this->options(['stack_order' => 'stack']));

        $this->assertFalse($result['duplex']);
        $this->assertCount(3, $result['pages']);

        // Cell 0 across pages: d0, d1, d2 — a sequential pile after cutting
        $this->assertSame('d0', $result['pages'][0][0]);
        $this->assertSame('d1', $result['pages'][1][0]);
        $this->assertSame('d2', $result['pages'][2][0]);
        // Cell 1 continues: d3, d4, d5
        $this->assertSame('d3', $result['pages'][0][1]);
        $this->assertSame('d4', $result['pages'][1][1]);
        $this->assertSame('d5', $result['pages'][2][1]);
        // 20 docs into 27 cells → last cells empty
        $this->assertSame('', $result['pages'][2][7]);
        $this->assertSame('', $result['pages'][1][7]);
        // d18, d19 occupy position 6 (pages 0 and 1), position 6 page 2 empty
        $this->assertSame('d18', $result['pages'][0][6]);
        $this->assertSame('d19', $result['pages'][1][6]);
        $this->assertSame('', $result['pages'][2][6]);
    }

    public function test_stack_order_combined_with_duplex_keeps_pairs_aligned(): void
    {
        $svc = new CardImpositionService();
        $result = $svc->impose(
            $this->docs('f', 6),
            $this->options(['stack_order' => 'stack']),
            $this->docs('b', 6)
        );

        // 6 docs / 9 per page = 1 page-count → stack degenerates to a single page pair
        $this->assertCount(2, $result['pages']);
        $frontPage = $result['pages'][0];
        $backPage = $result['pages'][1];
        // Whatever position fN got, its mirrored back cell must hold bN
        $cols = $result['cols'];
        foreach ($frontPage as $k => $front) {
            if ($front === '') continue;
            $n = (int) substr($front, 1);
            $r = intdiv($k, $cols);
            $c = $k % $cols;
            $mirroredIndex = $r * $cols + ($cols - 1 - $c);
            $this->assertSame('b' . $n, $backPage[$mirroredIndex]);
        }
    }

    public function test_default_page_order_unchanged(): void
    {
        $svc = new CardImpositionService();
        $result = $svc->impose($this->docs('d', 20), $this->options());

        $this->assertCount(3, $result['pages']);
        $this->assertSame(['d0', 'd1', 'd2', 'd3', 'd4', 'd5', 'd6', 'd7', 'd8'], array_values($result['pages'][0]));
        $this->assertCount(2, $result['pages'][2]); // plain chunking, no padding
    }
}
