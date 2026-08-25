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

        // 2. Match EVERY CSS url(...) reference, whatever property it sits in.
        //
        // This used to be anchored to `background-image:` only, which silently
        // missed the `background:` shorthand — and one surviving remote url()
        // is enough to wedge the whole render: headless Chrome waits on the
        // LOAD event, and under `artisan serve` (single-threaded) a same-host
        // fetch cannot be served while the current request is still open, so
        // the page never finishes loading and we burn the full timeout before
        // silently degrading to DomPDF. In production the same reference costs
        // a real network round-trip per render, and stalls outright if the URL
        // needs auth or a signed proxy.
        $content = preg_replace_callback(
            '/url\(\s*(["\']?)(?!data:|#)([^"\'()]+)\1\s*\)/i',
            function ($matches) {
                $base64 = $this->urlToBase64($matches[2]);

                return $base64 ? 'url(' . $base64 . ')' : $matches[0];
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

            // Last resort for any http(s) URL: resolve its PATH against local
            // public/ (or the storage symlink) regardless of host or scheme. The
            // branches above key on APP_URL, so they miss assets whose URL host
            // differs from APP_URL — e.g. a card rendered at http://127.0.0.1:8000
            // while APP_URL is http://localhost:8000, or http vs https. Inlining
            // these matters doubly for the client-side image export: a same-file
            // image left as a cross-origin URL taints the capture canvas.
            if (preg_match('#^https?://#i', $url)) {
                $path = parse_url($url, PHP_URL_PATH);
                if (is_string($path) && $path !== '') {
                    $candidates = [public_path(ltrim($path, '/'))];
                    if (str_starts_with($path, '/storage/')) {
                        $candidates[] = storage_path('app/public/' . ltrim(substr($path, strlen('/storage/')), '/'));
                    }
                    foreach ($candidates as $candidate) {
                        if (is_file($candidate)) {
                            $content = file_get_contents($candidate);
                            $mimeType = mime_content_type($candidate) ?: 'application/octet-stream';
                            return 'data:' . $mimeType . ';base64,' . base64_encode($content);
                        }
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('HandlesPdfAssets: Failed to convert image to base64: ' . $url . ' - ' . $e->getMessage());
            return null;
        }
    }
}
