<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait HandlesPdfAssets
{
    /**
     * Configure Spatie Browsershot binary paths and options centrally.
     *
     * @param \Spatie\Browsershot\Browsershot $browsershot
     * @return \Spatie\Browsershot\Browsershot
     */
    protected function configureBrowsershot(\Spatie\Browsershot\Browsershot $browsershot): \Spatie\Browsershot\Browsershot
    {
        $nodePath = config('browsershot.node_path');
        $npmPath = config('browsershot.npm_path');
        $chromePath = config('browsershot.chrome_path');

        if (!empty($nodePath) && file_exists($nodePath)) {
            $browsershot->setNodeBinary($nodePath);
        }
        if (!empty($npmPath) && file_exists($npmPath)) {
            $browsershot->setNpmBinary($npmPath);
        }
        if (!empty($chromePath) && file_exists($chromePath)) {
            $browsershot->setChromePath($chromePath);
        }

        return $browsershot->noSandbox()
            ->format('A4')
            ->margins(5, 5, 5, 5)
            ->showBackground();
    }

    /**
     * Convert image URLs in HTML content to base64 data URIs.
     * This ensures images are embedded directly and don't require network access,
     * which also bypasses Browsershot's "HtmlIsNotAllowedToContainFile" security restriction.
     */
    protected function convertImagesToBase64(string $content): string
    {
        // 1. Match all img src attributes
        $content = preg_replace_callback(
            '/<img([^>]*)src=["\']([^"\']+)["\']([^>]*)>/i',
            function ($matches) {
                $before = $matches[1];
                $src = $matches[2];
                $after = $matches[3];

                $base64 = $this->urlToBase64($src);
                if ($base64) {
                    return '<img' . $before . 'src="' . $base64 . '"' . $after . '>';
                }
                return $matches[0];
            },
            $content
        );

        // 2. Match CSS background-image: url(...) patterns
        $content = preg_replace_callback(
            '/background-image:\s*url\(["\']?([^"\'()]+)["\']?\)/i',
            function ($matches) {
                $src = $matches[1];
                $base64 = $this->urlToBase64($src);
                if ($base64) {
                    return 'background-image: url(' . $base64 . ')';
                }
                return $matches[0];
            },
            $content
        );

        return $content;
    }

    /**
     * Convert a URL or local path to base64 data URI.
     */
    protected function urlToBase64(string $url): ?string
    {
        try {
            // Cleanup URL
            $url = trim($url);

            // Handle storage URLs
            if (str_contains($url, '/storage/')) {
                $path = str_replace(url('/storage/'), '', $url);
                $path = str_replace('/storage/', '', $path);
                $fullPath = storage_path('app/public/' . $path);

                if (file_exists($fullPath)) {
                    $content = file_get_contents($fullPath);
                    $mimeType = mime_content_type($fullPath);
                    return 'data:' . $mimeType . ';base64,' . base64_encode($content);
                }
            }

            // Handle public folder URLs
            if (str_starts_with($url, url('/'))) {
                $path = str_replace(url('/'), '', $url);
                $fullPath = public_path($path);

                if (file_exists($fullPath)) {
                    $content = file_get_contents($fullPath);
                    $mimeType = mime_content_type($fullPath);
                    return 'data:' . $mimeType . ';base64,' . base64_encode($content);
                }
            }

            // Handle relative paths starting with /
            if (str_starts_with($url, '/')) {
                $fullPath = public_path($url);
                if (file_exists($fullPath)) {
                    $content = file_get_contents($fullPath);
                    $mimeType = mime_content_type($fullPath);
                    return 'data:' . $mimeType . ';base64,' . base64_encode($content);
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('HandlesPdfAssets: Failed to convert image to base64: ' . $url . ' - ' . $e->getMessage());
            return null;
        }
    }
}
