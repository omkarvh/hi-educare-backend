<?php

namespace App\Services\Pdf;

use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Drives Chrome directly over the DevTools Protocol from PHP — no Node.js, no
 * npm, no Puppeteer. Output is identical to the Browsershot path because both
 * ultimately issue the same CDP commands (Page.printToPDF / Page.captureScreenshot)
 * to the same browser.
 *
 * @see docs/pdf-engine-chrome-php-migration-plan.md
 */
class ChromeDriver implements PdfRenderer
{
    /** Cache key holding the shared browser's websocket URI + recycling counters. */
    private const PERSISTENT_KEY = 'pdf:chrome:persistent';

    public function name(): string
    {
        return 'chrome';
    }

    public function available(): bool
    {
        return $this->resolvedBinary() !== null;
    }

    /**
     * The binary that would ACTUALLY be used for the next render.
     *
     * Distinct from the configured path: a configured-but-missing path is
     * ignored in favour of auto-discovery (see binary()), so reporting
     * config('pdf.chrome.binary') to an operator can be actively misleading —
     * it may name a file that does not exist on a server that renders fine.
     */
    public function resolvedBinary(): ?string
    {
        if (($configured = $this->binary()) !== null) {
            return $configured;
        }

        try {
            $guess = (new \HeadlessChromium\AutoDiscover())->guessChromeBinaryPath();

            return is_file($guess) ? $guess : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function pdf(string $html, array $options = []): string
    {
        $o = RenderOptions::fromArray($options);

        return $this->onPage($html, $o, function (Page $page) use ($o) {
            [$paperW, $paperH] = $o->paperInches();
            [$top, $right, $bottom, $left] = $o->marginsInches();

            return $page->pdf([
                'landscape'       => $o->landscape,
                'printBackground' => $o->showBackground,
                'paperWidth'      => $paperW,
                'paperHeight'     => $paperH,
                'marginTop'       => $top,
                'marginRight'     => $right,
                'marginBottom'    => $bottom,
                'marginLeft'      => $left,
                'scale'           => $o->scale,
            ])->getRawBinary($o->timeoutMs());
        });
    }

    public function image(string $html, array $options = []): string
    {
        $o = RenderOptions::fromArray($options);

        return $this->onPage($html, $o, function (Page $page) use ($o) {
            return $page->screenshot([
                'format' => $o->imageType,
                'clip'   => $this->resolveClip($page, $o),
            ])->getRawBinary($o->timeoutMs());
        });
    }

    public function images(string $html, array $selectors, array $options = []): array
    {
        $o = RenderOptions::fromArray($options);

        return $this->onPage($html, $o, function (Page $page) use ($o, $selectors) {
            $out = [];

            foreach ($selectors as $selector) {
                $out[$selector] = $page->screenshot([
                    'format' => $o->imageType,
                    'clip'   => $this->clipForSelector($page, $selector, $o->deviceScaleFactor),
                    // The N cards are stacked on one page, so most lie below a
                    // card-height viewport; without this each clip past the fold
                    // would come back blank.
                    'captureBeyondViewport' => true,
                ])->getRawBinary($o->timeoutMs());
            }

            return $out;
        });
    }

    /**
     * Build the screenshot clip.
     *
     * The scale on the Clip is what replaces Browsershot's deviceScaleFactor().
     *
     * CAUTION: do NOT reach for Page::screenshotElement() here. It derives its
     * clip from Node::getClip(), which calls getPosition() with no argument and
     * therefore defaults to the CONTENT box — silently cropping padding and
     * borders off the result. Puppeteer's elementHandle.screenshot(), which
     * Browsershot's select() wraps, uses the BORDER box. On a 204x323 card with
     * 14px padding that is a 232x351 image versus a 204x323 one, with no error
     * raised either way. Always ask for 'border' explicitly.
     */
    private function resolveClip(Page $page, RenderOptions $o): Clip
    {
        if ($o->selector === null) {
            $clip = $page->getFullPageClip($o->timeoutMs());
            $clip->setScale($o->deviceScaleFactor);

            return $clip;
        }

        return $this->clipForSelector($page, $o->selector, $o->deviceScaleFactor);
    }

    /**
     * Border-box clip for a single element. Shared by the one-shot image() and
     * the batch images() so both crop identically (see the border-box caveat on
     * resolveClip).
     */
    private function clipForSelector(Page $page, string $selector, float $scale): Clip
    {
        $node = $page->dom()->querySelector($selector);
        if ($node === null) {
            throw new RuntimeException("Element \"{$selector}\" was not found on the rendered page.");
        }

        $pos = $node->getPosition('border');
        if ($pos === null) {
            throw new RuntimeException("Element \"{$selector}\" has no layout box (is it hidden?).");
        }

        return new Clip(
            $pos->getX(),
            $pos->getY(),
            $pos->getWidth(),
            $pos->getHeight(),
            $scale
        );
    }

    /**
     * Launch Chrome, load the page, run $capture, and tear everything down.
     *
     * The finally blocks are load-bearing: unlike Puppeteer, chrome-php does not
     * reap the browser for us. A leaked $browser on an exception path leaves a
     * resident Chrome process behind, and enough of those will exhaust a server's
     * memory. Every exit path from this method must close the browser.
     *
     * Returns whatever $capture returns — PDF/image bytes (string) for the
     * one-shot paths, or a selector => bytes map for the batch images() path.
     */
    private function onPage(string $html, RenderOptions $o, callable $capture): mixed
    {
        [$browser, $ownsBrowser] = $this->acquireBrowser($o);
        $tempFile = null;

        try {
            $page = $browser->createPage();

            try {
                if ($o->viewport !== null) {
                    $page->setViewport($o->viewport[0], $o->viewport[1]);
                }

                $tempFile = $this->loadHtml($page, $html, $o);
                $this->awaitReady($page, $o);

                return $capture($page);
            } finally {
                // Always close the PAGE. In persistent mode this is the only
                // cleanup that happens — a leaked tab is a leaked renderer
                // process that survives every later render.
                $page->close();
            }
        } finally {
            // Only close the BROWSER when this render owns it. In persistent
            // mode Browser::close() would send Browser.close and kill the
            // shared instance out from under every other worker.
            if ($ownsBrowser) {
                $browser->close();
            }

            if ($tempFile !== null) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * @return array{0: Browser, 1: bool} [browser, caller must close it]
     */
    private function acquireBrowser(RenderOptions $o): array
    {
        if (config('pdf.chrome.mode') !== 'persistent') {
            return [$this->launch($o), true];
        }

        try {
            return [$this->persistentBrowser($o), false];
        } catch (\Throwable $e) {
            // Never let the shared-browser bookkeeping take rendering down with
            // it — fall back to a private browser for this one render.
            Log::warning('PDF engine: persistent browser unavailable, falling back to a per-render launch. '.$e->getMessage());
            $this->forgetPersistentState();

            return [$this->launch($o), true];
        }
    }

    /**
     * Connect to the shared browser, launching or recycling it as needed.
     */
    private function persistentBrowser(RenderOptions $o): Browser
    {
        $state = Cache::get(self::PERSISTENT_KEY);

        if (is_array($state) && isset($state['uri'])) {
            if ($this->withinBudget($state)) {
                try {
                    $browser = BrowserFactory::connectToBrowser($state['uri']);
                    $state['renders'] = ($state['renders'] ?? 0) + 1;
                    $this->putPersistentState($state);

                    return $browser;
                } catch (\Throwable) {
                    // Dead or stale socket — drop it and launch a fresh one.
                    $this->forgetPersistentState();
                }
            } else {
                $this->retire($state);
            }
        }

        return $this->launchPersistent($o);
    }

    private function launchPersistent(RenderOptions $o): Browser
    {
        // Serialise launches. Without this, N queue workers starting at once
        // each spawn their own keepAlive Chrome and all but one is orphaned
        // with nothing tracking it.
        $lock = Cache::lock(self::PERSISTENT_KEY.':lock', 60);
        $acquired = false;

        try {
            $acquired = $lock->block(20);
        } catch (\Throwable) {
            // Lock store unavailable or contended — proceed unserialised
            // rather than failing the render.
        }

        try {
            if ($acquired) {
                // Someone may have launched one while we waited.
                $state = Cache::get(self::PERSISTENT_KEY);
                if (is_array($state) && isset($state['uri']) && $this->withinBudget($state)) {
                    try {
                        $browser = BrowserFactory::connectToBrowser($state['uri']);
                        $state['renders'] = ($state['renders'] ?? 0) + 1;
                        $this->putPersistentState($state);

                        return $browser;
                    } catch (\Throwable) {
                        $this->forgetPersistentState();
                    }
                }
            }

            $browser = $this->launch($o, true);

            $this->putPersistentState([
                'uri'        => $browser->getSocketUri(),
                'started_at' => time(),
                'renders'    => 1,
            ]);

            return $browser;
        } finally {
            if ($acquired) {
                try {
                    $lock->release();
                } catch (\Throwable) {
                    // best effort
                }
            }
        }
    }

    private function withinBudget(array $state): bool
    {
        $maxRenders = (int) config('pdf.chrome.persistent.max_renders', 200);
        $maxLifetime = (int) config('pdf.chrome.persistent.max_lifetime', 3600);

        return ($state['renders'] ?? 0) < $maxRenders
            && (time() - ($state['started_at'] ?? 0)) < $maxLifetime;
    }

    /** Gracefully shut down a shared browser that has used up its budget. */
    private function retire(array $state): void
    {
        try {
            BrowserFactory::connectToBrowser($state['uri'])->close();
        } catch (\Throwable) {
            // Already gone — nothing to retire.
        }

        $this->forgetPersistentState();
    }

    /**
     * Shut down the shared browser, if any. Used by `artisan pdf:chrome --stop`
     * and before deploys/updates.
     */
    public function shutdownPersistent(): bool
    {
        $state = Cache::get(self::PERSISTENT_KEY);

        if (!is_array($state) || !isset($state['uri'])) {
            return false;
        }

        $this->retire($state);

        return true;
    }

    /** @return array{mode: string, running: bool, uri: ?string, renders: int, age: int} */
    public function persistentStatus(): array
    {
        $state = Cache::get(self::PERSISTENT_KEY);
        $running = false;

        if (is_array($state) && isset($state['uri'])) {
            try {
                BrowserFactory::connectToBrowser($state['uri']);
                $running = true;
            } catch (\Throwable) {
                $running = false;
            }
        }

        return [
            'mode'    => (string) config('pdf.chrome.mode'),
            'running' => $running,
            'uri'     => $state['uri'] ?? null,
            'renders' => (int) ($state['renders'] ?? 0),
            'age'     => isset($state['started_at']) ? time() - (int) $state['started_at'] : 0,
        ];
    }

    private function putPersistentState(array $state): void
    {
        $ttl = (int) config('pdf.chrome.persistent.max_lifetime', 3600) + 300;

        Cache::put(self::PERSISTENT_KEY, $state, $ttl);
    }

    private function forgetPersistentState(): void
    {
        Cache::forget(self::PERSISTENT_KEY);
    }

    private function launch(RenderOptions $o, bool $keepAlive = false): Browser
    {
        $binary = $this->binary();
        $factory = new BrowserFactory($binary);

        $options = [
            'headless'       => true,
            'noSandbox'      => (bool) config('pdf.chrome.no_sandbox', true),
            'startupTimeout' => (int) config('pdf.chrome.startup_timeout', 30),
            'envVariables'   => $this->childEnvironment(),
        ];

        if ($keepAlive) {
            // Survive this PHP process. chrome-php skips its
            // register_shutdown_function kill hook when keepAlive is set —
            // which also means it skips the temp-profile cleanup, hence the
            // fixed userDataDir below rather than a new temp dir per launch.
            $options['keepAlive'] = true;

            $profile = (string) config('pdf.chrome.persistent.user_data_dir');
            if ($profile !== '') {
                if (!is_dir($profile)) {
                    @mkdir($profile, 0755, true);
                }
                $options['userDataDir'] = $profile;
            }
        }

        $flags = (array) config('pdf.chrome.flags', []);
        if ($flags !== []) {
            $options['customFlags'] = $flags;
        }

        try {
            return $factory->createBrowser($options);
        } catch (\Throwable $e) {
            // "Devtools could not start" on its own says nothing about which
            // binary was tried or why — name both so the log is actionable.
            throw new RuntimeException(sprintf(
                'Could not start the browser (%s) using binary [%s]. %s',
                $e->getMessage(),
                $binary ?? 'auto-discovered',
                'Check that the binary exists, is executable by the web/queue user, '
                .'and that PDF_CHROME_ENV_PASSTHROUGH covers this platform.'
            ), 0, $e);
        }
    }

    /**
     * The environment handed to the Chrome child process.
     *
     * Chrome MUST NOT inherit Symfony's computed default environment here.
     * Process::getDefaultEnv() does `array_intersect_key(getenv(), $_SERVER)`
     * and then merges `$_ENV` on top — and once Laravel's Dotenv has populated
     * `$_ENV` with the .env file, that intersection can drop every real system
     * variable. Measured under `php artisan serve` on Windows: the child got 71
     * keys, all from .env, and *no* SystemRoot / PATH / TEMP. Chrome then fails
     * to initialise Winsock (WSA 10106/10108) and dies with the singularly
     * unhelpful "Cannot start http server for devtools".
     *
     * The same shape bites on Linux, where a php-fpm pool with a trimmed
     * environment leaves Chrome without HOME and it cannot write its profile —
     * the long-standing aaPanel/BT symptom.
     *
     * So: read the REAL process environment via getenv() and pass an explicit
     * allowlist. Values are never invented, only forwarded when present.
     */
    private function childEnvironment(): array
    {
        $keys = (array) config('pdf.chrome.env_passthrough', []);
        $env = [];

        foreach ($keys as $key) {
            $value = getenv($key);

            if ($value !== false) {
                $env[$key] = $value;
            }
        }

        return $env;
    }

    /**
     * Get the markup in front of Chrome.
     *
     * Large pages go via a temp file and file:// rather than one giant setHtml
     * message over the websocket — imposed ID-card sheets with base64-inlined
     * photos reach tens of MB. Returns the temp path to unlink, or null.
     */
    private function loadHtml(Page $page, string $html, RenderOptions $o): ?string
    {
        if ($o->htmlIsFilePath) {
            $this->navigateToFile($page, $html, $o);

            return null;
        }

        $limit = (int) config('pdf.chrome.inline_html_limit', 2 * 1024 * 1024);

        if (strlen($html) <= $limit) {
            $page->setHtml($html, $o->timeoutMs());

            return null;
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'pdfeng_').'.html';
        file_put_contents($tempFile, $html);
        $this->navigateToFile($page, $tempFile, $o);

        return $tempFile;
    }

    private function navigateToFile(Page $page, string $path, RenderOptions $o): void
    {
        $url = 'file://'.str_replace('\\', '/', $path);

        $page->navigate($url)->waitForNavigation(Page::LOAD, $o->timeoutMs());
    }

    /**
     * Block until the page says it is ready to capture.
     *
     * waitForSelector is the preferred signal — it is a single CDP wait. The
     * waitForFunction path exists because Browsershot offered one and the fabric
     * canvas pages still use it; chrome-php has no arbitrary-predicate wait, so
     * it is polled.
     */
    private function awaitReady(Page $page, RenderOptions $o): void
    {
        if ($o->waitForSelector !== null) {
            $page->waitUntilContainsElement($o->waitForSelector, $o->timeoutMs());
        }

        if ($o->waitForFunction === null) {
            return;
        }

        $deadline = microtime(true) + $o->timeout;

        do {
            if ((bool) $page->evaluate($o->waitForFunction)->getReturnValue()) {
                return;
            }

            usleep(50_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException(
            "Timed out after {$o->timeout}s waiting for: {$o->waitForFunction}"
        );
    }

    /**
     * The configured Chrome binary, or null to let chrome-php auto-discover one.
     *
     * A configured-but-missing path is treated as "not configured" rather than as
     * an error. That is deliberate parity with the old
     * HandlesPdfAssets::configureBrowsershot(), which only called setChromePath()
     * when file_exists() passed — so a server carrying a stale
     * BROWSERSHOT_CHROME_PATH (an aaPanel Node upgrade, a restored .env from a
     * different box) kept rendering instead of breaking. Same here.
     */
    private function binary(): ?string
    {
        $binary = config('pdf.chrome.binary');

        return is_string($binary) && $binary !== '' && is_file($binary) ? $binary : null;
    }
}
