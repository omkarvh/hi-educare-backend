<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbCategory;
use App\Services\KnowledgeBase\ArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        protected ArticleService $articleService
    ) {}

    /**
     * Get KB categories for the parent's school.
     *
     * GET /api/v1/parent/knowledge-base/categories
     */
    public function categories(Request $request): JsonResponse
    {
        try {
            $schoolId = $request->user()->school_id;

            $categories = KbCategory::forSchool($schoolId)
                ->active()
                ->visibleTo('public') // Parents only see public
                ->withCount(['articles' => function ($q) {
                    $q->published()->where('visibility', 'public');
                }])
                ->orderBy('sort_order')
                ->get()
                ->map(function ($category) {
                    return [
                        'id'            => $category->id,
                        'name'          => $category->name,
                        'slug'          => $category->slug,
                        'icon'          => $category->icon,
                        'description'   => $category->description,
                        'article_count' => $category->articles_count,
                    ];
                });

            return response()->json([
                'success'    => true,
                'categories' => $categories,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => ['code' => 'KB_ERROR', 'message' => 'Failed to load categories.'],
            ], 500);
        }
    }

    /**
     * Get public KB articles (paginated, searchable).
     *
     * GET /api/v1/parent/knowledge-base/articles
     */
    public function articles(Request $request): JsonResponse
    {
        try {
            $schoolId = $request->user()->school_id;

            $articles = $this->articleService->getArticles([
                'school_id'   => $schoolId,
                'status'      => 'published',
                'role'        => 'public', // Parents see public visibility only
                'category_id' => $request->get('category_id'),
                'search'      => $request->get('q'),
                'tag'         => $request->get('tag'),
            ], $request->get('per_page', 15));

            return response()->json([
                'success'  => true,
                'articles' => $articles->through(function ($article) {
                    return [
                        'id'           => $article->id,
                        'title'        => $article->title,
                        'excerpt'      => $article->short_excerpt,
                        'category'     => $article->category?->name,
                        'is_pinned'    => $article->is_pinned,
                        'view_count'   => $article->view_count,
                        'tags'         => $article->tags->pluck('name'),
                        'published_at' => $article->published_at?->toIso8601String(),
                    ];
                }),
                'pagination' => [
                    'current_page' => $articles->currentPage(),
                    'last_page'    => $articles->lastPage(),
                    'per_page'     => $articles->perPage(),
                    'total'        => $articles->total(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => ['code' => 'KB_ERROR', 'message' => 'Failed to load articles.'],
            ], 500);
        }
    }

    /**
     * Get a single article detail.
     *
     * GET /api/v1/parent/knowledge-base/articles/{article}
     */
    public function show(Request $request, KbArticle $article): JsonResponse
    {
        try {
            $schoolId = $request->user()->school_id;

            if ($article->school_id !== null && $article->school_id !== $schoolId) {
                return response()->json([
                    'success' => false,
                    'error'   => ['code' => 'KB_ACCESS_DENIED', 'message' => 'You do not have access to this article.'],
                ], 403);
            }

            if (!$article->isPublished() || $article->visibility !== 'public') {
                return response()->json([
                    'success' => false,
                    'error'   => ['code' => 'KB_NOT_FOUND', 'message' => 'This article is not available.'],
                ], 404);
            }

            $article->load(['category', 'tags', 'attachments']);

            $this->articleService->trackView($article, $request->user()->id . '_parent');

            return response()->json([
                'success' => true,
                'article' => [
                    'id'           => $article->id,
                    'title'        => $article->title,
                    'content'      => $article->content,
                    'excerpt'      => $article->excerpt,
                    'category'     => $article->category ? ['id' => $article->category->id, 'name' => $article->category->name] : null,
                    'is_pinned'    => $article->is_pinned,
                    'view_count'   => $article->view_count,
                    'tags'         => $article->tags->pluck('name'),
                    'attachments'  => $article->attachments->map(fn($a) => [
                        'id'   => $a->id,
                        'name' => $a->file_name,
                        'type' => $a->file_type,
                        'size' => $a->formatted_size,
                        'url'  => \App\Support\Media::url($a->file_path),
                    ]),
                    'published_at' => $article->published_at?->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => ['code' => 'KB_ERROR', 'message' => 'Failed to load article.'],
            ], 500);
        }
    }

    /**
     * Submit feedback for an article.
     *
     * POST /api/v1/parent/knowledge-base/articles/{article}/feedback
     */
    public function feedback(Request $request, KbArticle $article): JsonResponse
    {
        try {
            $data = $request->validate([
                'is_helpful' => 'required|boolean',
                'comment'    => 'nullable|string|max:500',
            ]);

            $this->articleService->submitFeedback(
                $article,
                $request->user()->id,
                $data['is_helpful'],
                $data['comment'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Thank you for your feedback!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => ['code' => 'KB_ERROR', 'message' => 'Failed to submit feedback.'],
            ], 500);
        }
    }
}
