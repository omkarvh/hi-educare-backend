<?php

namespace App\Http\Controllers\School\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbCategory;
use App\Models\Setting;
use App\Services\KnowledgeBase\ArticleService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;

class ArticleController extends Controller
{
    public function __construct(
        protected ArticleService $articleService
    ) {}

    public function getData(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $query = KbArticle::with(['category', 'tags'])
            ->forSchool($schoolId);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return DataTables::of($query)
            ->addColumn('title_link', function ($article) {
                $pin = $article->is_pinned
                    ? '<i class="fas fa-thumbtack kb-pin" title="Pinned"></i> '
                    : '';
                $title = '<a href="' . route('school.knowledge-base.articles.show', $article) . '" class="kb-title">' . e($article->title) . '</a>';
                $tags = '';
                if ($article->tags->count()) {
                    $tags .= '<div class="kb-tags">';
                    foreach ($article->tags->take(3) as $tag) {
                        $tags .= '<span class="tpl-chip is-muted">' . e($tag->name) . '</span> ';
                    }
                    $tags .= '</div>';
                }
                return $pin . $title . $tags;
            })
            ->addColumn('category_name', function ($article) {
                return $article->category->name ?? '—';
            })
            ->editColumn('status', function ($article) {
                $statusTones = [
                    'published' => 'is-green',
                    'draft'     => 'is-amber',
                    'archived'  => 'is-muted',
                ];
                $tone = $statusTones[$article->status] ?? 'is-muted';
                return '<span class="tpl-chip ' . $tone . '">' . ucfirst($article->status) . '</span>';
            })
            ->editColumn('visibility', function ($article) {
                $visTones = [
                    'public' => 'is-green',
                    'staff'  => 'is-blue',
                    'admin'  => 'is-amber',
                ];
                $tone = $visTones[$article->visibility] ?? 'is-muted';
                return '<span class="tpl-chip ' . $tone . '">' . ucfirst($article->visibility) . '</span>';
            })
            ->addColumn('source', function ($article) {
                if ($article->isGlobal()) {
                    return '<span class="tpl-chip is-muted"><i class="fas fa-globe mr-1"></i>Platform</span>';
                }
                return '<span class="tpl-chip is-indigo"><i class="fas fa-school mr-1"></i>Own</span>';
            })
            ->addColumn('actions', function ($article) {
                $actions = '';
                if (!$article->isGlobal()) {
                    $actions .= '<a href="' . route('school.knowledge-base.articles.show', $article) . '" class="tpl-icon-btn" title="View article"><i class="fas fa-eye"></i></a> ';
                    $actions .= '<a href="' . route('school.knowledge-base.articles.edit', $article) . '" class="tpl-icon-btn" title="Edit article"><i class="fas fa-pen"></i></a> ';
                    $actions .= '
                        <form action="' . route('school.knowledge-base.articles.destroy', $article) . '" method="POST" class="d-inline m-0" onsubmit="return confirm(\'Delete this article?\');">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete article"><i class="fas fa-trash"></i></button>
                        </form>
                    ';
                } else {
                    // Platform articles are read-only for schools.
                    $actions .= '<a href="' . route('school.knowledge-base.articles.show', $article) . '" class="tpl-icon-btn" title="View article"><i class="fas fa-eye"></i></a>';
                }
                return $actions;
            })
            ->rawColumns(['title_link', 'status', 'visibility', 'source', 'actions'])
            ->make(true);
    }

    /**
     * Display school articles with stats.
     */
    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        // Categories with article counts for the Help Center cards
        $categories = KbCategory::forSchool($schoolId)
            ->active()
            ->withCount(['articles' => function ($q) use ($schoolId) {
                $q->published()->forSchool($schoolId);
            }])
            ->orderBy('sort_order')
            ->get();

        // All categories for the filter dropdown (including inactive)
        $allCategories = KbCategory::forSchool($schoolId)->orderBy('name')->get();

