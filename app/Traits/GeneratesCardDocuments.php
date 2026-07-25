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
 * fabric Strategy-B per-person rendering, Browsershot PDF with DomPDF fallback.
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
     * Sanitise a fabric-JSON image src for the Browsershot page. Because that
     * page is loaded via a temp file (bypassing Browsershot's HTML scan), only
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
     * Shared tail of the generation flows: preview page or PDF download.
     *
     * $extras: fabricDocs (per-person fabric JSON), backDocs (per-person back
     * HTML), fabricBackDocs (per-person back fabric JSON), pdfAction (route the
     * preview's "Download PDF" form posts to — defaults to the student flow).
     */
    protected function respondWithDocuments(Request $request, Certificate $template, array $generatedDocs, array $extras = []): Response
    {
        $layoutOptions = $request->generation_mode === 'id_card_grid'
            ? $this->impositionOptions($request, $template)
            : null;

        $fabricDocs = $extras['fabricDocs'] ?? null;
        $backDocs = $extras['backDocs'] ?? null;
        $fabricBackDocs = $extras['fabricBackDocs'] ?? null;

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

        if ($request->output_type === 'pdf') {
            $orientation = $request->input('pdf_orientation', 'portrait');
            return $this->generatePdfResponse(
                $generatedDocs, $template->name, $request->generation_mode, $orientation,
                $layoutOptions, $fabricDocs, $backDocs, $fabricBackDocs, $backMode
            );
        }

        $imposition = null;
        $fabricRender = null;
        if ($layoutOptions) {
            [$imposition, $fabricRender] = $this->buildImposition(
                $generatedDocs, $fabricDocs, $backDocs, $fabricBackDocs, $backMode, $layoutOptions, false
            );
        }

        return response()->view('school.certificates.generate.preview', [
            'generatedDocs' => $generatedDocs,
            'generation_mode' => $request->generation_mode,
            'imposition' => $imposition,
            'fabricRender' => $fabricRender,
            'params' => $request->all(),
            'pdfAction' => $extras['pdfAction'] ?? null,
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
     * Generate PDF response using Spatie Browsershot with DomPDF fallback.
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

        // 2b. Fabric templates get a canvas-based Browsershot page instead:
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

        // 3. Try Spatie Browsershot
        $tempHtmlFile = null;
        try {
            if ($isFabricPage) {
                // The inlined fabric.js library trips Browsershot::html()'s
                // unsafe-substring scan ('file:', '\\\\' appear in minified JS),
                // so the page is loaded from a temp file instead. Image srcs are
                // sanitised by safePdfImageSrc() since this bypasses the scan.
                $tempHtmlFile = tempnam(sys_get_temp_dir(), 'bshot_') . '.html';
                file_put_contents($tempHtmlFile, $browsershotHtml);
                $browsershot = (new \Spatie\Browsershot\Browsershot)->setHtmlFromFilePath($tempHtmlFile);
            } else {
                $browsershot = \Spatie\Browsershot\Browsershot::html($browsershotHtml);
            }
            $this->configureBrowsershot($browsershot);

            if ($isFabricPage) {
                // Wait for the client-side fabric render to finish
                $browsershot->waitForFunction('window.__cardsRendered === true');
            }

            if ($imposition) {
                // Sheet geometry is fully described by the imposition layout: zero
                // margins and exact paper format so mm positions land precisely.
                $browsershot->format(strtoupper($imposition['paper']))->margins(0, 0, 0, 0);
                if ($imposition['orientation'] === 'landscape') {
                    $browsershot->landscape();
                }
            } elseif ($isLandscape) {
                $browsershot->landscape();
            }

            $pdfContent = $browsershot->pdf();

            if ($tempHtmlFile) {
                @unlink($tempHtmlFile);
            }

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');

        } catch (\Exception $e) {
            if ($tempHtmlFile) {
                @unlink($tempHtmlFile);
            }
            Log::warning('Browsershot PDF generation failed for Certificates. Falling back to DomPDF. Error: ' . $e->getMessage());

            // 4. Fallback to Barryvdh DomPDF
            try {
                if ($imposition) {
                    $pdf = Pdf::loadHTML($pdfHtml)
                        ->setPaper($imposition['paper'], $imposition['orientation']);
                } else {
                    $pdf = Pdf::loadHTML($pdfHtml)
                        ->setPaper('a4', $isLandscape ? 'landscape' : 'portrait');
                }

                return $pdf->download($filename);
            } catch (\Exception $dompdfException) {
                Log::error('DomPDF fallback generation failed for Certificates. Error: ' . $dompdfException->getMessage());
                return back()->with('error', 'Failed to generate PDF download. Details: ' . $dompdfException->getMessage());
            }
        }
    }
}
