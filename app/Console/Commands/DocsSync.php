<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Regenerates the reference pages of the customer documentation from the code
 * that actually decides the behaviour.
 *
 * The rule for these pages: nobody edits them by hand. Anything a human writes
 * in the generated files is lost on the next run — which is the point, because
 * a hand-maintained requirements list drifts from reality within one release.
 *
 * Run after any change to the sources listed in each section, and before
 * cutting a release.
 */
class DocsSync extends Command
{
    protected $signature = 'docs:sync
                            {--out= : Docs root (defaults to ../project-docs)}';

    protected $description = 'Generate the reference documentation pages from code';

    public function handle(): int
    {
        $out = $this->option('out') ?: base_path('../project-docs');

        if (!is_dir($out)) {
            $this->error("Docs folder not found: {$out}");
            $this->line('Pass --out=/path/to/project-docs if it lives elsewhere.');

            return self::FAILURE;
        }

        $written = [];
        $written[] = $this->writeServerRequirements($out);

        $this->newLine();
        foreach ($written as $path) {
            $this->info('Wrote ' . $path);
        }
        $this->newLine();
        $this->line('Now rebuild the docs site:  cd project-docs && npm run build');

        return self::SUCCESS;
    }

    /**
     * install/server-requirements.md — from config/system_requirements.php,
     * the same manifest the Compatibility Matrix checks against, so the page
     * and the in-app check can never disagree.
     */
    private function writeServerRequirements(string $out): string
    {
        $req = config('system_requirements');

        $php = $req['php'] ?? [];
        // The manifest carries full semver ("8.3.0") because version_compare needs
        // it; humans reading a hosting panel only ever see "8.3".
        $min = $this->humanVersion($php['min_version'] ?? '');
        $tested = $this->humanVersion($php['tested_up_to'] ?? '');
        $unsupported = $this->humanVersion($php['unsupported_from'] ?? '');

        $md = $this->frontMatter('Server requirements', [
            'backend-web/config/system_requirements.php',
        ]);

        $md .= <<<MD
        # Server requirements

        > What your hosting must provide. Your installation checks every item on this
        > page for you — see **Sidebar → Server & Health → Server Health**, which
        > reports anything missing in plain language.

        ::: tip You do not have to check these by hand
        Install first, then open the **Compatibility Matrix** on the Server Health
        page. It tests this exact list against your server and tells you what to
        change in your hosting panel.
        :::

        ## PHP


        MD;

        $md .= "| | |\n| --- | --- |\n";
        $md .= "| **Minimum version** | PHP {$min} |\n";
        if ($tested !== '') {
            $md .= "| **Tested up to** | PHP {$tested} |\n";
        }
        if ($unsupported !== '') {
            $md .= "| **Not supported** | PHP {$unsupported} and newer |\n";
        }

        $md .= "\n::: danger Choose the right PHP version before installing\n";
        $md .= "Set PHP to **{$min} or {$tested}** in your hosting panel. Anything older will\n";
        $md .= "not run, and **PHP {$unsupported} and above is not supported yet** — it has not\n";
        $md .= "been tested against this release.\n\n";
        $md .= "In hPanel this is **Advanced → PHP Configuration**. In cPanel it is\n";
        $md .= "**Select PHP Version** or **MultiPHP Manager**.\n:::\n\n";

        // --- Required extensions -------------------------------------------------
        $required = $req['extensions']['required'] ?? [];
        $md .= "## Required PHP extensions\n\n";
        $md .= "The system will not run without these. Almost every host enables them by\n";
        $md .= "default; if one is missing you can usually tick it in the hosting panel.\n\n";
        $md .= $this->columns($required, 4);

        // --- Recommended extensions ---------------------------------------------
        $recommended = $req['extensions']['recommended'] ?? [];
        if ($recommended) {
            $md .= "\n## Optional PHP extensions\n\n";
            $md .= "Everything works without these — each one improves one specific thing.\n\n";
            $md .= "| Extension | What it adds |\n| --- | --- |\n";
            foreach ($recommended as $ext => $why) {
                $md .= "| `{$ext}` | {$why} |\n";
            }
        }

        // --- Functions -----------------------------------------------------------
        $fnRequired = $req['functions']['required'] ?? [];
        $fnOptional = $req['functions']['recommended'] ?? [];

        if ($fnRequired) {
            $md .= "\n## PHP functions that must not be disabled\n\n";
            $md .= "Some hosts disable these for security. If yours does, ask support to allow\n";
            $md .= "them for your account — each one is needed for the feature named.\n\n";
            $md .= "| Function | Needed for |\n| --- | --- |\n";
            foreach ($fnRequired as $fn => $why) {
                $md .= "| `{$fn}` | {$why} |\n";
            }
        }

        if ($fnOptional) {
            $md .= "\n| Optional function | Adds |\n| --- | --- |\n";
            foreach ($fnOptional as $fn => $why) {
                $md .= "| `{$fn}` | {$why} |\n";
            }
        }

        // --- Writable paths ------------------------------------------------------
        $paths = $req['writable_paths'] ?? [];
        if ($paths) {
            $md .= "\n## Folders that must be writable\n\n";
            $md .= "The web server needs to write into these. On shared hosting this is\n";
            $md .= "normally already the case.\n\n";
            foreach ($paths as $p) {
                $md .= "- `{$p}`\n";
            }
        }

        // --- php.ini -------------------------------------------------------------
        $ini = $req['ini'] ?? [];
        if ($ini) {
            $md .= "\n## PHP settings\n\n";
            $md .= "| Setting | Minimum | Why |\n| --- | --- | --- |\n";
            foreach ($ini as $key => $spec) {
                $label = $spec['label'] ?? '';
                $unit = isset($spec['unit']) ? ' ' . $spec['unit'] : '';
                $why = $spec['why'] ?? '';
                $md .= "| `{$key}` | {$label}{$unit} | {$why} |\n";
            }
        }

        $md .= "\n## Also required\n\n";
        $md .= "| | |\n| --- | --- |\n";
        $md .= "| **Database** | MySQL 8.0+ or MariaDB 10.5+ |\n";
        $md .= "| **Cron jobs** | One entry, running every minute — [see why](/install/cron-job) |\n";
        $md .= "| **Disk space** | About 2 GB to start, growing with photos and documents |\n";

        $md .= "\n---\n\n";
        $md .= "*This page is generated from the application's own requirements manifest, so\n";
        $md .= "it always matches what the Compatibility Matrix checks.*\n";

        $path = rtrim($out, "/\\") . '/install/server-requirements.md';
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $md);

