<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Certificate;
use App\Services\CardImpositionService;
use App\Services\FabricCardData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared tail of every card/certificate generation flow (students AND staff):
 * print-layout options, N-up imposition (with duplex backs + cut-and-stack),
 * fabric Strategy-B per-person rendering, browser-engine PDF with DomPDF fallback.
 *
 * Consumers build the per-person documents (HTML + optional fabric JSON +
 * optional back side) and call respondWithDocuments().
 */
trait GeneratesCardDocuments
{
    use HandlesPdfAssets;

    protected function cardImposer(): CardImpositionService
    {
        return app(CardImpositionService::class);
    }

    /**
     * Validation rules for the print-layout (imposition) options.
     */
    protected function layoutValidationRules(): array
    {
        return [
            'card_size' => 'nullable|string|max:30',
            'custom_card_width_mm' => 'nullable|numeric|min:20|max:500',
            'custom_card_height_mm' => 'nullable|numeric|min:20|max:500',
            'paper' => 'nullable|in:a4,a3,letter,legal',
            'paper_orientation' => 'nullable|in:portrait,landscape',
            'margin_mm' => 'nullable|numeric|min:0|max:50',
            'gap_mm' => 'nullable|numeric|min:0|max:30',
            'back_mode' => 'nullable|in:none,duplex,side_by_side',
            'cut_stack' => 'nullable|boolean',
        ];
    }

    /**
     * Build imposition options from the request + template's stored card size.
     */
    protected function impositionOptions(Request $request, Certificate $template): array
    {
        [$cardW, $cardH] = $this->cardImposer()->resolveCardSize(
            $request->input('card_size'),
            $request->filled('custom_card_width_mm') ? (float) $request->input('custom_card_width_mm') : null,
            $request->filled('custom_card_height_mm') ? (float) $request->input('custom_card_height_mm') : null,
            $template->card_width_mm,
            $template->card_height_mm
        );

        $backMode = in_array($request->input('back_mode'), ['duplex', 'side_by_side'], true)
            ? $request->input('back_mode')
            : 'none';
        if (!$template->back_content && !$template->back_content_json) {
            $backMode = 'none';
        }

        // Cut-and-stack pairs poorly with side-by-side fronts/backs
        $stack = $request->boolean('cut_stack') && $backMode !== 'side_by_side';

        return [
            'paper' => $request->input('paper', 'a4'),
            'orientation' => $request->input('paper_orientation', 'portrait'),
            'margin_mm' => $request->filled('margin_mm') ? (float) $request->input('margin_mm') : 10.0,
            'gap_mm' => $request->filled('gap_mm') ? (float) $request->input('gap_mm') : 3.0,
            'cut_marks' => $request->boolean('cut_marks'),
            // duplex mirroring assumes a symmetric grid — force centering
            'align_center' => $backMode === 'duplex' ? true : $request->boolean('align_center'),
            'card_w_mm' => $cardW,
            'card_h_mm' => $cardH,
            'back_mode' => $backMode,
            'stack_order' => $stack ? 'stack' : 'page',
        ];
    }

    /**
     * Whether this generation should use the fabric per-person renderer:
     * Canvas Designer template + grid mode (Strategy B, plan doc §5 F3).
     */
    protected function wantsFabricRender(Request $request, Certificate $template): bool
    {
        return $template->editor_type === 'fabric'
            && !empty($template->content_json)
            && $request->generation_mode === 'id_card_grid';
    }

    /**
     * Empty per-person cell stubs the fabric renderer mounts canvases into.
     * $offset shifts the doc indices (back-side stubs follow the fronts).
     *
     * @return string[]
     */
    protected function fabricSlotStubs(int $count, array $layoutOptions, int $offset = 0): array
    {
        $style = sprintf('width:%smm;height:%smm', $layoutOptions['card_w_mm'], $layoutOptions['card_h_mm']);

        return array_map(
            fn (int $i) => '<div class="fabric-slot" data-doc="' . ($offset + $i) . '" style="' . $style . '"></div>',
            $count > 0 ? range(0, $count - 1) : []
        );
    }

