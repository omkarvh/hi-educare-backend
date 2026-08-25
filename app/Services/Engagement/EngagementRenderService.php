<?php

declare(strict_types=1);

namespace App\Services\Engagement;

use App\Models\Certificate;
use App\Services\FabricCardData;
use App\Services\Pdf\PdfRenderer;
use App\Traits\HandlesPdfAssets;
use RuntimeException;

/**
 * Renders an Engagement creative (birthday card, festival banner, pop-up) to a
 * PNG. Reuses the exact Strategy-B fabric pipeline the certificate/ID-card
 * generator uses — FabricCardData::substitute() to fill the design JSON per
 * subject, then the shared `_fabric_render` client-side renderer inside a
 * headless browser page — but captures a single-card SCREENSHOT (PNG) instead
 * of an imposed multi-card PDF sheet.
 *
 * Image srcs are pre-inlined as base64 via safePdfImageSrc(), so headless
 * Chrome needs no network access — which is not merely an optimisation: a
 * single un-inlined same-host URL deadlocks the render under `artisan serve`
 * and stalls it behind a round-trip in production. Same discipline as
 * GeneratesCardDocuments.
 */
class EngagementRenderService
{
    use HandlesPdfAssets; // urlToBase64()

    private const MM_TO_PX = 96 / 25.4;

    /**
     * Render one design with one subject's placeholder map into PNG bytes.
     *
     * @param  array<string,string> $placeholders '[tag]' => value (same shape as the certificate pipeline)
     * @return string  raw PNG bytes
     *
     * @throws RuntimeException when the design has no usable canvas JSON or the render fails.
     */
    /**
     * Build the substituted, image-inlined fabric doc + card size for a design.
     * Shared by both render paths: the CLIENT-SIDE preview/download renderer
     * (fabric in the admin's browser — no Node/Chrome) and the server-side
     * headless renderer below (for the auto-send cron). Because it
     * inlines every image src as base64, the client canvas is never CORS-tainted
     * and toDataURL() always works.
     *
     * @param  array<string,string> $placeholders
     * @return array{doc: array, cardW: float, cardH: float}
     *
     * @throws RuntimeException when the design has no usable canvas JSON.
     */
    public function buildRenderDoc(Certificate $design, array $placeholders): array
    {
        if ($design->editor_type !== 'fabric' || empty($design->content_json)) {
            throw new RuntimeException('This design has no Canvas Designer layout to render.');
        }

        $doc = FabricCardData::substitute($design->content_json, $placeholders);
        if ($doc === null) {
            throw new RuntimeException('The design layout could not be read.');
        }

        // Inline every image src as base64 (photos, logos, stand-ins) so neither
        // headless Chrome nor the client canvas needs network / same-origin.
        $doc = FabricCardData::mapSrcs($doc, fn (string $src) => $this->safeImageSrc($src));

        return [
            'doc'   => $doc,
            'cardW' => (float) ($design->card_width_mm ?: 105),
            'cardH' => (float) ($design->card_height_mm ?: 148),
        ];
    }

    public function renderToImage(Certificate $design, array $placeholders): string
    {
        $built = $this->buildRenderDoc($design, $placeholders);
        $doc = $built['doc'];
        $w = $built['cardW'];
        $h = $built['cardH'];

        $html = view('school.engagement.render.card', [
            'fabricRender' => [
                'docs'   => [$doc],
                'card_w' => $w,
                'card_h' => $h,
                'inline' => true, // inline the fabric lib — no network in headless Chrome
            ],
            'cardW' => $w,
            'cardH' => $h,
        ])->render();

        $wpx = (int) ceil($w * self::MM_TO_PX);
        $hpx = (int) ceil($h * self::MM_TO_PX);

        try {
            // No temp file any more: that only existed to dodge Browsershot's
            // "unsafe substring" scan, which minified fabric.js tripped. The
            // native driver has no such scan (and still spools very large pages
            // to disk on its own).
            $png = app(PdfRenderer::class)->image($html, [
                'viewport'          => [$wpx, $hpx],
                'deviceScaleFactor' => 2, // 2× on top of the canvas's 3× backing store
                'waitForFunction'   => 'window.__cardsRendered === true',
                'imageType'         => 'png',
                'timeout'           => 60,
            ]);

            if (!is_string($png) || $png === '') {
                throw new RuntimeException('The renderer returned an empty image.');
            }

            return $png;
        } catch (\Throwable $e) {
            throw new RuntimeException('Could not render the design: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Turn any fabric-JSON image src into a base64 data URI so the result never
     * taints the client canvas (toBlob/toDataURL must work) and headless Chrome
     * needs no network.
     *
     * Resolution order:
     *   1. already a data: URI — pass through.
     *   2. resolve to a LOCAL file host-agnostically (fixes the 127.0.0.1 vs
     *      localhost origin mismatch that was tainting the canvas).
     *   3. the shared urlToBase64 helper (storage/public heuristics).
     *   4. a genuinely REMOTE host (≠ app host) — fetch server-side + inline.
     *      Never fetch a same-host URL: on `artisan serve` (single-threaded) a
     *      self-request would deadlock.
     *   5. give up → transparent pixel (better than a broken download).
     */
    private function safeImageSrc(string $src): string
    {
        if (str_starts_with($src, 'data:')) {
            return $src;
        }

        // 2. Host-agnostic local file resolution.
        if ($local = $this->localFileToDataUri($src)) {
            return $local;
        }

        // 3. Shared helper (handles a few more storage/public shapes).
        $base64 = $this->urlToBase64($src);
        if ($base64) {
            return $base64;
        }

        // 4. Remote host only — safe to fetch server-side (no self-deadlock).
        if (preg_match('/^https?:\/\//i', $src)) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $srcHost = parse_url($src, PHP_URL_HOST);
            if ($srcHost && $srcHost !== $appHost) {
                try {
                    $resp = \Illuminate\Support\Facades\Http::timeout(8)->get($src);
                    if ($resp->successful() && $resp->body() !== '') {
                        $mime = explode(';', (string) $resp->header('Content-Type'))[0] ?: 'image/png';
                        return 'data:' . $mime . ';base64,' . base64_encode($resp->body());
                    }
                } catch (\Throwable $e) {
                    // fall through to transparent
                }
            }
        }

        return FabricCardData::TRANSPARENT_PIXEL;
    }

    /**
     * Resolve a URL to a local file by its PATH only (ignoring scheme/host), so
     * a logo at http://localhost:8000/storage/x.png inlines correctly even when
     * the page is served from http://127.0.0.1:8000. Returns a data URI or null.
     */
    private function localFileToDataUri(string $src): ?string
    {
        $path = parse_url($src, PHP_URL_PATH);
        if (!$path) {
            return null;
        }
        $path = ltrim(rawurldecode($path), '/');

        $candidates = [];
        if (str_starts_with($path, 'storage/')) {
            $candidates[] = storage_path('app/public/' . substr($path, strlen('storage/')));
        }
        $candidates[] = public_path($path);

        foreach ($candidates as $file) {
            if (is_file($file)) {
                $mime = @mime_content_type($file) ?: 'image/png';
                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }
}