        return $path;
    }

    /**
     * "8.3.0" => "8.3" — drop a trailing zero patch for display only.
     */
    private function humanVersion(string $version): string
    {
        return preg_replace('/^(\d+\.\d+)\.0$/', '$1', $version) ?? $version;
    }

    /**
     * Frontmatter carrying the generation date and the files this page came
     * from, so a reader (and future us) can see it is machine-written.
     *
     * @param list<string> $sources
     */
    private function frontMatter(string $title, array $sources): string
    {
        $md = "---\n";
        $md .= "title: {$title}\n";
        $md .= 'updated: ' . now()->toDateString() . "\n";
        $md .= "generated: true\n";
        $md .= "verified_by:\n";
        foreach ($sources as $s) {
            $md .= "  - {$s}\n";
        }
        $md .= "---\n\n";
        $md .= "<!-- GENERATED FILE — do not edit by hand.\n";
        $md .= "     Run `php artisan docs:sync` in backend-web to regenerate. -->\n\n";

        return $md;
    }

    /**
     * Render a flat list as an N-column markdown table — long code lists read
     * far better this way than as a single tall column.
     *
     * @param list<string> $items
     */
    private function columns(array $items, int $cols): string
    {
        $items = array_values($items);
        $md = str_repeat('| ', $cols) . "|\n" . str_repeat('| --- ', $cols) . "|\n";

        foreach (array_chunk($items, $cols) as $row) {
            $cells = array_map(static fn ($i) => '`' . $i . '`', $row);
            $cells = array_pad($cells, $cols, '');
            $md .= '| ' . implode(' | ', $cells) . " |\n";
        }

        return $md;
    }
}