    /**
     * Sanitise a fabric-JSON image src for the render page. Because that page
     * is loaded without any markup scanning by the engine, only
     * data URIs, resolvable local assets (inlined as base64) and http(s) URLs
     * are allowed — anything else (e.g. file://) becomes a transparent pixel.
     */
    protected function safePdfImageSrc(string $src): string
    {
        if (str_starts_with($src, 'data:')) {
            return $src;
        }

        $base64 = $this->urlToBase64($src);
        if ($base64) {
            return $base64;
        }

        return preg_match('/^https?:\/\//i', $src) ? $src : FabricCardData::TRANSPARENT_PIXEL;
    }

    /**
     * Apply the layout + back-mode rules to the raw document arrays. Single
     * source of truth for every output (preview, PDF, and image ZIP) so none of
     * them can disagree about whether backs survive:
     *   - no grid layout, or no fabric docs  → drop fabric (classic pipeline)
     *   - no layout / back_mode none / no backs → drop backs
     *   - fabric front with no fabric back    → drop backs (can't mix pipelines)
     *
     * @return array{0: ?array, 1: ?array, 2: ?array, 3: string}
     *         [fabricDocs, backDocs, fabricBackDocs, backMode]
     */
    private function normaliseDocs(?array $layoutOptions, ?array $fabricDocs, ?array $backDocs, ?array $fabricBackDocs): array
    {
        if (!$layoutOptions || empty($fabricDocs)) {
            $fabricDocs = null;
        }

        $backMode = $layoutOptions['back_mode'] ?? 'none';
        if (!$layoutOptions || $backMode === 'none' || empty($backDocs)) {
            $backDocs = $fabricBackDocs = null;
            $backMode = 'none';
        }

        // A fabric front with no fabric back can't mix render pipelines — drop backs
        if ($fabricDocs && $backDocs && empty($fabricBackDocs)) {
            $backDocs = $fabricBackDocs = null;
            $backMode = 'none';
        }

        return [$fabricDocs, $backDocs, $fabricBackDocs, $backMode];
    }

