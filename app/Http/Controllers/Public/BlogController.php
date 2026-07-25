<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\MenuItem;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Blog listing page with optional category filter.
     */
    public function index(): View
    {
        $query = request('q');

        $posts = BlogPost::with(['category', 'author'])
            ->published()
            ->when($query, function ($q) use ($query) {
                return $q->where(function($subQ) use ($query) {
                    $subQ->where('title', 'like', "%{$query}%")
                         ->orWhere('content', 'like', "%{$query}%")
                         ->orWhere('tags', 'like', "%{$query}%");
                });
            })
            ->orderBy('published_at', 'desc')
            ->paginate(9)
            ->appends(request()->query());

        $categories = BlogCategory::active()
            ->withCount('publishedPosts')
            ->ordered()
            ->get();

        $menuItems = MenuItem::where('is_visible', true)->orderBy('order')->get();

        return view('blog.index', compact('posts', 'categories', 'menuItems'));
    }

    /**
     * Single blog post view.
     */
    public function show(string $slug): View
    {
        $post = BlogPost::with(['category', 'author'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        // Increment views without triggering model events
        $post->incrementViews();

        // Related posts: same category, excluding current, max 3
        $relatedPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->when($post->category_id, function ($query) use ($post) {
                return $query->where('category_id', $post->category_id);
            })
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->get();

        $categories = BlogCategory::active()
            ->withCount('publishedPosts')
            ->ordered()
            ->get();

        $menuItems = MenuItem::where('is_visible', true)->orderBy('order')->get();

        return view('blog.show', compact('post', 'relatedPosts', 'categories', 'menuItems'));
    }

    /**
     * Posts by category.
     */
    public function category(string $slug): View
    {
        $category = BlogCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $posts = BlogPost::with(['category', 'author'])
            ->published()
            ->where('category_id', $category->id)
            ->orderBy('published_at', 'desc')
            ->paginate(9);

        $categories = BlogCategory::active()
            ->withCount('publishedPosts')
            ->ordered()
            ->get();

        $menuItems = MenuItem::where('is_visible', true)->orderBy('order')->get();

        return view('blog.category', compact('posts', 'categories', 'category', 'menuItems'));
    }

    /**
     * RSS Feed for blog posts.
     */
    public function feed(): Response
    {
        $posts = BlogPost::with(['category', 'author'])
            ->published()
            ->orderBy('published_at', 'desc')
            ->limit(20)
            ->get();

        $content = view('blog.feed', compact('posts'))->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
