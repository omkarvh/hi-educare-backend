<?php

namespace App\Services\Pdf;

use Spatie\Browsershot\Browsershot;

/**
 * The legacy PHP → node → Puppeteer → Chrome path, behind the same interface.
 *
 * This exists so `PDF_DRIVER=browsershot` is a genuine one-line rollback on any
 * server where the native driver misbehaves. It deliberately reproduces the old
 * HandlesPdfAssets::configureBrowsershot() behaviour move for move — including
 * the "skip the binary path if the file does not exist" fallthrough — because a
 * rollback that renders differently from what shipped is not a rollback.
 */
class BrowsershotDriver implements PdfRenderer
{
    public function name(): string
    {
        return 'browsershot';
    }

    public function available(): bool
    {
        $node = config('browsershot.node_path');

        if (is_string($node) && $node !== '' && is_file($node)) {
            return true;
        }

        // Fall back to node on PATH, the way the marksheet screen always has.
        $process = \Symfony\Component\Process\Process::fromShellCommandline('node -v');
        $process->run();

        return $process->isSuccessful();
    }

    public function pdf(string $html, array $options = []): string
    {
        $o = RenderOptions::fromArray($options);
        $shot = $this->make($html, $o);

        $shot->format(strtoupper($o->format))
            ->margins(...$o->margins)
            ->scale($o->scale);

        if ($o->showBackground) {
            $shot->showBackground();
        }
        if ($o->landscape) {
            $shot->landscape();
        }

        return $shot->pdf();
    }

    public function image(string $html, array $options = []): string
    {
        $o = RenderOptions::fromArray($options);
        $shot = $this->make($html, $o);

        if ($o->viewport !== null) {
            $shot->windowSize($o->viewport[0], $o->viewport[1]);
        }
        if ($o->deviceScaleFactor !== 1.0) {
            $shot->deviceScaleFactor((int) $o->deviceScaleFactor);
        }
        if ($o->selector !== null) {
            $shot->select($o->selector);
        }

        return $shot->setScreenshotType($o->imageType)->screenshot();
    }

    /**
     * Browsershot is one-screenshot-per-node-process, so there is no cheap
     * "load once, clip many" here — just loop image() with each selector. This
     * is only ever the fallback engine (PDF_DRIVER=browsershot), so paying N
     * node launches is acceptable; correctness matches the native driver.
     */
    public function images(string $html, array $selectors, array $options = []): array
    {
        $out = [];

        foreach ($selectors as $selector) {
            $out[$selector] = $this->image($html, array_merge($options, ['selector' => $selector]));
        }

        return $out;
    }

    /**
     * Shared construction: binaries, sandbox, source, and the ready-wait.
     *
     * Browsershot::html() runs an "unsafe substring" scan that minified fabric.js
     * trips ('file:' and backslash runs appear in the minified source), so any
     * caller handing us a file path keeps using setHtmlFromFilePath().
     */
    private function make(string $html, RenderOptions $o): Browsershot
    {
        $shot = $o->htmlIsFilePath
            ? (new Browsershot())->setHtmlFromFilePath($html)
            : Browsershot::html($html);

        foreach ([
            'node_path'   => 'setNodeBinary',
            'npm_path'    => 'setNpmBinary',
            'chrome_path' => 'setChromePath',
        ] as $key => $setter) {
            $path = config("browsershot.{$key}");

            if (! empty($path) && file_exists($path)) {
                $shot->{$setter}($path);
            }
        }

        $shot->noSandbox()->timeout($o->timeout);

        if ($o->waitForSelector !== null) {
            // Browsershot has no selector wait; express it as the same predicate.
            $shot->waitForFunction(
                sprintf('document.querySelector(%s) !== null', json_encode($o->waitForSelector))
            );
        } elseif ($o->waitForFunction !== null) {
            $shot->waitForFunction($o->waitForFunction);
        }

        return $shot;
    }
}
