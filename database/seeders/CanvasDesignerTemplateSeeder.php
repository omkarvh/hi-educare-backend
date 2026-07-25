<?php

namespace Database\Seeders;

use App\Models\ReadyTemplate;
use App\Traits\HandlesPdfAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Canvas Designer gallery (plan doc §5 F4): polished fabric-JSON card designs
 * that open in the full-screen designer when picked from the gallery.
 *
 * Thumbnails are rendered headlessly with Browsershot (same engine as the
 * Strategy-B print renderer): the design JSON + inlined fabric.js paint onto a
 * StaticCanvas, and the slot element is screenshotted. If Browsershot is
 * unavailable the rows still seed (without thumbnails).
 *
 * Idempotent: rows are keyed by name (updateOrCreate) and thumbnails are
 * re-rendered on every run.
 */
class CanvasDesignerTemplateSeeder extends Seeder
{
    use HandlesPdfAssets;

    /** CR80 in design px at the editor's 96 dpi (54 × 85.6 mm). */
    private const PW = 204.1;   // portrait width
    private const PH = 323.5;   // portrait height
    private const LW = 323.5;   // landscape width
    private const LH = 204.1;   // landscape height

    public function run(): void
    {
        foreach ($this->designs() as $design) {
            $json = json_encode([
                'version' => '7.4.0',
                'background' => $design['background'] ?? '#ffffff',
                'objects' => $design['objects'],
            ]);

            $row = ReadyTemplate::updateOrCreate(
                ['name' => $design['name']],
                [
                    'category' => $design['category'],
                    'content' => '<div style="font-family:Arial;padding:20px;color:#4b5563;text-align:center;">Canvas Designer template — open it to customize visually.</div>',
                    'content_json' => $json,
                    'card_width_mm' => $design['card_w_mm'],
                    'card_height_mm' => $design['card_h_mm'],
                ]
            );

            try {
                $path = $this->renderThumbnail($design);
                if ($path) {
                    if ($row->thumbnail_path && $row->thumbnail_path !== $path) {
                        Storage::disk('public')->delete($row->thumbnail_path);
                    }
                    $row->update(['thumbnail_path' => $path]);
                }
                $this->command?->info('Seeded: ' . $design['name'] . ($path ? ' (thumbnail ok)' : ' (no thumbnail)'));
            } catch (\Throwable $e) {
                Log::warning('CanvasDesignerTemplateSeeder: thumbnail failed for "' . $design['name'] . '": ' . $e->getMessage());
                $this->command?->warn('Thumbnail failed for ' . $design['name'] . ' — row seeded without it.');
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Thumbnail rendering (Browsershot screenshot of a fabric StaticCanvas)
    // ─────────────────────────────────────────────────────────────────────

    private function renderThumbnail(array $design): ?string
    {
        $mult = 2; // thumbnail resolution multiplier
        $wPx = (int) round($design['card_w_mm'] * 96 / 25.4);
        $hPx = (int) round($design['card_h_mm'] * 96 / 25.4);

        // Inline the local stand-in SVGs as base64 so headless Chrome needs no origin
        $objects = array_map(function ($obj) {
            if (isset($obj['src']) && is_string($obj['src'])) {
                $clean = preg_replace('/#.*$/', '', $obj['src']);
                $b64 = $this->urlToBase64($clean);
                if ($b64) {
                    $obj['src'] = $b64;
                }
            }
            return $obj;
        }, $design['objects']);

        $doc = json_encode([
            'version' => '7.4.0',
            'background' => $design['background'] ?? '#ffffff',
            'objects' => $objects,
        ]);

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
    var doc = {$doc};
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

        $tmp = tempnam(sys_get_temp_dir(), 'cdt_') . '.png';
        // The inlined fabric lib trips Browsershot::html()'s unsafe-substring
        // scan, so the page is loaded from a temp file (all srcs are base64).
        $tmpHtml = tempnam(sys_get_temp_dir(), 'cdt_') . '.html';
        file_put_contents($tmpHtml, $html);

        try {
            $browsershot = (new \Spatie\Browsershot\Browsershot)->setHtmlFromFilePath($tmpHtml);
            $this->configureBrowsershot($browsershot);
            $browsershot
                ->windowSize($slotW + 16, $slotH + 16)
                ->select('#slot')
                ->waitForFunction('window.__done === true')
                ->save($tmp);
        } finally {
            @unlink($tmpHtml);
        }

        if (!file_exists($tmp) || filesize($tmp) < 100) {
            @unlink($tmp);
            return null;
        }

        $path = 'template-thumbnails/canvas-' . Str::slug($design['name']) . '.png';
        Storage::disk('public')->put($path, file_get_contents($tmp));
        @unlink($tmp);

        return $path;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Fabric object builders
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Plain single-line text.
     *
     * NOTE: fabric v7 defaults originX/originY to CENTER — every builder
     * declares top-left origins explicitly so the coordinates below mean
     * what they say.
     */
    private static function txt(string $text, float $x, float $y, array $o = []): array
    {
        return array_merge([
            'type' => 'IText', 'left' => $x, 'top' => $y, 'text' => $text,
            'originX' => 'left', 'originY' => 'top',
            'fontSize' => 9, 'fontFamily' => 'Arial', 'fill' => '#1f2937',
        ], $o);
    }

    /** Center-anchored plain text ($cx = horizontal center). */
    private static function ctxt(string $text, float $cx, float $y, array $o = []): array
    {
        return self::txt($text, $cx, $y, array_merge(['originX' => 'center'], $o));
    }

    /** Data-field text placeholder (substituted per student/staff). */
    private static function field(string $tag, float $x, float $y, array $o = []): array
    {
        return array_merge(self::txt('[' . $tag . ']', $x, $y, $o), ['data' => ['placeholder' => $tag]]);
    }

    /** Center-anchored data field. */
    private static function cfield(string $tag, float $cx, float $y, array $o = []): array
    {
        return self::field($tag, $cx, $y, array_merge(['originX' => 'center'], $o));
    }

    /** Image placeholder (photo/logo/qr stand-in, swapped at generation). */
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

    /** A label/value row: muted label + bold data field. */
    private static function row(string $label, string $tag, float $y, float $labelX = 18, float $valueX = 70, float $fs = 8): array
    {
        return [
            self::txt($label, $labelX, $y, ['fontSize' => $fs, 'fill' => '#6b7280']),
            self::field($tag, $valueX, $y, ['fontSize' => $fs, 'fontWeight' => 'bold', 'fill' => '#111827']),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // The designs
    // ─────────────────────────────────────────────────────────────────────

    private function designs(): array
    {
        $W = self::PW;   // 204.1
        $H = self::PH;   // 323.5
        $cx = $W / 2;    // 102.05

        return [
            // 1 ─ Azure Classic ────────────────────────────────────────────
            [
                'name' => 'Azure Classic (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, $W, 46, '#1d4ed8'),
                        self::img('school_logo_url', 'logo', 8, 9, 28),
                        self::field('school_name', 44, 12, ['fontSize' => 10, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                        self::txt('STUDENT ID CARD', 44, 28, ['fontSize' => 6.5, 'fill' => '#bfdbfe', 'charSpacing' => 200]),
                        self::rect(56, 60, 92, 108, '#1d4ed8'),
                        self::img('student_photo_url', 'avatar', 60, 64, 84, 100),
                        self::cfield('student_name', $cx, 176, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#111827']),
                        self::cfield('class_section', $cx, 196, ['fontSize' => 9.5, 'fontWeight' => 'bold', 'fill' => '#2563eb']),
                    ],
                    self::row('Adm No:', 'admission_no', 216),
                    self::row('Roll No:', 'roll_no', 230),
                    self::row('D.O.B:', 'dob', 244),
                    self::row('Father:', 'father_name', 258),
                    [
                        self::img('qr_code_url', 'qr', 146, 232, 44),
                        self::rect(0, 306, $W, 17.5, '#1d4ed8'),
                        self::cfield('academic_session', $cx, 310, ['fontSize' => 7.5, 'fill' => '#ffffff']),
                    ]
                ),
            ],

            // 2 ─ Emerald Band ─────────────────────────────────────────────
            [
                'name' => 'Emerald Band (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, 58, $H, '#059669'),
                        self::img('school_logo_url', 'logo', 15, 14, 28),
                        self::txt('STUDENT ID', 34, 110, ['fontSize' => 10, 'fill' => '#a7f3d0', 'fontWeight' => 'bold', 'charSpacing' => 300, 'angle' => 90]),
                        self::img('qr_code_url', 'qr', 9, 262, 40),
                        self::img('student_photo_url', 'avatar', 78, 22, 96, 112),
                        self::field('student_name', 78, 148, ['fontSize' => 12, 'fontWeight' => 'bold', 'fill' => '#064e3b']),
                        self::field('class_section', 78, 168, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#059669']),
                        self::field('school_name', 78, 188, ['fontSize' => 7.5, 'fill' => '#6b7280']),
                    ],
                    self::row('Adm No:', 'admission_no', 212, 78, 122),
                    self::row('Roll No:', 'roll_no', 226, 78, 122),
                    self::row('D.O.B:', 'dob', 240, 78, 122),
                    self::row('Guardian:', 'guardian_name', 254, 78, 122),
                    [
                        self::field('academic_session', 78, 296, ['fontSize' => 7.5, 'fill' => '#9ca3af']),
                    ]
                ),
            ],

            // 3 ─ Minimal Slate ────────────────────────────────────────────
            [
                'name' => 'Minimal Slate (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => [
                    self::rect(0, 0, $W, 5, '#0f172a'),
                    self::img('school_logo_url', 'logo', 16, 16, 22),
                    self::field('school_name', 46, 21, ['fontSize' => 9.5, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                    self::img('student_photo_url', 'avatar', 57, 50, 90, 104),
                    self::cfield('student_name', $cx, 166, ['fontSize' => 13.5, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#0f172a']),
                    self::rect(52, 190, 100, 1.5, '#e2e8f0'),
                    self::cfield('class_section', $cx, 200, ['fontSize' => 9, 'fill' => '#475569']),
                    self::txt('ADM NO', 26, 226, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('admission_no', 26, 236, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                    self::txt('ROLL', 102, 226, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('roll_no', 102, 236, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                    self::txt('D.O.B', 140, 226, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('dob', 140, 236, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                    self::img('qr_code_url', 'qr', 82, 260, 40),
                    self::cfield('academic_session', $cx, 306, ['fontSize' => 7, 'fill' => '#94a3b8']),
                ],
            ],

            // 4 ─ Sunrise Orange ───────────────────────────────────────────
            [
                'name' => 'Sunrise Orange (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, $W, 64, '#ea580c'),
                        self::rect(0, 64, $W, 8, '#fdba74'),
                        self::img('school_logo_url', 'logo', 10, 8, 24),
                        self::field('school_name', 42, 12, ['fontSize' => 10, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                        self::txt('IDENTITY CARD', 42, 28, ['fontSize' => 6.5, 'fill' => '#ffedd5', 'charSpacing' => 250]),
                        self::rect(58, 84, 88, 102, '#ffffff', ['stroke' => '#ea580c', 'strokeWidth' => 3]),
                        self::img('student_photo_url', 'avatar', 62, 88, 80, 94),
                        self::cfield('student_name', $cx, 198, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#7c2d12']),
                        self::rect(62, 220, 80, 16, '#ea580c', ['rx' => 8, 'ry' => 8]),
                        self::cfield('class_section', $cx, 223, ['fontSize' => 8.5, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    ],
                    self::row('Adm No:', 'admission_no', 250),
                    self::row('D.O.B:', 'dob', 264),
                    self::row('Phone:', 'guardian_phone', 278),
                    [
                        self::img('qr_code_url', 'qr', 150, 258, 38),
                        self::cfield('academic_session', $cx, 302, ['fontSize' => 7, 'fill' => '#9ca3af']),
                    ]
                ),
            ],

            // 5 ─ Midnight ─────────────────────────────────────────────────
            [
                'name' => 'Midnight (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#0f172a',
                'objects' => array_merge(
                    [
                        self::img('school_logo_url', 'logo', 12, 12, 24),
                        self::field('school_name', 44, 17, ['fontSize' => 9.5, 'fontWeight' => 'bold', 'fill' => '#f8fafc']),
                        self::rect(56, 52, 92, 106, '#facc15'),
                        self::img('student_photo_url', 'avatar', 60, 56, 84, 98),
                        self::cfield('student_name', $cx, 170, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#f8fafc']),
                        self::cfield('class_section', $cx, 190, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#facc15']),
                    ],
                    [
                        self::txt('Adm No:', 18, 214, ['fontSize' => 8, 'fill' => '#94a3b8']),
                        self::field('admission_no', 70, 214, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#e2e8f0']),
                        self::txt('Roll No:', 18, 228, ['fontSize' => 8, 'fill' => '#94a3b8']),
                        self::field('roll_no', 70, 228, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#e2e8f0']),
                        self::txt('D.O.B:', 18, 242, ['fontSize' => 8, 'fill' => '#94a3b8']),
                        self::field('dob', 70, 242, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#e2e8f0']),
                        self::txt('House:', 18, 256, ['fontSize' => 8, 'fill' => '#94a3b8']),
                        self::field('house', 70, 256, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#e2e8f0']),
                        self::rect(72, 268, 60, 48, '#ffffff', ['rx' => 6, 'ry' => 6]),
                        self::img('qr_code_url', 'qr', 78, 272, 48, 40),
                    ]
                ),
            ],

            // 6 ─ Ruby Landscape ───────────────────────────────────────────
            [
                'name' => 'Ruby Landscape (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 85.6, 'card_h_mm' => 54,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, self::LW, 38, '#b91c1c'),
                        self::img('school_logo_url', 'logo', 10, 7, 24),
                        self::field('school_name', 42, 10, ['fontSize' => 10, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                        self::txt('STUDENT IDENTITY CARD', 42, 25, ['fontSize' => 6.5, 'fill' => '#fecaca', 'charSpacing' => 200]),
                        self::rect(12, 48, 94, 110, '#b91c1c'),
                        self::img('student_photo_url', 'avatar', 16, 52, 86, 102),
                        self::field('student_name', 120, 54, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#7f1d1d']),
                        self::field('class_section', 120, 76, ['fontSize' => 9.5, 'fontWeight' => 'bold', 'fill' => '#b91c1c']),
                    ],
                    self::row('Adm No:', 'admission_no', 102, 120, 178),
                    self::row('Roll No:', 'roll_no', 116, 120, 178),
                    self::row('D.O.B:', 'dob', 130, 120, 178),
                    self::row('Father:', 'father_name', 144, 120, 178),
                    self::row('Phone:', 'guardian_phone', 158, 120, 178),
                    [
                        self::img('qr_code_url', 'qr', 262, 118, 46),
                        self::ctxt('SCAN TO VERIFY', 285, 170, ['fontSize' => 5.5, 'fill' => '#9ca3af', 'charSpacing' => 200]),
                        self::rect(0, 196, self::LW, 8.1, '#b91c1c'),
                    ]
                ),
            ],

            // 7 ─ Pastel Kids ──────────────────────────────────────────────
            [
                'name' => 'Pastel Kids (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#fdf4ff',
                'objects' => [
                    self::circle(-18, -18, 50, '#f5d0fe'),
                    self::circle(160, 266, 58, '#bae6fd'),
                    self::circle(174, -24, 44, '#fde68a'),
                    self::rect(14, 40, 176, 254, '#ffffff', ['rx' => 14, 'ry' => 14]),
                    self::img('school_logo_url', 'logo', 22, 50, 22),
                    self::field('school_name', 50, 55, ['fontSize' => 9, 'fontWeight' => 'bold', 'fontFamily' => 'Trebuchet MS', 'fill' => '#7e22ce']),
                    self::rect(58, 82, 88, 98, '#f0abfc', ['rx' => 10, 'ry' => 10]),
                    self::img('student_photo_url', 'avatar', 62, 86, 80, 90),
                    self::cfield('student_name', $cx, 190, ['fontSize' => 12.5, 'fontWeight' => 'bold', 'fontFamily' => 'Trebuchet MS', 'fill' => '#86198f']),
                    self::cfield('class_section', $cx, 210, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#a21caf']),
                    self::txt('Adm No:', 24, 232, ['fontSize' => 8, 'fill' => '#a855f7']),
                    self::field('admission_no', 66, 232, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#6b21a8']),
                    self::txt('D.O.B:', 24, 246, ['fontSize' => 8, 'fill' => '#a855f7']),
                    self::field('dob', 66, 246, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#6b21a8']),
                    self::img('secure_attendance_qr', 'qr', 142, 228, 34),
                    self::ctxt('Scan for attendance', $cx, 284, ['fontSize' => 6.5, 'fill' => '#a1a1aa']),
                ],
            ],

            // 8 ─ Duo Blue ─────────────────────────────────────────────────
            [
                'name' => 'Duo Blue (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => [
                    self::rect(0, 0, $W, 118, '#1e3a8a'),
                    self::img('school_logo_url', 'logo', 88, 12, 28),
                    self::cfield('school_name', $cx, 48, ['fontSize' => 10, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    self::ctxt('STUDENT ID', $cx, 64, ['fontSize' => 6.5, 'fill' => '#93c5fd', 'charSpacing' => 250]),
                    self::rect(58, 78, 88, 100, '#ffffff'),
                    self::img('student_photo_url', 'avatar', 62, 82, 80, 92),
                    self::cfield('student_name', $cx, 190, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#1e3a8a']),
                    self::cfield('class_section', $cx, 210, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#3b82f6']),
                    self::txt('ADM NO', 30, 234, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('admission_no', 30, 244, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#1e293b']),
                    self::txt('ROLL', 108, 234, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('roll_no', 108, 244, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#1e293b']),
                    self::txt('D.O.B', 142, 234, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 150]),
                    self::field('dob', 142, 244, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#1e293b']),
                    self::img('qr_code_url', 'qr', 82, 266, 40),
                    self::cfield('academic_session', $cx, 310, ['fontSize' => 7, 'fill' => '#94a3b8']),
                ],
            ],

            // 9 ─ Golden Crest ─────────────────────────────────────────────
            [
                'name' => 'Golden Crest (Canvas)',
                'category' => 'id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#fffbeb',
                'objects' => [
                    self::rect(6, 6, $W - 12, $H - 12, 'transparent', ['stroke' => '#d97706', 'strokeWidth' => 2, 'rx' => 10, 'ry' => 10]),
                    self::rect(12, 12, $W - 24, $H - 24, 'transparent', ['stroke' => '#f3d28f', 'strokeWidth' => 1, 'rx' => 8, 'ry' => 8]),
                    self::img('school_logo_url', 'logo', 88, 24, 28),
                    self::cfield('school_name', $cx, 60, ['fontSize' => 10.5, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#92400e']),
                    self::ctxt('STUDENT IDENTITY', $cx, 78, ['fontSize' => 7, 'fill' => '#b45309', 'charSpacing' => 300]),
                    self::rect(60, 94, 84, 96, '#d97706'),
                    self::img('student_photo_url', 'avatar', 64, 98, 76, 88),
                    self::cfield('student_name', $cx, 198, ['fontSize' => 13, 'fontWeight' => 'bold', 'fontFamily' => 'Georgia', 'fill' => '#78350f']),
                    self::cfield('class_section', $cx, 218, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#92400e']),
                    self::txt('Adm No:', 28, 242, ['fontSize' => 8, 'fill' => '#b45309']),
                    self::field('admission_no', 78, 242, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#78350f']),
                    self::txt('House:', 28, 256, ['fontSize' => 8, 'fill' => '#b45309']),
                    self::field('house', 78, 256, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#78350f']),
                    self::img('qr_code_url', 'qr', 152, 244, 32),
                    self::cfield('academic_session', $cx, 296, ['fontSize' => 7.5, 'fill' => '#b45309']),
                ],
            ],

            // 10 ─ Staff Navy Pro ──────────────────────────────────────────
            [
                'name' => 'Staff Navy Pro (Canvas)',
                'category' => 'staff_id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, $W, 48, '#1e293b'),
                        self::img('school_logo_url', 'logo', 8, 10, 28),
                        self::field('school_name', 44, 13, ['fontSize' => 10, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                        self::txt('STAFF IDENTITY CARD', 44, 29, ['fontSize' => 6.5, 'fill' => '#94a3b8', 'charSpacing' => 200]),
                        self::rect(56, 62, 92, 104, '#1e293b'),
                        self::img('staff_photo_url', 'avatar', 60, 66, 84, 96),
                        self::cfield('staff_name', $cx, 176, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                        self::rect(52, 198, 100, 16, '#0ea5e9', ['rx' => 8, 'ry' => 8]),
                        self::cfield('designation', $cx, 201, ['fontSize' => 8.5, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    ],
                    self::row('ID No:', 'staff_no', 228),
                    self::row('Dept:', 'department', 242),
                    self::row('Phone:', 'phone', 256),
                    self::row('DOJ:', 'date_of_joining', 270),
                    [
                        self::img('barcode_url', 'qr', 62, 286, 80, 24),
                        self::cfield('staff_no', $cx, 312, ['fontSize' => 6, 'fill' => '#64748b', 'charSpacing' => 250]),
                    ]
                ),
            ],

            // 11 ─ Staff Slate Landscape ───────────────────────────────────
            [
                'name' => 'Staff Slate Landscape (Canvas)',
                'category' => 'staff_id_card',
                'card_w_mm' => 85.6, 'card_h_mm' => 54,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, 110, self::LH, '#0f172a'),
                        self::img('school_logo_url', 'logo', 41, 12, 28),
                        self::img('staff_photo_url', 'avatar', 21, 52, 68, 80),
                        self::ctxt('STAFF', 55, 142, ['fontSize' => 7.5, 'fill' => '#38bdf8', 'fontWeight' => 'bold', 'charSpacing' => 400]),
                        self::field('school_name', 126, 16, ['fontSize' => 10.5, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                        self::txt('STAFF IDENTITY CARD', 126, 34, ['fontSize' => 7, 'fill' => '#64748b', 'charSpacing' => 250]),
                        self::field('staff_name', 126, 58, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#0f172a']),
                        self::field('designation', 126, 78, ['fontSize' => 9, 'fontWeight' => 'bold', 'fill' => '#0ea5e9']),
                    ],
                    self::row('ID No:', 'staff_no', 104, 126, 186),
                    self::row('Dept:', 'department', 118, 126, 186),
                    self::row('Phone:', 'phone', 132, 126, 186),
                    self::row('DOJ:', 'date_of_joining', 146, 126, 186),
                    [
                        self::img('qr_code_url', 'qr', 264, 116, 44),
                        self::rect(110, 196, self::LW - 110, 8.1, '#0ea5e9'),
                    ]
                ),
            ],

            // 12 ─ Staff Minimal Green ─────────────────────────────────────
            [
                'name' => 'Staff Minimal Green (Canvas)',
                'category' => 'staff_id_card',
                'card_w_mm' => 54, 'card_h_mm' => 85.6,
                'background' => '#ffffff',
                'objects' => array_merge(
                    [
                        self::rect(0, 0, $W, 5, '#16a34a'),
                        self::img('school_logo_url', 'logo', 16, 16, 22),
                        self::field('school_name', 46, 21, ['fontSize' => 9.5, 'fontWeight' => 'bold', 'fill' => '#14532d']),
                        self::img('staff_photo_url', 'avatar', 57, 48, 90, 102),
                        self::cfield('staff_name', $cx, 162, ['fontSize' => 13, 'fontWeight' => 'bold', 'fill' => '#052e16']),
                        self::rect(57, 184, 90, 15, '#16a34a', ['rx' => 7.5, 'ry' => 7.5]),
                        self::cfield('designation', $cx, 187, ['fontSize' => 8, 'fontWeight' => 'bold', 'fill' => '#ffffff']),
                    ],
                    self::row('ID No:', 'staff_no', 214),
                    self::row('Dept:', 'department', 228),
                    self::row('Phone:', 'phone', 242),
                    [
                        self::img('qr_code_url', 'qr', 82, 260, 40),
                        self::ctxt('If found, please return to the school office', $cx, 306, ['fontSize' => 6, 'fill' => '#9ca3af']),
                    ]
                ),
            ],
        ];
    }
}
