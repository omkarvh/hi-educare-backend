<?php

declare(strict_types=1);

namespace App\Apps\Core\Controllers;

use App\Apps\Core\AppsRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppsCenterController extends Controller
{
    public function __construct(private readonly AppsRegistry $registry) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $userRoles = $user->getRoleNames()->toArray();
        $primaryRole = $userRoles[0] ?? $user->user_type;
        $category = $request->query('category');

        // All tools are always sent; the view filters client-side (same pattern
        // as the Templates library) so the category pills can show live counts.
        // ?category= is kept only to pre-select a pill from deep links.
        $tools = $this->registry->getGalleryTools($primaryRole);

        // Filter pills come from config, plus any category present in the data
        // that config does not declare. Without that fallback a mis-filed tool
        // is counted in "All" but belongs to no pill, so clicking any filter
        // makes it disappear entirely — which is how Financial Analytics
        // (`data_analytics`) went missing from the gallery.
        $categories = $this->registry->getCategories();
        foreach ($tools->pluck('category')->unique() as $key) {
            if ($key === null || isset($categories[$key])) {
                continue;
            }
            $categories[$key] = [
                'name'  => str_replace('_', ' ', ucfirst($key)),
                'icon'  => 'fas fa-tag',
                'color' => '#6c757d',
            ];
        }

        // The shelf shows working software; the roadmap is opt-in.
        $comingSoonCount = $tools->where('status', 'coming_soon')->count();
        $liveCount = $tools->count() - $comingSoonCount;

        return view('apps.center.index', compact('tools', 'categories', 'category', 'comingSoonCount', 'liveCount'));
    }
}
