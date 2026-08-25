<?php

namespace App\Console\Commands;

use App\Services\Pdf\ChromeDriver;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Console\Command;

/**
 * Inspect and control the shared (persistent-mode) Chrome instance.
 *
 * Persistent mode deliberately outlives the request that started it, so it
 * needs an out-of-band way to look at and shut down — before a deploy, after
 * changing PDF_CHROME_* settings, or when a wedged browser needs recycling.
 */
class PdfChromeCommand extends Command
{
    protected $signature = 'pdf:chrome
                            {--stop    : Shut down the shared browser}
                            {--restart : Shut it down and start a fresh one}
                            {--test    : Render a throwaway PDF through the current engine}';

    protected $description = 'Inspect or control the PDF engine and its shared Chrome instance';

    public function handle(): int
    {
        $renderer = app(PdfRenderer::class);

        if (!$renderer instanceof ChromeDriver) {
            $this->warn("Active PDF driver is [{$renderer->name()}], not chrome — nothing to manage.");
            $this->line('Set PDF_DRIVER=chrome to use the native engine.');

            return self::SUCCESS;
        }

        if ($this->option('stop') || $this->option('restart')) {
            $this->line($renderer->shutdownPersistent()
                ? 'Shared browser shut down.'
                : 'No shared browser was running.');

            if (!$this->option('restart')) {
                return self::SUCCESS;
            }
        }

        $status = $renderer->persistentStatus();

        $this->newLine();
        $this->line('  <options=bold>PDF engine</>');
        $this->line('  driver         : chrome');
        $this->line('  mode           : '.$status['mode']);
        $this->line('  binary         : '.($renderer->resolvedBinary() ?? 'NONE FOUND'));
        $this->line('  available      : '.($renderer->available() ? 'yes' : 'NO'));

        if ($status['mode'] === 'persistent') {
            $this->line('  shared browser : '.($status['running'] ? 'running' : 'not running'));
            if ($status['running']) {
                $this->line('  renders served : '.$status['renders']
                    .' / '.config('pdf.chrome.persistent.max_renders'));
                $this->line('  age            : '.$status['age']
                    .'s / '.config('pdf.chrome.persistent.max_lifetime').'s');
            }
        }
        $this->newLine();

        if ($this->option('test') || $this->option('restart')) {
            $this->line('  Rendering a test PDF...');
            $start = microtime(true);

            try {
                $pdf = $renderer->pdf('<html><body><h1>pdf:chrome test</h1></body></html>');
                $this->info(sprintf('  OK — %s KB in %.0f ms',
                    number_format(strlen($pdf) / 1024, 1), (microtime(true) - $start) * 1000));
            } catch (\Throwable $e) {
                $this->error('  FAILED: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
