@extends('adminlte::page')
@section('title', 'Knowledge Base')

@section('content_header')
@stop

@section('css')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    .content-wrapper { background: #f7f8fc !important; }
    .content-header { display: none !important; }
    * { font-family: 'Inter', sans-serif; }

    /* ─── Hero ─── */
    .kb-hero {
        background: linear-gradient(135deg, var(--tpl-primary) 0%, #7c3aed 50%, #a855f7 100%);
        padding: 40px 24px 50px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .kb-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -20%;
        width: 140%;
        height: 200%;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        animation: bgdrift 30s linear infinite;
        pointer-events: none;
    }
    @keyframes bgdrift {
        from { transform: translateX(0); }
        to { transform: translateX(60px); }
    }
    .kb-hero h1 {
        color: #fff;
        font-size: 1.6rem;
        font-weight: 700;
        margin-bottom: 6px;
        position: relative;
    }
    .kb-hero p {
        color: rgba(255,255,255,0.75);
        font-size: 0.92rem;
        margin-bottom: 24px;
        position: relative;
    }
    .kb-hero .hero-actions {
        position: absolute;
        top: 16px;
        right: 24px;
    }
    .btn-ai-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        border-radius: 10px;
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        color: #fff;
        font-size: 0.84rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
    }
    .btn-ai-link:hover {
        background: rgba(255,255,255,0.25);
        color: #fff;
        text-decoration: none;
        transform: translateY(-1px);
    }

    /* ─── Search ─── */
    .kb-search {
        max-width: 560px;
        margin: 0 auto;
        position: relative;
    }
    .kb-search form {
        position: relative;
        display: block;
        width: 100%;
    }
    .kb-search input {
        width: 100%;
        padding: 14px 52px 14px 20px;
        border: none;
        border-radius: 14px;
        font-size: 0.95rem;
        background: rgba(255,255,255,0.95);
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        color: #1f2937;
        outline: none;
        transition: all 0.3s;
        box-sizing: border-box;
    }
    .kb-search input:focus {
        box-shadow: 0 8px 30px rgba(0,0,0,0.18), 0 0 0 3px rgba(255,255,255,0.3);
    }
    .kb-search input::placeholder { color: #9ca3af; }
    .kb-search button {
        position: absolute;
        right: 6px;
        top: 6px;
        bottom: 6px;
        width: 42px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--tpl-primary), #7c3aed);
        color: #fff;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .kb-search button:hover {
        transform: scale(1.05);
    }

    /* ─── Categories ─── */
    .kb-categories {
        max-width: 1100px;
        margin: -20px auto 0;
        padding: 0 16px;
        position: relative;
        z-index: 2;
    }
    .category-scroll {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: center;
        background: #fff;
        padding: 16px 20px;
        border-radius: 14px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    }
    .cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        border-radius: 20px;
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: #4b5563;
        font-size: 0.82rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        white-space: nowrap;
    }
    .cat-pill:hover {
        border-color: var(--tpl-primary-border);
        background: #f0f0ff;
        color: var(--tpl-primary);
        text-decoration: none;
    }
    .cat-pill.active {
        background: linear-gradient(135deg, var(--tpl-primary), var(--tpl-primary-2));
        color: #fff;
        border-color: transparent;
        box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);
    }
    .cat-pill .cnt {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        border-radius: 10px;
        background: rgba(0,0,0,0.06);
        font-size: 0.7rem;
        font-weight: 600;
        padding: 0 5px;
    }
    .cat-pill.active .cnt {
        background: rgba(255,255,255,0.25);
        color: #fff;
    }

    /* ─── Articles ─── */
    .kb-articles {
        max-width: 1100px;
        margin: 24px auto 40px;
        padding: 0 16px;
    }
    .article-card {
        background: #fff;
        border-radius: 14px;
        padding: 22px 24px;
        margin-bottom: 12px;
        border: 1px solid #f0f0f5;
        transition: all 0.25s;
        position: relative;
        overflow: hidden;
    }
    .article-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 3px;
        background: linear-gradient(180deg, var(--tpl-primary), #a855f7);
        border-radius: 3px 0 0 3px;
        opacity: 0;
        transition: opacity 0.25s;
    }
    .article-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        transform: translateY(-2px);
        border-color: #e0e0f0;
    }
    .article-card:hover::before { opacity: 1; }

    .article-top {
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }
    .article-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f0f0ff, #e8e0ff);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--tpl-primary-2);
        font-size: 1rem;
        flex-shrink: 0;
    }
    .article-content { flex: 1; min-width: 0; }
    .article-title {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 4px;
        line-height: 1.4;
    }
    .article-title a {
        color: inherit;
        text-decoration: none;
        transition: color 0.2s;
    }
    .article-title a:hover { color: var(--tpl-primary); }

    .article-excerpt {
        color: #6b7280;
        font-size: 0.86rem;
        line-height: 1.55;
        margin-bottom: 10px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .article-meta {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    .meta-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.76rem;
        color: #9ca3af;
    }
    .meta-item i { font-size: 0.7rem; }
    .pinned-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 10px;
        border-radius: 6px;
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #92400e;
        font-size: 0.72rem;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .tag-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        background: #f3f4f6;
        color: #6b7280;
        font-size: 0.72rem;
        font-weight: 500;
    }

    /* ─── Read more arrow ─── */
    .read-arrow {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #f7f8fc;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #9ca3af;
        opacity: 0;
        transition: all 0.25s;
    }
    .article-card:hover .read-arrow {
        opacity: 1;
        color: var(--tpl-primary);
        background: #f0f0ff;
    }

    /* ─── Empty state ─── */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #9ca3af;
    }
    .empty-state .empty-icon {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        background: linear-gradient(135deg, #f0f0ff, #e8e0ff);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: #a78bfa;
        margin-bottom: 16px;
    }
    .empty-state h5 { color: #6b7280; font-weight: 600; }

    /* ─── Pagination ─── */
    .kb-pagination {
        display: flex;
        justify-content: center;
        padding: 10px 0 40px;
    }
    .kb-pagination .page-link {
        border-radius: 8px !important;
        margin: 0 3px;
        border: 1px solid var(--tpl-border);
        color: #4b5563;
        font-size: 0.85rem;
    }
    .kb-pagination .page-item.active .page-link {
        background: linear-gradient(135deg, var(--tpl-primary), var(--tpl-primary-2));
        border-color: transparent;
    }

    @media (max-width: 768px) {
        .kb-hero { padding: 30px 16px 40px; }
        .kb-hero h1 { font-size: 1.3rem; }
        .hero-actions { position: static !important; margin-bottom: 16px; }
        .article-card { padding: 16px; }
        .read-arrow { display: none; }
    }
</style>
@stop

@section('content')
{{-- Hero Section --}}
<div class="kb-hero">
    <div class="hero-actions">
        <a href="{{ route('parent.chatbot.index') }}" class="btn-ai-link">
            <i class="{{ $chatbotIcon }}"></i> {{ $chatbotName }}
        </a>
    </div>
    <h1><i class="fas fa-book-open" style="margin-right:8px; opacity:0.8;"></i>Knowledge Base</h1>
    <p>Find answers, guides, and helpful resources</p>

    <div class="kb-search">
        <form method="GET" action="{{ route('parent.knowledge-base.index') }}">
            @if(request('category_id'))
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            @endif
            <input type="text" name="search" placeholder="Search articles..." value="{{ request('search') }}" autocomplete="off">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
</div>

{{-- Category pills --}}
@if($categories->count())
<div class="kb-categories">
    <div class="category-scroll">
        <a href="{{ route('parent.knowledge-base.index', ['search' => request('search')]) }}"
           class="cat-pill {{ !request('category_id') ? 'active' : '' }}">
            <i class="fas fa-th-large"></i> All
        </a>
        @foreach($categories as $category)
            <a href="{{ route('parent.knowledge-base.index', ['category_id' => $category->id, 'search' => request('search')]) }}"
               class="cat-pill {{ request('category_id') == $category->id ? 'active' : '' }}">
                @if($category->icon)<i class="{{ $category->icon }}"></i>@endif
                {{ $category->name }}
                <span class="cnt">{{ $category->articles_count }}</span>
            </a>
        @endforeach
    </div>
</div>
@endif

{{-- Articles --}}
<div class="kb-articles">
    @if($articles->count())
        @foreach($articles as $article)
            <a href="{{ route('parent.knowledge-base.show', $article) }}" style="text-decoration:none; color:inherit; display:block;">
            <div class="article-card">
                @if($article->is_pinned)
                    <div class="pinned-tag"><i class="fas fa-thumbtack"></i> Pinned</div>
                @endif
                <div class="article-top">
                    <div class="article-icon">
                        <i class="{{ $article->category->icon ?? 'fas fa-file-alt' }}"></i>
                    </div>
                    <div class="article-content">
                        <div class="article-title">{{ $article->title }}</div>
                        <div class="article-excerpt">{{ $article->short_excerpt }}</div>
                        <div class="article-meta">
                            @if($article->category)
                                <span class="meta-item"><i class="fas fa-folder"></i> {{ $article->category->name }}</span>
                            @endif
                            <span class="meta-item"><i class="fas fa-eye"></i> {{ $article->view_count }} views</span>
                            @if($article->tags->count())
                                @foreach($article->tags->take(2) as $tag)
                                    <span class="tag-badge">{{ $tag->name }}</span>
                                @endforeach
                            @endif
                            @if($article->published_at)
                                <span class="meta-item"><i class="far fa-clock"></i> {{ $article->published_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="read-arrow"><i class="fas fa-chevron-right"></i></div>
            </div>
            </a>
        @endforeach

        @if($articles->hasPages())
            <div class="kb-pagination">
                {{ $articles->appends(request()->query())->links() }}
            </div>
        @endif
    @else
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-book-open"></i></div>
            <h5>No articles found</h5>
            <p>{{ request('search') ? 'Try a different search term or category.' : 'No knowledge base articles are available yet.' }}</p>
        </div>
    @endif
</div>
@stop