    /**
     * Shared tail of the generation flows: preview page, PDF download, or the
     * per-card image ZIP (images_zip).
     *
     * $extras: fabricDocs (per-person fabric JSON), backDocs (per-person back
     * HTML), fabricBackDocs (per-person back fabric JSON), pdfAction (route the
     * preview's "Download PDF" form posts to — defaults to the student flow),
     * labels (per-person filename bases for images_zip), allowImagesZip (show
     * the preview page's "Download as Images" button).
     */
    protected function respondWithDocuments(Request $request, Certificate $template, array $generatedDocs, array $extras = []): Response
    {
        $layoutOptions = $request->generation_mode === 'id_card_grid'
            ? $this->impositionOptions($request, $template)
            : null;

        [$fabricDocs, $backDocs, $fabricBackDocs, $backMode] = $this->normaliseDocs(
            $layoutOptions,
            $extras['fabricDocs'] ?? null,
            $extras['backDocs'] ?? null,
            $extras['fabricBackDocs'] ?? null,
        );

        if ($request->output_type === 'images_zip') {
            return $this->generateCardImagesZip(
                $request, $template, $generatedDocs, $extras['labels'] ?? [],
                $layoutOptions, $fabricDocs, $backDocs, $fabricBackDocs, $backMode
            );
        }

        if ($request->output_type === 'pdf') {
            $orientation = $request->input('pdf_orientation', 'portrait');
            return $this->generatePdfResponse(
                $generatedDocs, $template->name, $request->generation_mode, $orientation,
                $layoutOptions, $fabricDocs, $backDocs, $fabricBackDocs, $backMode
            );
        }

        // For the ID-card flows, the preview doubles as the source for the
        // browser-side image ZIP: it captures the rendered canvases with
        // canvas.toBlob()/html2canvas. Any cross-origin image on the page taints
        // those canvases and makes toBlob() throw — and card images are served
        // from APP_URL (e.g. http://localhost:8000/storage/…) while the user may
        // be browsing http://127.0.0.1:8000, which the browser treats as a
        // different origin. Inline every image as base64 here so the preview is
        // fully same-origin/data-URI and capture never taints.
        $previewDocs = $generatedDocs;
        $previewFabric = $fabricDocs;
        $previewBack = $backDocs;
        $previewFabricBack = $fabricBackDocs;
        if (!empty($extras['allowImagesZip']) && $layoutOptions) {
            $inlineHtml = fn (string $h) => $this->convertImagesToBase64($h);
            $inlineFabric = fn (array $d) => FabricCardData::mapSrcs($d, fn (string $s) => $this->safePdfImageSrc($s));

            $previewDocs = array_map($inlineHtml, $generatedDocs);
            $previewFabric = $previewFabric ? array_map($inlineFabric, $previewFabric) : $previewFabric;
            $previewBack = $previewBack ? array_map($inlineHtml, $previewBack) : $previewBack;
            $previewFabricBack = $previewFabricBack ? array_map($inlineFabric, $previewFabricBack) : $previewFabricBack;
        }

        $imposition = null;
        $fabricRender = null;
        if ($layoutOptions) {
            [$imposition, $fabricRender] = $this->buildImposition(
                $previewDocs, $previewFabric, $previewBack, $previewFabricBack, $backMode, $layoutOptions, false
            );
        }

        return response()->view('school.certificates.generate.preview', [
            'generatedDocs' => $previewDocs,
            'generation_mode' => $request->generation_mode,
            'imposition' => $imposition,
            'fabricRender' => $fabricRender,
            'params' => $request->all(),
            'pdfAction' => $extras['pdfAction'] ?? null,
            // Only the ID-card flows (grid mode) offer the per-card image ZIP;
            // the general document generator posts to a route that doesn't accept it.
            'allowImagesZip' => !empty($extras['allowImagesZip']) && $imposition !== null,
            // Client-side image ZIP is built from the already-rendered canvases —
            // these drive the per-card filenames and the archive name.
            'labels' => $extras['labels'] ?? [],
            'imagesZipName' => Str::slug($template->name ?: 'id-cards') . '-images.zip',
        ]);
    }

    /**
     * Impose fronts (+ optional backs) for either pipeline.
     * Fabric mode passes canvas stubs; classic mode passes the HTML docs.
     *
     * @return array{0: array, 1: ?array} [imposition, fabricRender payload]
     */
    private function buildImposition(array $docs, ?array $fabricDocs, ?array $backDocs, ?array $fabricBackDocs, string $backMode, array $layoutOptions, bool $inline): array
    {
        if ($fabricDocs) {
            $frontItems = $this->fabricSlotStubs(count($fabricDocs), $layoutOptions);
            $mergedFabric = $fabricDocs;
            $backItems = null;
            if ($backMode !== 'none' && $fabricBackDocs) {
                $backItems = $this->fabricSlotStubs(count($fabricBackDocs), $layoutOptions, count($fabricDocs));
                $mergedFabric = array_merge($fabricDocs, $fabricBackDocs);
            }
        } else {
            $frontItems = $docs;
            $backItems = ($backMode !== 'none' && $backDocs) ? $backDocs : null;
            $mergedFabric = null;
        }

        if ($backItems && $backMode === 'side_by_side') {
            $list = [];
            foreach ($frontItems as $i => $front) {
                $list[] = $front;
                $list[] = $backItems[$i] ?? '';
            }
            $imposition = $this->cardImposer()->impose($list, $layoutOptions);
        } elseif ($backItems && $backMode === 'duplex') {
            $imposition = $this->cardImposer()->impose($frontItems, $layoutOptions, $backItems);
        } else {
            $imposition = $this->cardImposer()->impose($frontItems, $layoutOptions);
        }

        $fabricRender = $mergedFabric ? [
            'docs' => $mergedFabric,
            'card_w' => $layoutOptions['card_w_mm'],
            'card_h' => $layoutOptions['card_h_mm'],
            'inline' => $inline,
        ] : null;

        return [$imposition, $fabricRender];
    }

