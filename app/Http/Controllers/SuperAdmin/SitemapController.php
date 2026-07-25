<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SitemapConfiguration;
use App\Services\SitemapGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SitemapController extends Controller
{
    public function index(): View
    {
        $configs = SitemapConfiguration::orderBy('id')->get();

        // If no configs exist, run the seeder
        if ($configs->isEmpty()) {
            \Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\SitemapConfigurationSeeder', '--force' => true]);
            $configs = SitemapConfiguration::orderBy('id')->get();
        }

        $lastGenerated = Setting::where('key', 'sitemap_last_generated')->value('value');
        $sitemapExists = file_exists(public_path('sitemap.xml'));
        $frequencyOptions = SitemapConfiguration::frequencyOptions();
        $priorityOptions = SitemapConfiguration::priorityOptions();

        return view('superadmin.sitemap.index', compact(
            'configs',
            'lastGenerated',
            'sitemapExists',
            'frequencyOptions',
            'priorityOptions'
        ));
    }

    /**
     * Save all configurations and regenerate sitemap.
     */
    public function saveAndGenerate(Request $request): RedirectResponse
    {
        $items = $request->input('configs', []);

        foreach ($items as $id => $data) {
            SitemapConfiguration::where('id', $id)->update([
                'is_enabled'  => isset($data['is_enabled']),
                'url_prefix'  => $data['url_prefix'] ?? '',
                'priority'    => $data['priority'] ?? 0.8,
                'frequency'   => $data['frequency'] ?? 'weekly',
            ]);
        }

        // Generate sitemap
        $generator = new SitemapGenerator();
        $generator->generate();

        return redirect()
            ->route('superadmin.sitemap.index')
            ->with('success', 'Sitemap configuration saved and sitemap.xml generated successfully!');
    }

    /**
     * Force regenerate sitemap.xml now.
     */
    public function generateNow(): RedirectResponse
    {
        $generator = new SitemapGenerator();
        $generator->generate();

        return redirect()
            ->route('superadmin.sitemap.index')
            ->with('success', 'Sitemap.xml regenerated successfully!');
    }

    /**
     * View the raw sitemap.xml content.
     */
    public function viewXml(): Response
    {
        $path = public_path('sitemap.xml');

        if (!file_exists($path)) {
            abort(404, 'Sitemap has not been generated yet.');
        }

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve sitemap.xml publicly.
     */
    public function serveSitemap(): Response
    {
        $path = public_path('sitemap.xml');

        if (!file_exists($path)) {
            // Auto-generate if not exists
            $generator = new SitemapGenerator();
            $generator->generate();
        }

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve robots.txt dynamically.
     */
    public function serveRobots(): Response
    {
        $generator = new SitemapGenerator();
        $content = $generator->generateRobotsTxt();

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
