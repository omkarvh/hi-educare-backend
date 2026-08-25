<?php

declare(strict_types=1);

namespace App\Services\Nsfw;

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Page;
use Illuminate\Support\Facades\Log;

/**
 * Server-side NSFW scan engine that drives the SAME self-contained nsfwjs.min.js
 * inside the platform's existing headless Chrome (the PDF engine's browser). No
 * npm, no tfjs version hazard, no native `canvas` build — it works wherever the
 * PDF engine works.
 *
 * It loads a tiny harness page (route `nsfw.harness`) that loads the model once,
 * then feeds each image in as a base64 data URL and polls the verdict back.
 */
class NsfwChromeEngine
{
    /** Chrome is usable if the PDF engine's binary resolves. */
    public function available(): bool
    {
        return (new \App\Services\Pdf\ChromeDriver())->resolvedBinary() !== null;
    }

    /**
     * Classify a batch of absolute image paths.
     *
     * @param array<int, string> $paths absolute filesystem paths
     * @return array<string, array{unsafe?: float, labels?: array<string,float>, error?: string}>
     *         keyed by input path
     */
    public function scan(array $paths): array
    {
        if ($paths === []) {
            return [];
        }

        $binary  = (new \App\Services\Pdf\ChromeDriver())->resolvedBinary();
        $factory = new BrowserFactory($binary);

        $browser = $factory->createBrowser([
            'headless'       => true,
            'noSandbox'      => (bool) config('pdf.chrome.no_sandbox', true),
            'startupTimeout' => (int) config('pdf.chrome.startup_timeout', 30),
            'envVariables'   => $this->childEnvironment(),
            'customFlags'    => (array) config('pdf.chrome.flags', []),
        ]);

        $results = [];

        try {
            $page = $browser->createPage();
            try {
                $page->navigate(route('nsfw.harness'))->waitForNavigation(Page::LOAD, 30000);

                if (!$this->awaitModel($page)) {
                    $err = (string) ($page->evaluate('window.__nsErr')->getReturnValue() ?? 'model did not load');
                    throw new \RuntimeException('NSFW model failed to load in Chrome: ' . $err);
                }

                foreach ($paths as $path) {
                    $results[$path] = $this->classifyOne($page, $path);
                }
            } finally {
                $page->close();
            }
        } finally {
            $browser->close();
        }

        return $results;
    }

    /** @return array{unsafe?: float, labels?: array<string,float>, error?: string} */
    private function classifyOne(Page $page, string $path): array
    {
        try {
            if (!is_file($path)) {
                return ['error' => 'file not found'];
            }

            $bytes = @file_get_contents($path);
            if ($bytes === false) {
                return ['error' => 'unreadable'];
            }

            $mime    = $this->mimeFor($path);
            $dataUrl = 'data:' . $mime . ';base64,' . base64_encode($bytes);

            // Fire the async classify; the harness stores JSON on window.__nsResult.
            $page->evaluate('window.__nsClassify(' . json_encode($dataUrl) . ')');

            $json = $this->poll($page, 'window.__nsResult', 15.0);
            if ($json === null) {
                return ['error' => 'timed out'];
            }

            $decoded = json_decode((string) $json, true);
            if (!is_array($decoded)) {
                return ['error' => 'bad verdict'];
            }

            return $decoded;
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Wait until the harness reports the model is loaded. */
    private function awaitModel(Page $page, float $timeout = 40.0): bool
    {
        $deadline = microtime(true) + $timeout;
        do {
            if ((bool) $page->evaluate('window.__nsReady === true')->getReturnValue()) {
                return true;
            }
            if ($page->evaluate('window.__nsErr')->getReturnValue()) {
                return false;
            }
            usleep(100_000);
        } while (microtime(true) < $deadline);

        return false;
    }

    /** Poll a JS expression until it returns a non-null value or times out. */
    private function poll(Page $page, string $expr, float $timeout): mixed
    {
        $deadline = microtime(true) + $timeout;
        do {
            $val = $page->evaluate($expr)->getReturnValue();
            if ($val !== null) {
                return $val;
            }
            usleep(80_000);
        } while (microtime(true) < $deadline);

        return null;
    }

    private function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'gif'          => 'image/gif',
            'bmp'          => 'image/bmp',
            default        => 'image/jpeg',
        };
    }

    /** Same env-passthrough the PDF ChromeDriver uses (see its childEnvironment()). */
    private function childEnvironment(): array
    {
        $env = [];
        foreach ((array) config('pdf.chrome.env_passthrough', []) as $key) {
            $value = getenv($key);
            if ($value !== false) {
                $env[$key] = $value;
            }
        }
        return $env;
    }
}
