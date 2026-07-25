<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class DownloadCdnDependencies extends Command
{
    protected $signature = 'assets:download-dependencies';
    protected $description = 'Downloads relative assets (fonts, images) for Leaflet, FontAwesome, Inter Font, and Summernote to make them fully work offline.';

    public function handle(): int
    {
        // 1. FontAwesome Fonts (Goes into public/webfonts because FA CSS references "../webfonts/")
        $faWebfontsDir = public_path('webfonts');
        if (!File::isDirectory($faWebfontsDir)) {
            File::makeDirectory($faWebfontsDir, 0755, true);
        }

        $faFonts = [
            'fa-solid-900.woff2', 'fa-solid-900.woff', 'fa-solid-900.ttf',
            'fa-regular-400.woff2', 'fa-regular-400.woff', 'fa-regular-400.ttf',
            'fa-brands-400.woff2', 'fa-brands-400.woff', 'fa-brands-400.ttf'
        ];

        $this->info("Downloading FontAwesome fonts...");
        foreach ($faFonts as $font) {
            $url = "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/webfonts/" . $font;
            $localPath = $faWebfontsDir . '/' . $font;
            if (!File::exists($localPath)) {
                $this->line("Downloading: $font");
                $response = Http::get($url);
                if ($response->successful()) {
                    File::put($localPath, $response->body());
                }
            }
        }

        // 2. Leaflet Images (Goes into public/local-cdn-cache/images/)
        $leafletImagesDir = public_path('local-cdn-cache/images');
        if (!File::isDirectory($leafletImagesDir)) {
            File::makeDirectory($leafletImagesDir, 0755, true);
        }

        $leafletImages = [
            'layers.png', 'layers-2x.png', 'marker-icon.png', 'marker-icon-2x.png', 'marker-shadow.png'
        ];

        $this->info("\nDownloading Leaflet images...");
        foreach ($leafletImages as $img) {
            $url = "https://unpkg.com/leaflet@1.9.4/dist/images/" . $img;
            $localPath = $leafletImagesDir . '/' . $img;
            if (!File::exists($localPath)) {
                $this->line("Downloading: $img");
                $response = Http::get($url);
                if ($response->successful()) {
                    File::put($localPath, $response->body());
                }
            }
        }

        // 3. Inter Variable & Static Font Files (Goes into public/local-cdn-cache/font-files/)
        $interFontsDir = public_path('local-cdn-cache/font-files');
        if (!File::isDirectory($interFontsDir)) {
            File::makeDirectory($interFontsDir, 0755, true);
        }

        $interFonts = [
            'InterVariable.woff2', 'InterVariable-Italic.woff2',
            'Inter-Thin.woff2', 'Inter-ThinItalic.woff2',
            'Inter-ExtraLight.woff2', 'Inter-ExtraLightItalic.woff2',
            'Inter-Light.woff2', 'Inter-LightItalic.woff2',
            'Inter-Regular.woff2', 'Inter-Italic.woff2',
            'Inter-Medium.woff2', 'Inter-MediumItalic.woff2',
            'Inter-SemiBold.woff2', 'Inter-SemiBoldItalic.woff2',
            'Inter-Bold.woff2', 'Inter-BoldItalic.woff2',
            'Inter-ExtraBold.woff2', 'Inter-ExtraBoldItalic.woff2',
            'Inter-Black.woff2', 'Inter-BlackItalic.woff2'
        ];

        $this->info("\nDownloading Inter Font files...");
        foreach ($interFonts as $font) {
            $url = "https://rsms.me/inter/font-files/" . $font . "?v=4.1";
            $localPath = $interFontsDir . '/' . $font;
            if (!File::exists($localPath)) {
                $this->line("Downloading: $font");
                $response = Http::get($url);
                if ($response->successful()) {
                    File::put($localPath, $response->body());
                }
            }
        }

        // 4. Summernote Fonts (Goes into public/local-cdn-cache/font/ because Summernote CSS references "font/")
        $summernoteFontDir = public_path('local-cdn-cache/font');
        if (!File::isDirectory($summernoteFontDir)) {
            File::makeDirectory($summernoteFontDir, 0755, true);
        }

        $summernoteFonts = [
            'summernote.woff2', 'summernote.woff', 'summernote.ttf'
        ];

        $this->info("\nDownloading Summernote fonts...");
        foreach ($summernoteFonts as $font) {
            $url = "https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/font/" . $font;
            $localPath = $summernoteFontDir . '/' . $font;
            if (!File::exists($localPath)) {
                $this->line("Downloading: $font");
                $response = Http::get($url);
                if ($response->successful()) {
                    File::put($localPath, $response->body());
                }
            }
        }

        $this->info("\nAll dependencies downloaded successfully!");
        return Command::SUCCESS;
    }
}
