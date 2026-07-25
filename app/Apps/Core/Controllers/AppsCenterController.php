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

        $categories = $this->registry->getCategories();

        return view('apps.center.index', compact('tools', 'categories', 'category'));
    }
}