        $chatbotName   = Setting::where('key', 'ai_chatbot_name')->value('value') ?: 'AI Assistant';
        $chatbotIcon   = Setting::where('key', 'ai_chatbot_icon')->value('value') ?: 'fas fa-robot';
        $chatbotLogo   = Setting::where('key', 'ai_chatbot_logo')->value('value') ?: '';
        $aiEnabled     = Setting::where('key', 'ai_enabled')->value('value');
        $fabEnabled    = Setting::where('key', 'ai_fab_school')->value('value') ?? 'true';

        return view('school.knowledge-base.articles.index', compact('categories', 'allCategories', 'chatbotName', 'chatbotIcon', 'chatbotLogo', 'aiEnabled', 'fabEnabled'));
    }

    /**
     * Show the form for creating a new article.
     */
    public function create()
    {
        $schoolId = auth()->user()->school_id;
        $categories = KbCategory::forSchool($schoolId)->active()->orderBy('name')->get();

        return view('school.knowledge-base.articles.create', compact('categories'));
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
            'attachments.*' => 'file|max:10240',
        ]);

        $schoolId = auth()->user()->school_id;

        // Validate category belongs to school or is global
        if (!empty($data['category_id'])) {
            $category = KbCategory::find($data['category_id']);
            if ($category && $category->school_id !== null && $category->school_id !== $schoolId) {
                return back()->withErrors(['category_id' => 'Invalid category.'])->withInput();
            }
        }

        // Security: School-created articles cannot be public — force to staff
        if (in_array($data['visibility'] ?? '', ['public'])) {
            $data['visibility'] = 'staff';
        }

        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        }

        $this->articleService->createArticle($data, $schoolId, auth()->id());

        return redirect()
            ->route('school.knowledge-base.articles.index')
            ->with('success', 'Article created successfully.');
    }

    /**
     * Display the specified article.
     */
    public function show(KbArticle $article)
    {
        $schoolId = auth()->user()->school_id;

        // Allow viewing if: school's own article OR global published article
        if ($article->school_id !== null && $article->school_id !== $schoolId) {
            abort(403, 'You do not have access to this article.');
        }

        $article->load(['category', 'author', 'tags', 'attachments', 'feedback']);

        // Track view
        $this->articleService->trackView($article, session()->getId());

        return view('school.knowledge-base.articles.show', compact('article'));
    }

    /**
     * Show the form for editing the specified article.
     */
    public function edit(KbArticle $article)
    {
        $schoolId = auth()->user()->school_id;

        // Can only edit own articles
        if ($article->school_id !== $schoolId) {
            abort(403, 'You can only edit your own articles.');
        }

        $article->load(['tags', 'attachments']);
        $categories = KbCategory::forSchool($schoolId)->active()->orderBy('name')->get();

        return view('school.knowledge-base.articles.edit', compact('article', 'categories'));
    }

    /**
     * Update the specified article.
     */
    public function update(Request $request, KbArticle $article)
    {
        $schoolId = auth()->user()->school_id;

        if ($article->school_id !== $schoolId) {
            abort(403, 'You can only edit your own articles.');
        }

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

        // Security: School-created articles cannot be public — force to staff
        if (!$article->isGlobal() && in_array($data['visibility'] ?? '', ['public'])) {
            $data['visibility'] = 'staff';
        }

        $this->articleService->updateArticle($article, $data);

        return redirect()
            ->route('school.knowledge-base.articles.index')
            ->with('success', 'Article updated successfully.');
    }

    /**
     * Remove the specified article.
     */
    public function destroy(KbArticle $article)
    {
        $schoolId = auth()->user()->school_id;

        if ($article->school_id !== $schoolId) {
            abort(403, 'You can only delete your own articles.');
        }

        $this->articleService->deleteArticle($article);

        return redirect()
            ->route('school.knowledge-base.articles.index')
            ->with('success', 'Article deleted successfully.');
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
            auth()->id(),
            $data['is_helpful'],
            $data['comment'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your feedback!',
        ]);
    }
}
