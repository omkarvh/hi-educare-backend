<?php

namespace App\Http\Controllers\SuperAdmin\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbCategory;
use App\Services\KnowledgeBase\ArticleService;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function __construct(
        protected ArticleService $articleService
    ) {}

    /**
     * Display all global articles with stats.
     */
    public function index(Request $request)
    {
        $articles = $this->articleService->getArticles([
            'global_only' => true,
            'status'      => $request->get('status'),
            'category_id' => $request->get('category_id'),
            'search'      => $request->get('search'),
        ], 20);

        $categories = KbCategory::global()->orderBy('name')->get();

        $stats = [
            'total'     => KbArticle::global()->count(),
            'published' => KbArticle::global()->published()->count(),
            'drafts'    => KbArticle::global()->where('status', 'draft')->count(),
            'views'     => KbArticle::global()->sum('view_count'),
        ];

        return view('superadmin.knowledge-base.articles.index', compact('articles', 'categories', 'stats'));
    }

    /**
     * Show the form for creating a new article.
     */
    public function create()
    {
        $categories = KbCategory::global()->active()->orderBy('name')->get();

        return view('superadmin.knowledge-base.articles.create', compact('categories'));
    }

    /**
     * Store a newly created article.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'nullable|exists:kb_categories,id',
            'content'     => 'required|string',
            'excerpt'     => 'nullable|string|max:500',
            'status'      => 'required|in:draft,published',
            'visibility'  => 'required|in:public,staff,admin',
            'is_pinned'   => 'nullable|boolean',
            'tags'        => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240', // 10MB max per file
        ]);

        // Parse comma-separated tags into array
        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        }

        $this->articleService->createArticle(
            $data,
            null, // null = global article
            auth()->id()
        );

        return redirect()
            ->route('superadmin.knowledge-base.articles.index')
            ->with('success', 'Article created successfully.');
    }

    /**
     * Display the specified article.
     */
    public function show(KbArticle $article)
    {
        $article->load(['category', 'author', 'tags', 'attachments', 'feedback']);

        return view('superadmin.knowledge-base.articles.show', compact('article'));
    }

    /**
     * Show the form for editing the specified article.
     */
    public function edit(KbArticle $article)
    {
        $article->load(['tags', 'attachments']);
        $categories = KbCategory::global()->active()->orderBy('name')->get();

        return view('superadmin.knowledge-base.articles.edit', compact('article', 'categories'));
    }

    /**
     * Update the specified article.
     */
    public function update(Request $request, KbArticle $article)
    {
        $data = $request->validate([
            'title'              => 'required|string|max:255',
            'category_id'        => 'nullable|exists:kb_categories,id',
            'content'            => 'required|string',
            'excerpt'            => 'nullable|string|max:500',
            'status'             => 'required|in:draft,published,archived',
            'visibility'         => 'required|in:public,staff,admin',
            'is_pinned'          => 'nullable|boolean',
            'tags'               => 'nullable|string',
            'attachments'        => 'nullable|array',
            'attachments.*'      => 'file|max:10240',
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'integer|exists:kb_article_attachments,id',
        ]);

        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        }

        $this->articleService->updateArticle($article, $data);

        return redirect()
            ->route('superadmin.knowledge-base.articles.index')
            ->with('success', 'Article updated successfully.');
    }

    /**
     * Remove the specified article.
     */
    public function destroy(KbArticle $article)
    {
        $this->articleService->deleteArticle($article);

        return redirect()
            ->route('superadmin.knowledge-base.articles.index')
            ->with('success', 'Article deleted successfully.');
    }
}
