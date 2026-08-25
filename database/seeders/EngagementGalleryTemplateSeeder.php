<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ReadyTemplate;
use App\Services\FabricCardData;
use App\Traits\HandlesPdfAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Engagement & Creatives gallery (Tier 1, Phase 1): polished fabric-JSON designs
 * for birthday cards and festival banners that open in the shared Canvas
 * Designer when picked. Same pattern/engine as CanvasDesignerTemplateSeeder,
 * but for the engagement categories (birthday_card, festival_banner).
 *
 * Thumbnails are rendered headlessly through the PDF engine from a SAMPLE-substituted
 * copy of the design (so the gallery shows "Aarav Kapoor" / "Diwali" rather than
 * the raw [tags]); the stored content_json keeps the tags for real rendering.
 *
 * Idempotent: rows are keyed by name (updateOrCreate); thumbnails re-render each
 * run. If no browser is available the rows still seed without thumbnails.
 */
class EngagementGalleryTemplateSeeder extends Seeder
{
    use HandlesPdfAssets;

    /** Sample values used ONLY for the gallery thumbnail (not stored). */
    private const SAMPLE = [
        '[student_name]'  => 'Aarav Kapoor',
        '[first_name]'    => 'Aarav',
        '[class_section]' => 'Grade 3 · B',
        '[age]'           => '9',
        '[dob]'           => '14 Aug 2016',
        '[school_name]'   => 'Green Valley School',
        '[current_date]'  => '03 Aug 2026',
        '[festival_name]' => 'Diwali',
        '[year]'          => '2026',
        '[greeting_line]' => 'Wishing your family light & joy',
    ];

