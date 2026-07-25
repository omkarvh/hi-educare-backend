<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        $query = BlogPost::with(['category', 'author'])
            ->orderBy('created_at', 'desc');

        // Optional status filter
        if ($request->filled('status')) {
            if ($request->status === 'published') {
                $query->published();
            } elseif ($request->status === 'draft') {
                $query->draft();
            }
        }

        // Optional category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $posts = $query->get();
        $categories = BlogCategory::active()->ordered()->get();
        $stats = [
            'total'     => BlogPost::count(),
            'published' => BlogPost::where('is_published', true)->count(),
            'draft'     => BlogPost::where('is_published', false)->count(),
            'views'     => BlogPost::sum('views_count'),
        ];

        return view('superadmin.blog-posts.index', compact('posts', 'categories', 'stats'));
    }

    public function create(): View
    {
        $categories = BlogCategory::active()->ordered()->get();
        return view('superadmin.blog-posts.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'slug'            => 'nullable|string|max:255|unique:blog_posts,slug',
            'excerpt'         => 'nullable|string|max:500',
            'content'         => 'nullable',
            'featured_image'  => 'nullable|image|max:2048',
            'category_id'     => 'nullable|exists:blog_categories,id',
            'tags'            => 'nullable|string',
            'seo_title'       => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords'    => 'nullable|string|max:500',
            'is_published'    => 'sometimes|boolean',
            'published_at'    => 'nullable|date',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        // Parse comma-separated tags to JSON array
        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        } else {
            $data['tags'] = null;
        }

        $data['is_published'] = $request->boolean('is_published');
        $data['author_id'] = Auth::id();

        // If publishing now and no published_at set, set to current time
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Handle Featured Image
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('blog', 'public');
        }

        BlogPost::create($data);

        return redirect()
            ->route('superadmin.blog-posts.index')
            ->with('success', 'Blog post created successfully.');
    }

    public function edit(BlogPost $blogPost): View
    {
        $categories = BlogCategory::active()->ordered()->get();
        return view('superadmin.blog-posts.edit', compact('blogPost', 'categories'));
    }

    public function update(Request $request, BlogPost $blogPost): RedirectResponse
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'slug'            => ['nullable', 'string', 'max:255', Rule::unique('blog_posts', 'slug')->ignore($blogPost->id)],
            'excerpt'         => 'nullable|string|max:500',
            'content'         => 'nullable',
            'featured_image'  => 'nullable|image|max:2048',
            'category_id'     => 'nullable|exists:blog_categories,id',
            'tags'            => 'nullable|string',
            'seo_title'       => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords'    => 'nullable|string|max:500',
            'is_published'    => 'sometimes|boolean',
            'published_at'    => 'nullable|date',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        // Parse comma-separated tags to JSON array
        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        } else {
            $data['tags'] = null;
        }

        $data['is_published'] = $request->boolean('is_published');

        // If switching to published and no published_at, set it
        if ($data['is_published'] && !$blogPost->published_at && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Handle Featured Image
        if ($request->hasFile('featured_image')) {
            // Delete old
            if ($blogPost->featured_image) {
                Storage::disk('public')->delete($blogPost->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store('blog', 'public');
        }

        $blogPost->update($data);

        return redirect()
            ->route('superadmin.blog-posts.index')
            ->with('success', 'Blog post updated successfully.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        if ($blogPost->featured_image) {
            Storage::disk('public')->delete($blogPost->featured_image);
        }

        $blogPost->delete();

        return redirect()
            ->route('superadmin.blog-posts.index')
            ->with('success', 'Blog post deleted successfully.');
    }
}
