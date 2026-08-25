<?php

namespace App\Services\Pdf;

/**
 * One seam for every HTML→PDF and HTML→image render in the panel.
 *
 * Implementations must be interchangeable: same HTML + same options => same
 * bytes. Callers keep their own DomPDF fallbacks; a driver signals failure by
 * throwing, never by returning empty output.
 *
 * @see docs/pdf-engine-chrome-php-migration-plan.md
 */
interface PdfRenderer
{
    /**
     * Render HTML to PDF bytes.
     *
     * @param  string  $html     markup, or a path to an .html file when the
     *                           'htmlIsFilePath' option is set
     * @param  array   $options  see RenderOptions
     *
     * @throws \Throwable when the engine is unavailable or rendering fails
     */
    public function pdf(string $html, array $options = []): string;

    /**
     * Render HTML to image bytes (PNG by default).
     *
     * @throws \Throwable
     */
    public function image(string $html, array $options = []): string;

    /**
     * Load $html once, then screenshot each selector in $selectors — the batch
     * primitive behind the ID-card image export. Loading and any ready-wait
     * happen a single time; only the clip changes per selector, so an N-card
     * fabric page parses fabric.js once instead of N times.
     *
     * The per-selector $options['selector'] is ignored — the selector list is
     * authoritative. Everything else (deviceScaleFactor, viewport, imageType,
     * waitForFunction, timeout) applies to every capture.
     *
     * @param  string[]  $selectors  CSS selectors, one clip per entry
     * @return array<string, string> selector => raw image bytes
     *
     * @throws \Throwable when the engine is unavailable or a selector is missing
     */
    public function images(string $html, array $selectors, array $options = []): array;

    /**
     * Is this engine usable right now? Cheap, filesystem-only — never launches a
     * browser. Used to gate UI affordances, not as a correctness guarantee.
     */
    public function available(): bool;

    /** Short identifier for logs and the health check: 'chrome' | 'browsershot'. */
    public function name(): string;
}