    /**
     * Generate PDF response using the browser engine, with DomPDF fallback.
     * The static (SVG for fabric) version is always built — it is the primary
     * page for classic templates and the DomPDF fallback for everything.
     */
    protected function generatePdfResponse(
        array $generatedDocs,
        string $templateName,
        string $generationMode,
        string $orientation,
        ?array $layoutOptions = null,
        ?array $fabricDocs = null,
        ?array $backDocs = null,
        ?array $fabricBackDocs = null,
        string $backMode = 'none'
    ): Response {
        $isLandscape = $orientation === 'landscape';
        $filename = Str::slug($templateName) . '.pdf';

        // 1. Convert all images to base64 URIs
        $processedDocs = array_map(fn ($html) => $this->convertImagesToBase64($html), $generatedDocs);
        $processedBacks = $backDocs !== null
            ? array_map(fn ($html) => $this->convertImagesToBase64($html), $backDocs)
            : null;

        // 2. Static page (classic primary / universal DomPDF fallback)
        $imposition = null;
        if ($layoutOptions) {
            [$imposition] = $this->buildImposition($processedDocs, null, $processedBacks, null, $backMode, $layoutOptions, true);
        }

        $pdfHtml = view('school.certificates.generate.pdf', [
            'generatedDocs' => $processedDocs,
            'generation_mode' => $generationMode,
            'imposition' => $imposition,
        ])->render();

        // 2b. Fabric templates get a canvas-based render page instead:
        //     per-person JSON + inlined fabric.js, images inlined as base64
        //     so headless Chrome needs no network access.
        $browsershotHtml = $pdfHtml;
        $isFabricPage = $fabricDocs && $layoutOptions;
        if ($isFabricPage) {
            $sanitise = fn (array $doc) => FabricCardData::mapSrcs($doc, fn (string $src) => $this->safePdfImageSrc($src));
            $offlineFronts = array_map($sanitise, $fabricDocs);
            $offlineBacks = $fabricBackDocs !== null ? array_map($sanitise, $fabricBackDocs) : null;

            [$fabricImposition, $fabricRender] = $this->buildImposition(
                [], $offlineFronts, null, $offlineBacks, $backMode, $layoutOptions, true
            );

            $browsershotHtml = view('school.certificates.generate.pdf', [
                'generatedDocs' => [],
                'generation_mode' => $generationMode,
                'imposition' => $fabricImposition,
                'fabricRender' => $fabricRender,
            ])->render();
        }

        // 3. Try the Chrome-backed renderer.
        //
        // The temp-file dance this used to do is gone: it existed only because
        // Browsershot::html() ran an "unsafe substring" scan that minified
        // fabric.js tripped ('file:' and backslash runs appear in the library).
        // The native driver has no such scan, so the markup is passed straight
        // through — and it still writes a temp file itself for very large pages,
        // which is what the imposed sheets need anyway.
        try {
            $options = [];

            if ($isFabricPage) {
                // Wait for the client-side fabric render to finish.
                $options['waitForFunction'] = 'window.__cardsRendered === true';
            }

            if ($imposition) {
                // Sheet geometry is fully described by the imposition layout: zero
                // margins and exact paper format so mm positions land precisely.
                $options['format'] = $imposition['paper'];
                $options['margins'] = 0;
                $options['landscape'] = $imposition['orientation'] === 'landscape';
            } elseif ($isLandscape) {
                $options['landscape'] = true;
            }

            $pdfContent = app(\App\Services\Pdf\PdfRenderer::class)->pdf($browsershotHtml, $options);

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                // The DomPDF fallback is silent by design — this names the
                // engine that actually produced the file.
                ->header('X-Pdf-Engine', app(\App\Services\Pdf\PdfRenderer::class)->name());

        } catch (\Throwable $e) {
            Log::warning('Chrome PDF generation failed for Certificates. Falling back to DomPDF. Error: ' . $e->getMessage());

            // 4. Fallback to Barryvdh DomPDF
            try {
                if ($imposition) {
                    $pdf = Pdf::loadHTML($pdfHtml)
                        ->setPaper($imposition['paper'], $imposition['orientation']);
                } else {
                    $pdf = Pdf::loadHTML($pdfHtml)
                        ->setPaper('a4', $isLandscape ? 'landscape' : 'portrait');
                }

                return $pdf->download($filename, ['X-Pdf-Engine' => 'dompdf-fallback']);
            } catch (\Exception $dompdfException) {
                Log::error('DomPDF fallback generation failed for Certificates. Error: ' . $dompdfException->getMessage());
                return back()->with('error', 'Failed to generate PDF download. Details: ' . $dompdfException->getMessage());
            }
        }
    }

