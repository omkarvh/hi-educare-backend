<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CardImpositionService;
use PHPUnit\Framework\TestCase;

class CardImpositionServiceTest extends TestCase
{
    private CardImpositionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CardImpositionService();
    }

    public function test_cr80_portrait_cards_tile_nine_up_on_a4(): void
    {
        $result = $this->service->impose(array_fill(0, 20, '<div>card</div>'), [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10,
            'gap_mm' => 3,
            'card_w_mm' => 54,
            'card_h_mm' => 85.6,
        ]);

        $this->assertSame(3, $result['cols']);
        $this->assertSame(3, $result['rows']);
        $this->assertSame(9, $result['per_page']);
        $this->assertCount(3, $result['pages']); // 9 + 9 + 2
        $this->assertCount(2, $result['pages'][2]);
        $this->assertSame(210.0, $result['paper_w']);
        $this->assertSame(297.0, $result['paper_h']);
    }

    public function test_align_center_centers_the_grid_horizontally(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10,
            'gap_mm' => 3,
            'align_center' => true,
            'card_w_mm' => 54,
            'card_h_mm' => 85.6,
        ]);

        // Used width: 3*54 + 2*3 = 168 → offset = (210 - 168) / 2 = 21
        $this->assertSame(21.0, $result['cells'][0]['x']);
    }

    public function test_align_left_starts_at_margin(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10,
            'gap_mm' => 3,
            'align_center' => false,
            'card_w_mm' => 54,
            'card_h_mm' => 85.6,
        ]);

        $this->assertSame(10.0, $result['cells'][0]['x']);
    }

    public function test_landscape_orientation_swaps_paper_dimensions(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'a4',
            'orientation' => 'landscape',
            'card_w_mm' => 85.6,
            'card_h_mm' => 54,
        ]);

        $this->assertSame(297.0, $result['paper_w']);
        $this->assertSame(210.0, $result['paper_h']);
        $this->assertSame('landscape', $result['orientation']);
    }

    public function test_oversized_card_is_clamped_so_one_still_fits(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10,
            'card_w_mm' => 400,
            'card_h_mm' => 500,
        ]);

        $this->assertSame(1, $result['per_page']);
        $this->assertLessThanOrEqual(190.0, $result['card_w']);
        $this->assertLessThanOrEqual(277.0, $result['card_h']);
    }

    public function test_unknown_paper_falls_back_to_a4(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'bogus',
            'card_w_mm' => 54,
            'card_h_mm' => 85.6,
        ]);

        $this->assertSame('a4', $result['paper']);
        $this->assertSame(210.0, $result['paper_w']);
    }

    public function test_cut_line_positions_cover_every_card_edge(): void
    {
        $result = $this->service->impose(array_fill(0, 9, '<div/>'), [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 10,
            'gap_mm' => 3,
            'align_center' => false,
            'card_w_mm' => 54,
            'card_h_mm' => 85.6,
        ]);

        // 3 columns → 6 distinct vertical edges (no shared edges with a gap)
        $this->assertCount(6, $result['v_cuts']);
        $this->assertContains(10.0, $result['v_cuts']);   // first card left edge
        $this->assertContains(64.0, $result['v_cuts']);   // first card right edge
        $this->assertCount(6, $result['h_cuts']);
    }

    public function test_resolve_card_size_priority(): void
    {
        // Custom beats everything
        $this->assertSame([60.0, 90.0], $this->service->resolveCardSize('custom', 60.0, 90.0, 100.0, 100.0));
        // Preset beats template
        $this->assertSame([85.6, 54.0], $this->service->resolveCardSize('cr80_landscape', null, null, 100.0, 100.0));
        // Template size used when form says 'template'
        $this->assertSame([100.0, 140.0], $this->service->resolveCardSize('template', null, null, 100.0, 140.0));
        // Fallback default is CR80 portrait
        $this->assertSame([54.0, 85.6], $this->service->resolveCardSize(null, null, null, null, null));
        // Custom selected but values missing → fall through to template
        $this->assertSame([100.0, 140.0], $this->service->resolveCardSize('custom', null, null, 100.0, 140.0));
    }

    public function test_zero_gap_packs_cards_edge_to_edge(): void
    {
        $result = $this->service->impose(['<div/>'], [
            'paper' => 'a4',
            'orientation' => 'portrait',
            'margin_mm' => 5,
            'gap_mm' => 0,
            'align_center' => false,
            'card_w_mm' => 50,
            'card_h_mm' => 50,
        ]);

        $this->assertSame(4, $result['cols']); // floor(200 / 50)
        $this->assertSame(5, $result['rows']); // floor(287 / 50)
        // Shared edges are deduplicated in the cut list: 4 cols → 5 lines
        $this->assertCount(5, $result['v_cuts']);
    }
}
