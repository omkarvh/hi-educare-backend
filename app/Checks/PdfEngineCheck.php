<?php

namespace App\Checks;

use App\Services\Pdf\ChromeDriver;
use App\Services\Pdf\PdfRenderer;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Renders a real PDF through the exact pipeline fee receipts, marksheets,
 * datesheets, timetables and ID cards use — same driver, same binary, same
 * options.
 *
 * Why it matters: every one of those callers silently falls back to DomPDF when
 * the browser engine fails, so a broken Chrome shows up as slightly worse PDFs
 * and nothing else. This check is what turns that into a visible failure.
 *
 * Context matters as much as the result. Queue workers run under supervisor with
 * a full CLI environment; web requests run under php-fpm, often with a trimmed
 * environment on aaPanel/BT servers. Scheduler runs of this check exercise the
 * CLI context; "Run Now" from the Health page exercises the php-fpm one —
 * comparing the two is how you find an environment problem rather than a
 * Chrome problem.
 */
class PdfEngineCheck extends Check
{
    public function run(): Result
    {
        $renderer = app(PdfRenderer::class);
        $driver = $renderer->name();
        $context = app()->runningInConsole() ? 'CLI/scheduler' : 'web/php-fpm';

        $this->label('PDF Engine');

        $meta = [
            'driver'  => $driver,
            'context' => app()->runningInConsole() ? 'cli' : 'php-fpm',
        ];

        // Configured binaries that silently fall through when missing — name
        // them explicitly rather than leaving a generic "could not launch".
        $missing = [];
        foreach ($this->expectedBinaries($driver) as $label => $path) {
            if (!empty($path) && !file_exists($path)) {
                $missing[] = "{$label} = {$path}";
            }
        }
        $meta['missing_paths'] = $missing;

        $configDrift = false;

        if ($renderer instanceof ChromeDriver) {
            $configured = (string) config('pdf.chrome.binary');
            $effective = $renderer->resolvedBinary();

            $meta['mode'] = (string) config('pdf.chrome.mode');
            $meta['configured_binary'] = $configured !== '' ? $configured : '(none — auto-discover)';
            $meta['effective_binary'] = $effective ?? '(none found)';

            // A configured path that does not exist is ignored in favour of
            // auto-discovery, so rendering still works — but it is config drift
            // worth surfacing (a restored .env, an aaPanel upgrade that moved
            // the binary) rather than leaving to be discovered later.
            $configDrift = $configured !== '' && !is_file($configured) && $effective !== null;

            if ($meta['mode'] === 'persistent') {
                $status = $renderer->persistentStatus();
                $meta['shared_browser'] = $status['running'] ? 'running' : 'not running';
                $meta['shared_renders'] = $status['renders'];
                $meta['shared_age_s'] = $status['age'];
            }
        }

        if (!$renderer->available()) {
            return Result::make()
                ->failed('No usable PDF engine in '.$context.'.'
                    .($missing ? ' Missing: '.implode(' | ', $missing) : '')
                    .' PDFs are degrading to DomPDF.')
                ->meta($meta);
        }

        try {
            $started = microtime(true);
            $pdf = $renderer->pdf(
                '<html><body><h1>Health check</h1></body></html>',
                ['timeout' => 60]
            );
            $ms = (microtime(true) - $started) * 1000;

            $meta['bytes'] = strlen($pdf);
            $meta['ms'] = (int) $ms;

            if (strlen($pdf) < 100 || !str_starts_with($pdf, '%PDF')) {
                return Result::make()
                    ->failed('The '.$driver.' engine ran but did not return a valid PDF.')
                    ->meta($meta);
            }

            $summary = sprintf(
                'Rendered a test PDF (%s KB in %d ms) via the %s engine in this context (%s).',
                number_format(strlen($pdf) / 1024, 1),
                (int) $ms,
                $driver,
                $context
            );

            if ($configDrift) {
                return Result::make()
                    ->warning($summary.' NOTE: PDF_CHROME_PATH points at a file that does not'
                        .' exist, so auto-discovery is being used instead — update or clear it.')
                    ->meta($meta);
            }

            return Result::make()->ok($summary)->meta($meta);
        } catch (\Throwable $e) {
            // Keep the FULL error in meta — the underlying process exception
            // embeds Chrome's real stderr, which log viewers usually truncate,
            // and that stderr is where the actual cause lives.
            $meta['full_error'] = $e->getMessage();

            return Result::make()
                ->failed('PDF engine ('.$driver.') failed in '.$context.' context: '
                    .\Illuminate\Support\Str::limit($e->getMessage(), 500))
                ->meta($meta);
        }
    }

    /**
     * Paths this driver depends on, so a missing one is named rather than
     * surfacing as an opaque launch failure.
     */
    private function expectedBinaries(string $driver): array
    {
        if ($driver === 'browsershot') {
            return [
                'node_path'   => config('browsershot.node_path'),
                'npm_path'    => config('browsershot.npm_path'),
                'chrome_path' => config('browsershot.chrome_path'),
            ];
        }

        return ['chrome binary' => config('pdf.chrome.binary')];
    }
}
