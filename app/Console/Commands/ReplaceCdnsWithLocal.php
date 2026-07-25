<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ReplaceCdnsWithLocal extends Command
{
    protected $signature = 'assets:replace-cdns {--force : Actually execute and save the replacements}';
    protected $description = 'Surgically replaces CDN URLs in blade views and config/adminlte.php with local asset paths.';

    public function handle(): int
    {
        $viewsPath = resource_path('views');
        $configPath = config_path('adminlte.php');
        $isDryRun = !$this->option('force');

        if ($isDryRun) {
            $this->warn("RUNNING IN DRY-RUN MODE. No files will be modified. Run with --force to apply changes.\n");
        }

        $files = File::allFiles($viewsPath);
        $files[] = new \SplFileInfo($configPath);

        $totalReplacements = 0;
        $modifiedFiles = 0;

        foreach ($files as $fileInfo) {
            $filePath = $fileInfo->getPathname();
            if ($fileInfo->isDir() || ($fileInfo->getExtension() !== 'php' && $fileInfo->getFilename() !== 'adminlte.php')) {
                continue;
            }

            $content = File::get($filePath);
            $originalContent = $content;

            // Regex pattern to capture CDNs in href, src, or 'location' => '...'
            $pattern = '/(https?:)?\/\/[^\'"\s]+\.(?:css|js)(?:\?[^\'"\s]*)?|(?:\'location\'\s*=>\s*\'(\/\/[^\']+)\')|(?:https?:\/\/cdn\.jsdelivr\.net\/npm\/sweetalert2@8)/i';

            if (preg_match_all($pattern, $content, $matches)) {
                $urls = array_unique(array_filter(array_merge($matches[0], $matches[2] ?? [])));
                foreach ($urls as $url) {
                    // Extract clean URL & host
                    $cleanUrl = ltrim($url, '\'');
                    $cleanUrl = rtrim($cleanUrl, '\'');
                    
                    if (Str::contains($cleanUrl, 'location')) {
                        $cleanUrl = preg_replace("/'location'\s*=>\s*'/", '', $cleanUrl);
                    }
                    $cleanUrl = trim($cleanUrl, " ");

                    $parsed = parse_url(Str::startsWith($cleanUrl, '//') ? 'https:' . $cleanUrl : $cleanUrl);
                    if (!isset($parsed['path']) || !isset($parsed['host'])) {
                        continue;
                    }

                    $filename = basename($parsed['path']);
                    $filename = preg_replace('/@[^\/]+/', '', $filename);
                    $host = preg_replace('/[^a-zA-Z0-9]/', '-', $parsed['host']);
                    $localName = $host . '-' . $filename;

                    $localAssetUrl = "local-cdn-cache/" . $localName;

                    // Exclude google fonts and bunny fonts from automatic replacement
                    if (Str::contains($cleanUrl, ['fonts.googleapis.com', 'fonts.bunny.net'])) {
                        continue;
                    }

                    // Check if we have actually downloaded this asset locally
                    $fullLocalPath = public_path($localAssetUrl);
                    $exists = File::exists($fullLocalPath);
                    if ($exists) {
                        $totalReplacements++;
                        if ($isDryRun) {
                            $this->line("Would replace: <comment>{$cleanUrl}</comment> with <info>asset('{$localAssetUrl}')</info> in " . $fileInfo->getFilename());
                        } else {
                            if ($fileInfo->getFilename() === 'adminlte.php') {
                                // 1. Escape the target URL for regex matching
                                $escapedUrl = preg_quote($cleanUrl, '/');
                                
                                // 2. Match: 'asset' => false, followed by the specific 'location' => 'URL'
                                $patternToReplace = "/'asset'\s*=>\s*false,\s*'location'\s*=>\s*['\"]" . $escapedUrl . "['\"]/";
                                
                                // 3. Replace with: 'asset' => true, and 'location' => 'local-cdn-cache/...'
                                $replacement = "'asset' => true,\n                    'location' => '{$localAssetUrl}'";
                                
                                $content = preg_replace($patternToReplace, $replacement, $content);
                            } else {
                                $content = str_replace($url, "{{ asset('{$localAssetUrl}') }}", $content);
                            }
                        }
                    }
                }

                if (!$isDryRun && $content !== $originalContent) {
                    File::put($filePath, $content);
                    $modifiedFiles++;
                    $this->info("Updated: " . $fileInfo->getFilename());
                }
            }
        }

        $this->info("\nSummary: Found {$totalReplacements} replaceable CDN instances across the project.");
        if (!$isDryRun) {
            $this->info("Successfully modified {$modifiedFiles} files live.");
        }

        return Command::SUCCESS;
    }
}
