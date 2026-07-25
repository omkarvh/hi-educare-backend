<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbCategory;
use App\Models\Setting;
use App\Services\KnowledgeBase\ArticleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        protected ArticleService $articleService
    ) {}

    /**
     * Browse published public KB articles.
     */
    public function index(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        // Fetch published, public-visibility articles for this school (includes global)
        $articles = $this->articleService->getArticles([
            'school_id'   => $schoolId,
            'status'      => 'published',
            'role'        => 'parent',
            'category_id' => $request->get('category_id'),
            'search'      => $request->get('search'),
        ], 12);

        $categories = KbCategory::forSchool($schoolId)
            ->active()
            ->visibleTo('parent')
            ->withCount(['articles' => function ($q) {
                $q->published()->whereIn('visibility', ['public', 'parent']);
            }])
            ->orderBy('sort_order')
            ->get();

        $chatbotName   = Setting::where('key', 'ai_chatbot_name')->value('value') ?: 'AI Assistant';
        $chatbotIcon   = Setting::where('key', 'ai_chatbot_icon')->value('value') ?: 'fas fa-robot';
        $chatbotLogo   = Setting::where('key', 'ai_chatbot_logo')->value('value') ?: '';
        $aiEnabled     = Setting::where('key', 'ai_enabled')->value('value');
        $fabEnabled    = Setting::where('key', 'ai_fab_parent')->value('value') ?? 'true';

        return view('parent.knowledge-base.index', compact('articles', 'categories', 'chatbotName', 'chatbotIcon', 'chatbotLogo', 'aiEnabled', 'fabEnabled'));
    }

    /**
     * View a single article.
     */
    public function show(KbArticle $article)
    {
        $schoolId = Auth::user()->school_id;

        // Security: only allow school's own or global published articles
        if ($article->school_id !== null && $article->school_id !== $schoolId) {
            abort(403, 'You do not have access to this article.');
        }

        if (!$article->isPublished() || !in_array($article->visibility, ['public', 'parent'])) {
            abort(404, 'This article is not available.');
        }

        $article->load(['category', 'tags', 'attachments']);

        // Track view (debounced per session)
        $this->articleService->trackView($article, session()->getId());

        // Related articles from same category
        $relatedArticles = collect();
        if ($article->category_id) {
            $relatedArticles = KbArticle::forSchool($schoolId)
                ->published()
                ->where('visibility', 'public')
                ->where('category_id', $article->category_id)
                ->where('id', '!=', $article->id)
                ->limit(4)
                ->get();
        }

        $chatbotName   = Setting::where('key', 'ai_chatbot_name')->value('value') ?: 'AI Assistant';
        $chatbotIcon   = Setting::where('key', 'ai_chatbot_icon')->value('value') ?: 'fas fa-robot';
        $chatbotLogo   = Setting::where('key', 'ai_chatbot_logo')->value('value') ?: '';
        $aiEnabled     = Setting::where('key', 'ai_enabled')->value('value');
        $fabEnabled    = Setting::where('key', 'ai_fab_parent')->value('value') ?? 'true';

        return view('parent.knowledge-base.show', compact('article', 'relatedArticles', 'chatbotName', 'chatbotIcon', 'chatbotLogo', 'aiEnabled', 'fabEnabled'));
    }

    /**
     * Submit feedback for an article (AJAX).
     */
    public function feedback(Request $request, KbArticle $article)
    {
        $data = $request->validate([
            'is_helpful' => 'required|boolean',
            'comment'    => 'nullable|string|max:500',
        ]);

        $this->articleService->submitFeedback(
            $article,
            Auth::id(),
            $data['is_helpful'],
            $data['comment'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your feedback!',
        ]);
    }
}