    /**
     * Render each selected card as an individual high-DPI PNG and stream a ZIP.
     * Built for dedicated PVC ID-card printers (Evolis, Zebra, Fargo, …) which
     * import one card-size image per print job rather than an A4 sheet.
     *
     * All fronts render on ONE page (and all backs on another), so a fabric
     * batch parses fabric.js once for the whole selection — see renderCardSide().
     *
     * @param array<int, string>      $generatedDocs   per-person front HTML (classic pipeline)
     * @param array<int, string>      $labels          per-person filename bases (e.g. "Kabir Singh_ADM001")
     * @param array|null              $layoutOptions   resolved layout (carries card_w_mm/card_h_mm) or null
     * @param array<int, array>|null  $fabricDocs      per-person front fabric JSON, or null for classic
     * @param array<int, string>|null $backDocs        per-person back HTML, or null
     * @param array<int, array>|null  $fabricBackDocs  per-person back fabric JSON, or null
     */
    protected function generateCardImagesZip(
        Request $request,
        Certificate $template,
        array $generatedDocs,
        array $labels,
        ?array $layoutOptions,
        ?array $fabricDocs,
        ?array $backDocs,
        ?array $fabricBackDocs,
        string $backMode
    ): Response {
        // Card size drives the PNG dimensions. In grid mode the layout already
        // carries it (resolved through resolveCardSize, honouring a form
        // override); otherwise resolve it here the exact same way.
        if ($layoutOptions) {
            $cardW = (float) $layoutOptions['card_w_mm'];
            $cardH = (float) $layoutOptions['card_h_mm'];
        } else {
            [$cardW, $cardH] = $this->cardImposer()->resolveCardSize(
                $request->input('card_size'),
                $request->filled('custom_card_width_mm') ? (float) $request->input('custom_card_width_mm') : null,
                $request->filled('custom_card_height_mm') ? (float) $request->input('custom_card_height_mm') : null,
                $template->card_width_mm,
                $template->card_height_mm
            );
        }

        // Guard large batches without capping small ones.
        @set_time_limit(max(120, count($generatedDocs) * 3));

        try {
            $frontPngs = $this->renderCardSide($cardW, $cardH, $generatedDocs, $fabricDocs);
            $backPngs = ($backMode !== 'none')
                ? $this->renderCardSide($cardW, $cardH, $backDocs, $fabricBackDocs)
                : [];
        } catch (\Throwable $e) {
            Log::error('Card image ZIP render failed: ' . $e->getMessage());

            return $this->imageZipError('Failed to render card images. ' . $e->getMessage());
        }

        if ($frontPngs === []) {
            return $this->imageZipError('No cards were rendered for the image download.');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'idcards_') . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);

