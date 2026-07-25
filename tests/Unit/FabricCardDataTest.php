<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FabricCardData;
use PHPUnit\Framework\TestCase;

/**
 * DB-free. Safe to run standalone:
 *   php artisan test tests/Unit/FabricCardDataTest.php
 * (never run the whole suite against the dev DB — see memory: test-suite DB safety)
 */
class FabricCardDataTest extends TestCase
{
    private function templateJson(): string
    {
        return json_encode([
            'version' => '7.4.0',
            'background' => '#ffffff',
            'objects' => [
                [
                    'type' => 'IText',
                    'text' => '[student_name]',
                    'fontSize' => 12,
                    'data' => ['placeholder' => 'student_name'],
                ],
                [
                    'type' => 'Textbox',
                    'text' => 'Class: [class_section] / Roll [roll_no]',
                ],
                [
                    'type' => 'Image',
                    'src' => 'http://x.test/local-cdn-cache/images/placeholder-avatar.svg#student_photo_url',
                    'data' => ['placeholder' => 'student_photo_url'],
                ],
                [
                    'type' => 'Rect',
                    'fill' => '#eee',
                ],
                [
                    'type' => 'Group',
                    'objects' => [
                        ['type' => 'IText', 'text' => '[admission_no]', 'data' => ['placeholder' => 'admission_no']],
                    ],
                ],
            ],
        ]);
    }

    private function map(): array
    {
        return [
            '[student_name]' => 'Ramanujan Srinivasa Iyengar',
            '[class_section]' => 'X (A)',
            '[roll_no]' => '14',
            '[admission_no]' => 'ADM-9',
            '[student_photo_url]' => 'data:image/jpeg;base64,PHOTO',
        ];
    }

    public function test_text_placeholders_are_substituted(): void
    {
        $doc = FabricCardData::substitute($this->templateJson(), $this->map());

        $this->assertSame('Ramanujan Srinivasa Iyengar', $doc['objects'][0]['text']);
        $this->assertSame('Class: X (A) / Roll 14', $doc['objects'][1]['text']);
    }

    public function test_image_placeholder_src_is_replaced_wholesale(): void
    {
        $doc = FabricCardData::substitute($this->templateJson(), $this->map());

        // The whole stand-in URL (incl. #fragment) is swapped, not str_replaced
        $this->assertSame('data:image/jpeg;base64,PHOTO', $doc['objects'][2]['src']);
    }

    public function test_empty_image_value_becomes_transparent_pixel(): void
    {
        $map = $this->map();
        $map['[student_photo_url]'] = '';

        $doc = FabricCardData::substitute($this->templateJson(), $map);

        $this->assertSame(FabricCardData::TRANSPARENT_PIXEL, $doc['objects'][2]['src']);
    }

    public function test_group_children_are_substituted_recursively(): void
    {
        $doc = FabricCardData::substitute($this->templateJson(), $this->map());

        $this->assertSame('ADM-9', $doc['objects'][4]['objects'][0]['text']);
    }

    public function test_non_placeholder_objects_are_untouched(): void
    {
        $doc = FabricCardData::substitute($this->templateJson(), $this->map());

        $this->assertSame('#eee', $doc['objects'][3]['fill']);
        $this->assertSame('#ffffff', $doc['background']);
    }

    public function test_invalid_or_empty_json_returns_null(): void
    {
        $this->assertNull(FabricCardData::substitute(null, []));
        $this->assertNull(FabricCardData::substitute('', []));
        $this->assertNull(FabricCardData::substitute('{not json', []));
        $this->assertNull(FabricCardData::substitute('{"no_objects":true}', []));
    }

    public function test_map_srcs_applies_callback_recursively(): void
    {
        $doc = FabricCardData::substitute($this->templateJson(), $this->map());
        $doc['objects'][4]['objects'][] = ['type' => 'Image', 'src' => 'http://x.test/qr.png'];

        $mapped = FabricCardData::mapSrcs($doc, fn (string $src) => str_starts_with($src, 'data:') ? $src : 'CONVERTED');

        $this->assertSame('data:image/jpeg;base64,PHOTO', $mapped['objects'][2]['src']);
        $this->assertSame('CONVERTED', $mapped['objects'][4]['objects'][1]['src']);
    }
}
