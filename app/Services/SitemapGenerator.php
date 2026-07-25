<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SitemapConfiguration;
use Illuminate\Support\Facades\Log;

class SitemapGenerator
{
    /**
     * Generate sitemap.xml and write to public directory.
     *
     * @return string Path to the generated file
     */
    public function generate(): string
    {
        $configs = SitemapConfiguration::where('is_enabled', true)->get();
        $urls = [];

        foreach ($configs as $config) {
            $urls = array_merge($urls, $this->getUrlsForContentType($config));
        }

        $xml = $this->buildXml($urls);
        $path = public_path('sitemap.xml');
        file_put_contents($path, $xml);

        // Store last generation timestamp
        Setting::updateOrCreate(
            ['key' => 'sitemap_last_generated'],
            ['value' => now()->toIso8601String()]
        );

        Log::info('Sitemap generated successfully', ['url_count' => count($urls), 'path' => $path]);

        return $path;
    }

    /**
     * Get URLs for a specific content type.
     *
     * @param SitemapConfiguration $config
     * @return array<int, array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function getUrlsForContentType(SitemapConfiguration $config): array
    {
        $urls = [];
        $appUrl = rtrim(config('app.url', 'https://example.com'), '/');

        switch ($config->content_type) {
            case 'homepage':
                $urls[] = [
                    'loc'        => $appUrl . '/',
                    'lastmod'    => now()->toW3cString(),
                    'changefreq' => $config->frequency,
                    'priority'   => number_format((float) $config->priority, 1),
                ];
                break;

            case 'blog':
                // Blog index page
                $urls[] = [
                    'loc'        => $appUrl . '/blog',
                    'lastmod'    => now()->toW3cString(),
                    'changefreq' => $config->frequency,
                    'priority'   => number_format((float) $config->priority, 1),
                ];

                // Individual blog posts
                $posts = BlogPost::published()
                    ->select('slug', 'updated_at')
                    ->orderBy('published_at', 'desc')
                    ->get();

                foreach ($posts as $post) {
                    $prefix = trim($config->url_prefix, '/');
                    $urls[] = [
                        'loc'        => $appUrl . '/' . $prefix . '/' . $post->slug,
                        'lastmod'    => $post->updated_at->toW3cString(),
                        'changefreq' => $config->frequency,
                        'priority'   => number_format((float) $config->priority, 1),
                    ];
                }
                break;

            case 'pages':
                $pages = Page::where('is_published', true)
                    ->select('slug', 'updated_at')
                    ->get();

                foreach ($pages as $page) {
                    $urls[] = [
                        'loc'        => $appUrl . '/' . $page->slug,
                        'lastmod'    => $page->updated_at->toW3cString(),
                        'changefreq' => $config->frequency,
                        'priority'   => number_format((float) $config->priority, 1),
                    ];
                }
                break;

            case 'schools':
                $urls[] = [
                    'loc'        => $appUrl . '/schools',
                    'lastmod'    => now()->toW3cString(),
                    'changefreq' => $config->frequency,
                    'priority'   => number_format((float) $config->priority, 1),
                ];
                break;

            case 'knowledge_base':
                // Check if the KnowledgeBaseArticle model exists
                if (class_exists(\App\Models\KnowledgeBaseArticle::class)) {
                    try {
                        $articles = \App\Models\KnowledgeBaseArticle::where('is_published', true)
                            ->select('slug', 'updated_at')
                            ->get();

                        foreach ($articles as $article) {
                            $prefix = trim($config->url_prefix, '/');
                            $urls[] = [
                                'loc'        => $appUrl . '/' . $prefix . '/' . $article->slug,
                                'lastmod'    => $article->updated_at->toW3cString(),
                                'changefreq' => $config->frequency,
                                'priority'   => number_format((float) $config->priority, 1),
                            ];
                        }
                    } catch (\Exception $e) {
                        Log::warning('Sitemap: Could not fetch knowledge base articles', ['error' => $e->getMessage()]);
                    }
                }
                break;
        }

        return $urls;
    }

    /**
     * Build the XML sitemap string.
     *
     * @param array<int, array{loc: string, lastmod: string, changefreq: string, priority: string}> $urls
     * @return string
     */
    private function buildXml(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($url['loc'], ENT_XML1) . "</loc>\n";
            $xml .= "    <lastmod>" . $url['lastmod'] . "</lastmod>\n";
            $xml .= "    <changefreq>" . $url['changefreq'] . "</changefreq>\n";
            $xml .= "    <priority>" . $url['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }

    /**
     * Generate robots.txt content.
     */
    public function generateRobotsTxt(): string
    {
        $appUrl = rtrim(config('app.url', 'https://example.com'), '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            '# Admin & Protected Areas',
            'Disallow: /superadmin/',
            'Disallow: /school/',
            'Disallow: /parent/',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /password/',
            'Disallow: /dashboard',
            '',
            '# Sitemap',
            'Sitemap: ' . $appUrl . '/sitemap.xml',
        ];

        return implode("\n", $lines);
    }
}