            return $this->imageZipError('Could not create the image ZIP archive.');
        }

        $hasBacks = $backPngs !== [];
        foreach ($frontPngs as $i => $png) {
            $base = $this->cardFilename($i, $labels[$i] ?? null);
            $suffix = $hasBacks ? '_front' : '';
            $zip->addFromString("{$base}{$suffix}.png", $png);
            if ($hasBacks && isset($backPngs[$i])) {
                $zip->addFromString("{$base}_back.png", $backPngs[$i]);
            }
        }
        $zip->close();

        $zipName = Str::slug($template->name ?: 'id-cards') . '-images.zip';

        return response()->download($zipPath, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * A self-contained error page for the image-ZIP flow. The download submits to
     * the POST-only generate route (often in a new tab), so a redirect/back() would
     * bounce to that route as GET and 405 — return a readable page instead.
     */
    private function imageZipError(string $msg): Response
    {
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>Card images</title></head>'
            . '<body style="font-family:system-ui,Segoe UI,sans-serif;max-width:640px;margin:3rem auto;padding:0 1rem;color:#333">'
            . '<h2 style="color:#b91c1c;margin-bottom:.5rem">Could not generate card images</h2>'
            . '<p>' . e($msg) . '</p>'
            . '<p style="color:#666">Try selecting fewer cards, or use <strong>Download PDF</strong> instead. You can close this tab.</p>'
            . '</body></html>';

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Render one side (fronts OR backs) of every card to PNG bytes on ONE page.
     * Fabric docs → the canvas render page (fabric.js parsed once); classic
     * docs → base64-inlined HTML. Returns [card index => png bytes].
     *
     * @param array<int, string>|null $docs        classic HTML per card (ignored when $fabricDocs given)
     * @param array<int, array>|null  $fabricDocs  fabric JSON per card, or null for the classic pipeline
     * @return array<int, string>
     */
    private function renderCardSide(float $cardW, float $cardH, ?array $docs, ?array $fabricDocs): array
    {
        $count = $fabricDocs !== null ? count($fabricDocs) : count($docs ?? []);
        if ($count === 0) {
            return [];
        }

        $viewData = ['cardW' => $cardW, 'cardH' => $cardH, 'cards' => [], 'fabricRender' => null];
        $options = [
            'viewport'          => [(int) ceil($cardW * 96 / 25.4), (int) ceil($cardH * 96 / 25.4)],
            'deviceScaleFactor' => 3,   // ~288 DPI, matches _fabric_render's MULT
            'imageType'         => 'png',
            'timeout'           => 30,
            // Both pipelines flag readiness after their client-side fit runs.
            'waitForFunction'   => 'window.__cardsRendered === true',
        ];

        if ($fabricDocs !== null) {
            // Same offline sanitisation as generatePdfResponse(): inline local
            // assets as base64, http(s) pass through, everything else → pixel.
            $sanitise = fn (array $doc) => FabricCardData::mapSrcs($doc, fn (string $src) => $this->safePdfImageSrc($src));
            $viewData['fabricRender'] = [
                'docs'   => array_map($sanitise, array_values($fabricDocs)),
                'card_w' => $cardW,
                'card_h' => $cardH,
                'inline' => true,
            ];
        } else {
            $viewData['cards'] = array_map(fn ($html) => $this->convertImagesToBase64($html), array_values($docs));
        }

        $html = view('school.certificates.generate.cards_image_sheet', $viewData)->render();

        $selectors = array_map(
            fn ($i) => ".card-single[data-card-index=\"{$i}\"]",
            range(0, $count - 1)
        );

        $bytesBySelector = app(\App\Services\Pdf\PdfRenderer::class)->images($html, $selectors, $options);

        // Re-key selector => bytes back to card index.
        $out = [];
        foreach ($selectors as $i => $sel) {
            if (isset($bytesBySelector[$sel])) {
                $out[$i] = $bytesBySelector[$sel];
            }
        }

        return $out;
    }

    /**
     * Sort-preserving, collision-proof, unicode-safe filename base:
     * "01_Kabir_Singh_ADM001". The zero-padded index prevents collisions and
     * keeps selection order; an empty slug (an all-non-latin name) falls back to
     * "card-N" so the file is never just "01_".
     */
    private function cardFilename(int $index, ?string $label): string
    {
        $seq = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        $slug = $label !== null ? Str::slug($label) : '';
        if ($slug === '') {
            $slug = 'card-' . ($index + 1);
        }

        return "{$seq}_{$slug}";
    }
}