    public function run(): void
    {
        foreach ($this->designs() as $design) {
            $json = json_encode([
                'version'    => '7.4.0',
                'background' => $design['background'] ?? '#ffffff',
                'objects'    => $design['objects'],
            ]);

            $row = ReadyTemplate::updateOrCreate(
                ['name' => $design['name']],
                [
                    'category'       => $design['category'],
                    'content'        => '<div style="font-family:Arial;padding:20px;color:#4b5563;text-align:center;">Engagement design — open it to customise visually.</div>',
                    'content_json'   => $json,
                    'card_width_mm'  => $design['card_w_mm'],
                    'card_height_mm' => $design['card_h_mm'],
                ]
            );

            try {
                $path = $this->renderThumbnail($design, $json);
                if ($path) {
                    if ($row->thumbnail_path && $row->thumbnail_path !== $path) {
                        Storage::disk('public')->delete($row->thumbnail_path);
                    }
                    $row->update(['thumbnail_path' => $path]);
                }
                $this->command?->info('Seeded: ' . $design['name'] . ($path ? ' (thumbnail ok)' : ' (no thumbnail)'));
            } catch (\Throwable $e) {
                Log::warning('EngagementGalleryTemplateSeeder: thumbnail failed for "' . $design['name'] . '": ' . $e->getMessage());
                $this->command?->warn('Thumbnail failed for ' . $design['name'] . ' — row seeded without it.');
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Thumbnail rendering (element screenshot of a fabric StaticCanvas)
    // ─────────────────────────────────────────────────────────────────────

    private function renderThumbnail(array $design, string $json): ?string
    {
        $mult = 2;
        $wPx = (int) round($design['card_w_mm'] * 96 / 25.4);
        $hPx = (int) round($design['card_h_mm'] * 96 / 25.4);

        // Substitute sample text values so the gallery preview looks real.
        $doc = FabricCardData::substitute($json, self::SAMPLE) ?? ['objects' => $design['objects']];

        // Inline stand-in SVGs (and any local src) as base64 — headless Chrome,
        // no origin. Strip the "#tag" suffix the designer stores on image srcs.
        $doc = FabricCardData::mapSrcs($doc, function (string $src) {
            $clean = preg_replace('/#.*$/', '', $src);
            return $this->urlToBase64($clean) ?: $src;
        });
        $doc['version'] = '7.4.0';
        $doc['background'] = $design['background'] ?? '#ffffff';

        $docJson = json_encode($doc);
        $lib = file_get_contents(public_path('local-cdn-cache/cdn-jsdelivr-net-fabric.min.js'));
        $slotW = $wPx * $mult;
        $slotH = $hPx * $mult;

        $html = <<<HTML
<!doctype html>
<html><head><meta charset="utf-8"><style>body{margin:0;background:#fff}#slot{width:{$slotW}px;height:{$slotH}px}</style></head>
<body><div id="slot"></div>
<script>{$lib}</script>
<script>
(function () {
    var doc = {$docJson};
    var el = document.createElement('canvas');
    document.getElementById('slot').appendChild(el);
    var c = new fabric.StaticCanvas(el, { width: {$slotW}, height: {$slotH}, renderOnAddRemove: false });
    c.setZoom({$mult});
    c.loadFromJSON(doc)
        .then(function () { c.renderAll(); })
        .catch(function (e) { console.error(e); })
        .finally(function () { window.__done = true; });
})();
</script>
</body></html>
HTML;

        // The clip is taken from #slot's BORDER box, matching what Browsershot's
        // select() used to capture. All srcs are already base64, so the page
        // needs no network.
        $png = app(\App\Services\Pdf\PdfRenderer::class)->image($html, [
            'viewport'        => [$slotW + 16, $slotH + 16],
            'selector'        => '#slot',
            'waitForFunction' => 'window.__done === true',
            'imageType'       => 'png',
        ]);

        if (strlen($png) < 100) {
            return null;
        }

        $path = 'template-thumbnails/engagement-' . Str::slug($design['name']) . '.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Fabric object builders (fabric v7 defaults to CENTER origin — every
    // builder declares origins explicitly so coordinates mean what they say).
    // ─────────────────────────────────────────────────────────────────────

    private static function txt(string $text, float $x, float $y, array $o = []): array
    {
        return array_merge([
            'type' => 'IText', 'left' => $x, 'top' => $y, 'text' => $text,
            'originX' => 'left', 'originY' => 'top',
            'fontSize' => 14, 'fontFamily' => 'Arial', 'fill' => '#1f2937',
        ], $o);
    }

    private static function ctxt(string $text, float $cx, float $y, array $o = []): array
    {
        return self::txt($text, $cx, $y, array_merge(['originX' => 'center'], $o));
    }

    private static function field(string $tag, float $x, float $y, array $o = []): array
    {
        return array_merge(self::txt('[' . $tag . ']', $x, $y, $o), ['data' => ['placeholder' => $tag]]);
    }

    private static function cfield(string $tag, float $cx, float $y, array $o = []): array
    {
        return self::field($tag, $cx, $y, array_merge(['originX' => 'center'], $o));
    }

    private static function img(string $tag, string $standin, float $x, float $y, float $w, ?float $h = null): array
    {
        $h = $h ?? $w;

        return [
            'type' => 'Image', 'left' => $x, 'top' => $y,
            'originX' => 'left', 'originY' => 'top',
            'width' => 100, 'height' => 100,
            'scaleX' => $w / 100, 'scaleY' => $h / 100,
            'src' => '/local-cdn-cache/images/placeholder-' . $standin . '.svg#' . $tag,
            'data' => ['placeholder' => $tag],
        ];
    }

    private static function rect(float $x, float $y, float $w, float $h, string $fill, array $o = []): array
    {
        return array_merge([
            'type' => 'Rect', 'left' => $x, 'top' => $y, 'width' => $w, 'height' => $h, 'fill' => $fill,
            'originX' => 'left', 'originY' => 'top',
        ], $o);
    }

    private static function circle(float $x, float $y, float $r, string $fill, array $o = []): array
    {
        return array_merge([
            'type' => 'Circle', 'left' => $x, 'top' => $y, 'radius' => $r, 'fill' => $fill,
            'originX' => 'left', 'originY' => 'top',
        ], $o);
    }

    // ─────────────────────────────────────────────────────────────────────
    // The designs
    // ─────────────────────────────────────────────────────────────────────

    /** Birthday card canvas (105 × 148 mm portrait) in design px @96dpi. */
    private const BW = 396.85;
    private const BH = 559.37;

    /** Festival banner canvas (190 × 100 mm landscape) in design px @96dpi. */
    private const FW = 718.11;
    private const FH = 377.95;

    private function designs(): array
    {
        return array_merge($this->birthdayDesigns(), $this->festivalDesigns());
    }

    private function birthdayDesigns(): array
    {
        $W = self::BW;
        $H = self::BH;
        $cx = $W / 2;                       // 198.4
        $photoW = 132;
        $photoX = $cx - $photoW / 2;        // centered photo left

        $card = fn (string $name, array $objects, string $bg) => [
            'name' => $name, 'category' => 'birthday_card',
            'card_w_mm' => 105, 'card_h_mm' => 148, 'background' => $bg, 'objects' => $objects,
        ];

        $footer = fn (string $band, string $fg = '#ffffff') => [
            self::rect(0, $H - 54, $W, 54, $band),
            self::img('school_logo_url', 'logo', 20, $H - 44, 34),
            self::field('school_name', 64, $H - 38, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => $fg]),
        ];

        return [
            // 1 ─ Confetti Cream ───────────────────────────────────────────
            $card('Confetti Cream (Birthday)', array_merge(
                [
                    self::circle(40, 40, 10, '#f472b6'),
                    self::circle(330, 60, 8, '#60a5fa'),
                    self::circle(300, 30, 12, '#fbbf24'),
                    self::circle(70, 90, 7, '#34d399'),
                    self::ctxt('HAPPY BIRTHDAY', $cx, 40, ['fontSize' => 30, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#db2777']),
                    self::ctxt('to our shining star', $cx, 82, ['fontSize' => 14, 'fill' => '#9333ea']),
                    self::circle($photoX - 8, 112, 74, '#fbcfe8'),
                    self::img('student_photo_url', 'avatar', $photoX, 120, $photoW, $photoW),
                    self::cfield('student_name', $cx, 270, ['fontSize' => 26, 'fontWeight' => 'bold', 'fill' => '#7e22ce']),
                    self::ctxt('is turning', $cx, 310, ['fontSize' => 13, 'fill' => '#6b7280']),
                    self::cfield('age', $cx, 326, ['fontSize' => 52, 'fontWeight' => 'bold', 'fill' => '#db2777']),
                    self::ctxt('years today!', $cx, 392, ['fontSize' => 13, 'fill' => '#6b7280']),
                ],
                $footer('#7e22ce')
            ), '#fffbeb'),

            // 2 ─ Balloon Blue ─────────────────────────────────────────────
            $card('Balloon Blue (Birthday)', array_merge(
                [
                    self::circle(36, 30, 16, '#93c5fd'),
                    self::circle(320, 34, 14, '#38bdf8'),
                    self::circle(360, 90, 10, '#a5b4fc'),
                    self::ctxt('Happy Birthday!', $cx, 46, ['fontSize' => 30, 'fontWeight' => 'bold', 'fill' => '#1d4ed8']),
                    self::rect($photoX - 6, 104, $photoW + 12, $photoW + 12, '#ffffff', ['rx' => 16, 'ry' => 16, 'stroke' => '#3b82f6', 'strokeWidth' => 4]),
                    self::img('student_photo_url', 'avatar', $photoX, 110, $photoW, $photoW),
                    self::cfield('student_name', $cx, 268, ['fontSize' => 25, 'fontWeight' => 'bold', 'fill' => '#1e3a8a']),
                    self::cfield('class_section', $cx, 304, ['fontSize' => 14, 'fontWeight' => 'bold', 'fill' => '#3b82f6']),
                    self::ctxt('Wishing you a fantastic year ahead', $cx, 344, ['fontSize' => 12, 'fill' => '#475569']),
                    self::cfield('age', $cx, 378, ['fontSize' => 40, 'fontWeight' => 'bold', 'fill' => '#0ea5e9']),
                    self::ctxt('years young', $cx, 428, ['fontSize' => 12, 'fill' => '#64748b']),
                ],
                $footer('#1d4ed8')
            ), '#eff6ff'),

            // 3 ─ Golden Elegant ───────────────────────────────────────────
            $card('Golden Elegant (Birthday)', array_merge(
                [
                    self::rect(10, 10, $W - 20, $H - 20, 'transparent', ['stroke' => '#d97706', 'strokeWidth' => 2, 'rx' => 12, 'ry' => 12]),
                    self::rect(18, 18, $W - 36, $H - 36, 'transparent', ['stroke' => '#f3d28f', 'strokeWidth' => 1, 'rx' => 10, 'ry' => 10]),
                    self::ctxt('Happy Birthday', $cx, 44, ['fontSize' => 30, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#92400e']),
                    self::ctxt('WITH WARM WISHES', $cx, 86, ['fontSize' => 10, 'charSpacing' => 300, 'fill' => '#b45309']),
                    self::circle($photoX - 6, 120, 72, '#d97706'),
                    self::img('student_photo_url', 'avatar', $photoX, 126, $photoW, $photoW),
                    self::cfield('student_name', $cx, 280, ['fontSize' => 25, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#78350f']),
                    self::cfield('class_section', $cx, 316, ['fontSize' => 13, 'fill' => '#92400e']),
                    self::ctxt('May this year bring you success and joy', $cx, 356, ['fontSize' => 11, 'fill' => '#92400e']),
                ],
                $footer('#92400e')
            ), '#fffdf5'),

            // 4 ─ Pastel Kids ──────────────────────────────────────────────
            $card('Pastel Kids (Birthday)', array_merge(
                [
                    self::circle(-20, -20, 60, '#bbf7d0'),
                    self::circle(330, -24, 54, '#fde68a'),
                    self::circle(340, 470, 70, '#a5f3fc'),
                    self::ctxt('HAPPY BIRTHDAY', $cx, 54, ['fontSize' => 26, 'fontWeight' => 'bold', 'fontFamily' => 'Trebuchet MS', 'fill' => '#0d9488']),
                    self::rect($photoX - 6, 110, $photoW + 12, $photoW + 12, '#5eead4', ['rx' => 20, 'ry' => 20]),
                    self::img('student_photo_url', 'avatar', $photoX, 116, $photoW, $photoW),
                    self::cfield('student_name', $cx, 272, ['fontSize' => 25, 'fontWeight' => 'bold', 'fontFamily' => 'Trebuchet MS', 'fill' => '#0f766e']),
                    self::rect($cx - 70, 312, 140, 30, '#f59e0b', ['rx' => 15, 'ry' => 15]),
                    self::ctxt('Turning [age]!', $cx, 318, ['fontSize' => 15, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    self::ctxt('Have a super fun day!', $cx, 366, ['fontSize' => 12, 'fill' => '#0f766e']),
                ],
                $footer('#0d9488')
            ), '#f0fdf4'),

            // 5 ─ Bold Party (dark) ────────────────────────────────────────
            $card('Bold Party (Birthday)', array_merge(
                [
                    self::circle(40, 46, 9, '#f472b6'),
                    self::circle(340, 40, 11, '#facc15'),
                    self::circle(300, 84, 7, '#22d3ee'),
                    self::circle(70, 96, 8, '#4ade80'),
                    self::ctxt('HAPPY', $cx, 40, ['fontSize' => 40, 'fontWeight' => 'bold', 'fill' => '#facc15']),
                    self::ctxt('BIRTHDAY', $cx, 84, ['fontSize' => 34, 'fontWeight' => 'bold', 'fill' => '#f472b6']),
                    self::rect($photoX - 6, 140, $photoW + 12, $photoW + 12, '#facc15'),
                    self::img('student_photo_url', 'avatar', $photoX, 146, $photoW, $photoW),
                    self::cfield('student_name', $cx, 300, ['fontSize' => 25, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    self::cfield('class_section', $cx, 336, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#facc15']),
                    self::ctxt('Let the celebrations begin!', $cx, 372, ['fontSize' => 12, 'fill' => '#cbd5e1']),
                ],
                $footer('#facc15', '#0f172a')
            ), '#0f172a'),

            // 6 ─ Rose Minimal ─────────────────────────────────────────────
            $card('Rose Minimal (Birthday)', array_merge(
                [
                    self::rect(0, 0, $W, 8, '#e11d48'),
                    self::ctxt('Happy Birthday', $cx, 48, ['fontSize' => 30, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#9f1239']),
                    self::rect($cx - 40, 92, 80, 2, '#fecdd3'),
                    self::circle($photoX - 4, 124, 70, '#fecdd3'),
                    self::img('student_photo_url', 'avatar', $photoX, 128, $photoW, $photoW),
                    self::cfield('student_name', $cx, 284, ['fontSize' => 25, 'fontWeight' => 'bold', 'fill' => '#881337']),
                    self::ctxt('turning', $cx, 322, ['fontSize' => 12, 'fill' => '#9ca3af']),
                    self::cfield('age', $cx, 338, ['fontSize' => 44, 'fontWeight' => 'bold', 'fill' => '#e11d48']),
                    self::ctxt('Wishing you health, happiness & success', $cx, 404, ['fontSize' => 11, 'fill' => '#6b7280']),
                ],
                $footer('#9f1239')
            ), '#ffffff'),
        ];
    }

    private function festivalDesigns(): array
    {
        $W = self::FW;
        $H = self::FH;
        $cx = $W / 2;                        // 359

        $banner = fn (string $name, array $objects, string $bg) => [
            'name' => $name, 'category' => 'festival_banner',
            'card_w_mm' => 190, 'card_h_mm' => 100, 'background' => $bg, 'objects' => $objects,
        ];

        // Shared festival body: HAPPY / [festival_name] / [greeting_line] + footer.
        $body = function (string $accent, string $title, string $light, string $band, string $bandFg = '#ffffff') use ($W, $H, $cx) {
            return array_merge([
                self::ctxt('HAPPY', $cx, 44, ['fontSize' => 24, 'charSpacing' => 500, 'fontWeight' => 'bold', 'fill' => $accent]),
                self::cfield('festival_name', $cx, 78, ['fontSize' => 62, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => $title]),
                self::cfield('year', $cx, 168, ['fontSize' => 22, 'fontWeight' => 'bold', 'fill' => $accent]),
                self::cfield('greeting_line', $cx, 214, ['fontSize' => 17, 'fill' => $light]),
                self::rect(0, $H - 46, $W, 46, $band),
                self::img('school_logo_url', 'logo', 22, $H - 38, 30),
                self::field('school_name', 62, $H - 33, ['fontSize' => 15, 'fontWeight' => 'bold', 'fill' => $bandFg]),
                self::field('current_date', $W - 150, $H - 31, ['fontSize' => 12, 'fill' => $bandFg]),
            ]);
        };

        return [
            // 1 ─ Festive Gold (purple) ────────────────────────────────────
            $banner('Festive Gold (Festival)', array_merge(
                [
                    self::circle(40, 40, 26, '#7c3aed'),
                    self::circle(650, 30, 34, '#6d28d9'),
                    self::circle(120, 300, 18, '#a78bfa'),
                    self::circle(600, 300, 22, '#a78bfa'),
                ],
                $body('#fcd34d', '#fde68a', '#ede9fe', '#4c1d95')
            ), '#5b21b6'),

            // 2 ─ Diya Warm (orange) ───────────────────────────────────────
            $banner('Diya Warm (Festival)', array_merge(
                [
                    self::circle(50, 46, 24, '#ea580c'),
                    self::circle(640, 40, 30, '#f97316'),
                    self::rect(0, 0, $W, 8, '#fbbf24'),
                ],
                $body('#fde68a', '#ffedd5', '#fed7aa', '#7c2d12')
            ), '#9a3412'),

            // 3 ─ Celebration Blue ─────────────────────────────────────────
            $banner('Celebration Blue (Festival)', array_merge(
                [
                    self::circle(46, 40, 26, '#0284c7'),
                    self::circle(650, 44, 30, '#0ea5e9'),
                    self::circle(360, 320, 16, '#38bdf8'),
                ],
                $body('#7dd3fc', '#e0f2fe', '#bae6fd', '#0c4a6e')
            ), '#075985'),

            // 4 ─ Rangoli Rose ─────────────────────────────────────────────
            $banner('Rangoli Rose (Festival)', array_merge(
                [
                    self::circle(44, 44, 26, '#be185d'),
                    self::circle(646, 40, 30, '#db2777'),
                    self::circle(120, 300, 16, '#f9a8d4'),
                    self::circle(600, 300, 18, '#f9a8d4'),
                ],
                $body('#fbcfe8', '#fce7f3', '#fbcfe8', '#831843')
            ), '#9d174d'),

            // 5 ─ Green Greetings ──────────────────────────────────────────
            $banner('Green Greetings (Festival)', array_merge(
                [
                    self::circle(48, 42, 24, '#15803d'),
                    self::circle(648, 44, 30, '#16a34a'),
                    self::rect(0, $H - 54, $W, 8, '#4ade80'),
                ],
                $body('#bbf7d0', '#dcfce7', '#bbf7d0', '#14532d')
            ), '#166534'),

            // 6 ─ Royal Purple ─────────────────────────────────────────────
            $banner('Royal Purple (Festival)', array_merge(
                [
                    self::rect(14, 14, $W - 28, $H - 28, 'transparent', ['stroke' => '#c4b5fd', 'strokeWidth' => 2, 'rx' => 10, 'ry' => 10]),
                    self::circle(60, 60, 14, '#a78bfa'),
                    self::circle(640, 60, 14, '#a78bfa'),
                ],
                $body('#ddd6fe', '#f5f3ff', '#ddd6fe', '#3b0764')
            ), '#4c1d95'),

            // 7 ─ Minimal Cream (light) ────────────────────────────────────
            $banner('Minimal Cream (Festival)', array_merge(
                [
                    self::rect(0, 0, $W, 10, '#d97706'),
                    self::circle(60, 60, 12, '#f59e0b'),
                    self::circle(658, 60, 12, '#f59e0b'),
                ],
                $body('#b45309', '#92400e', '#a16207', '#d97706')
            ), '#fffbeb'),

            // 8 ─ Night Sparkle (dark + gold) ──────────────────────────────
            $banner('Night Sparkle (Festival)', array_merge(
                [
                    self::circle(40, 40, 6, '#fcd34d'),
                    self::circle(120, 70, 4, '#fde68a'),
                    self::circle(620, 50, 5, '#fcd34d'),
                    self::circle(680, 90, 4, '#fde68a'),
                    self::circle(300, 40, 4, '#fef3c7'),
                ],
                $body('#fcd34d', '#fde68a', '#fef3c7', '#1e293b')
            ), '#0f172a'),
        ];
    }
}
