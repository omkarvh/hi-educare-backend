<?php

namespace App\Checks;

use App\Traits\HandlesPdfAssets;
use Spatie\Browsershot\Browsershot;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Renders a tiny real PDF through the exact same Browsershot pipeline the
 * fee receipts / marksheets / certificates use (same trait, same binaries).
 *
 * Why it matters: the app silently falls back to DomPDF when Browsershot
 * fails, so Chromium breakage is invisible until someone reads the logs —
 * and the context differs per caller (queue workers run under supervisor
 * with a full CLI environment; web requests run under php-fpm, often with
 * a restricted HOME/env on aaPanel/BT servers). Scheduler runs of this
 * check test the CLI context; "Run Now" from the Health page tests the
 * php-fpm context — comparing the two pinpoints where Chromium breaks.
 */
class BrowsershotCheck extends Check
{
    use HandlesPdfAssets;

    public function run(): Result
    {
        $this->label('PDF Engine (Browsershot)');

        // Configured binaries that silently fall through when missing —
        // surface that explicitly instead of a generic Chrome error.
        $missing = [];
        foreach (['node_path', 'npm_path', 'chrome_path'] as $key) {
            $path = config("browsershot.{$key}");
            if (!empty($path) && !file_exists($path)) {
                $missing[] = "{$key} = {$path}";
            }
        }
        if ($missing) {
            return Result::make()
                ->failed('Configured binary path(s) do not exist: ' . implode(' | ', $missing))
                ->meta(['missing_paths' => $missing]);
        }

        try {
            $browsershot = Browsershot::html('<html><body><h1>Health check</h1></body></html>');
            $this->configureBrowsershot($browsershot);
            $pdf = $browsershot->timeout(60)->pdf();

            if (strlen($pdf) < 100) {
                return Result::make()->failed('Chromium ran but returned an empty PDF.');
            }

            return Result::make()->ok(sprintf(
                'Rendered a test PDF (%s KB) via Chromium in this context (%s).',
                number_format(strlen($pdf) / 1024, 1),
                app()->runningInConsole() ? 'CLI/scheduler' : 'web/php-fpm'
            ));
        } catch (\Throwable $e) {
            // Keep the FULL error in meta — Symfony's process exception embeds
            // Chromium's real stderr, which log viewers usually truncate.
            return Result::make()
                ->failed('Browsershot failed in ' . (app()->runningInConsole() ? 'CLI/scheduler' : 'web/php-fpm')
                    . ' context: ' . \Illuminate\Support\Str::limit($e->getMessage(), 500))
                ->meta([
                    'context'    => app()->runningInConsole() ? 'cli' : 'php-fpm',
                    'full_error' => $e->getMessage(),
                ]);
        }
    }
}
