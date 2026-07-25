<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class DownloadAllCdnsOnly extends Command
{
    protected $signature = 'assets:download-cdns-only';
    protected $description = 'Scans the project for CDN links and downloads them without modifying any files.';

    public function handle(): int
    {
        $viewsPath = resource_path('views');
        $configPath = config_path('adminlte.php');
        $downloadDir = public_path('local-cdn-cache');

        if (!File::isDirectory($downloadDir)) {
            File::makeDirectory($downloadDir, 0755, true);
        }

        $urls = [];

        // 1. Scan blade files
        $bladeFiles = File::allFiles($viewsPath);
        $bladePattern = '/(?:href|src)=["\'](https?:\/\/[^"\']+\.(?:css|js)[^"\']*)["\']/i';

        foreach ($bladeFiles as $file) {
            if ($file->getExtension() !== 'php') continue;
            $content = File::get($file->getPathname());
            if (preg_match_all($bladePattern, $content, $matches)) {
                foreach ($matches[1] as $url) {
                    $urls[] = $url;
                }
            }
        }

        // 2. Scan adminlte config
        $configContent = File::get($configPath);
        $configPattern = "/'location'\s*=>\s*'(?:https?:)?\/\/([^']+)'/";
        if (preg_match_all($configPattern, $configContent, $matches)) {
            foreach ($matches[1] as $urlPath) {
                $urls[] = 'https://' . $urlPath;
            }
        }

        $urls = array_unique($urls);
        $this->info("Found " . count($urls) . " unique CDN URLs.");

        $downloadedCount = 0;
        $failedCount = 0;

        foreach ($urls as $url) {
            $parsed = parse_url($url);
            if (!isset($parsed['path'])) continue;
            
            $filename = basename($parsed['path']);
            // Clean filename
            $filename = preg_replace('/@[^\/]+/', '', $filename);
            
            // Generate a safe unique name
            $host = preg_replace('/[^a-zA-Z0-9]/', '-', $parsed['host']);
            $safeName = $host . '-' . $filename;
            
            $localPath = $downloadDir . '/' . $safeName;

            if (File::exists($localPath)) {
                $this->line("Already exists: $safeName");
                continue;
            }

            $this->info("Downloading: $url");
            try {
                $response = Http::timeout(15)->get($url);
                if ($response->successful()) {
                    File::put($localPath, $response->body());
                    $downloadedCount++;
                } else {
                    $this->error("Failed HTTP status for: $url");
                    $failedCount++;
                }
            } catch (\Exception $e) {
                $this->error("Exception for $url: " . $e->getMessage());
                $failedCount++;
            }
        }

        $this->info("Done. Downloaded: $downloadedCount, Failed: $failedCount.");
        
        return Command::SUCCESS;
    }
}
