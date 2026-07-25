@extends('adminlte::page')
@section('title', $article->title . ' - Knowledge Base')

@section('content_header')
@stop

@section('css')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    .content-wrapper { background: #f7f8fc !important; }
    .content-header { display: none !important; }
    * { font-family: 'Inter', sans-serif; }

    /* ─── Breadcrumb bar ─── */
    .kb-breadcrumb {
        background: #fff;
        padding: 14px 24px;
        border-bottom: 1px solid #f0f0f5;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .kb-breadcrumb nav {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.84rem;
    }
    .kb-breadcrumb nav a {
        color: var(--tpl-primary-2);
        text-decoration: none;
        font-weight: 500;
    }
    .kb-breadcrumb nav a:hover { text-decoration: underline; }
    .kb-breadcrumb nav .sep { color: #d1d5db; }
    .kb-breadcrumb nav .current { color: #6b7280; }
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 8px;
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: #4b5563;
        font-size: 0.82rem;
        text-decoration: none;
        transition: all 0.2s;
    }
    .btn-back:hover {
        border-color: var(--tpl-primary-border);
        color: var(--tpl-primary);
        text-decoration: none;
    }

    /* ─── Article wrapper ─── */
    .article-wrapper {
        max-width: 820px;
        margin: 30px auto 40px;
        padding: 0 16px;
    }

    /* ─── Article card ─── */
    .article-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .article-hero {
        background: linear-gradient(135deg, var(--tpl-primary) 0%, #7c3aed 100%);
        padding: 32px 32px 24px;
        position: relative;
    }
    .article-hero .pinned-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 6px;
        background: rgba(255,255,255,0.2);
        color: #fff;
        font-size: 0.72rem;
        font-weight: 600;
        margin-bottom: 10px;
    }
    .article-hero h1 {
        color: #fff;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.35;
        margin-bottom: 14px;
    }
    .article-hero .meta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
    }
    .article-hero .meta-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: rgba(255,255,255,0.75);
        font-size: 0.82rem;
    }
    .article-hero .meta-item i { font-size: 0.75rem; }

    /* ─── Body ─── */
    .article-body-wrap {
        padding: 32px;
    }
    .article-body {
        font-size: 0.95rem;
        line-height: 1.8;
        color: #374151;
    }
    .article-body h1, .article-body h2, .article-body h3 {
        margin-top: 1.6em;
        margin-bottom: 0.6em;
        color: #1f2937;
        font-weight: 600;
    }
    .article-body h2 { font-size: 1.25rem; }
    .article-body h3 { font-size: 1.1rem; }
    .article-body img {
        max-width: 100%;
        border-radius: 10px;
        margin: 16px 0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .article-body table {
        width: 100%;
        border-collapse: collapse;
        margin: 16px 0;
        border-radius: 8px;
        overflow: hidden;
    }
    .article-body table th,
    .article-body table td {
        border: 1px solid var(--tpl-border);
        padding: 10px 14px;
        font-size: 0.9rem;
    }
    .article-body table th {
        background: #f9fafb;
        font-weight: 600;
        color: #374151;
    }
    .article-body pre {
        background: #1e1e2e;
        color: #e5e7eb;
        padding: 16px;
        border-radius: 10px;
        overflow-x: auto;
        font-size: 0.85rem;
    }
    .article-body blockquote {
        border-left: 3px solid var(--tpl-primary-2);
        padding: 12px 16px;
        margin: 16px 0;
        background: #f8f7ff;
        border-radius: 0 8px 8px 0;
        color: #4b5563;
    }
    .article-body a {
        color: var(--tpl-primary-2);
    }
    .article-body ul, .article-body ol {
        padding-left: 24px;
    }
    .article-body li {
        margin-bottom: 4px;
    }

    /* ─── Tags ─── */
    .tags-row {
        padding: 0 32px;
        padding-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        border-bottom: 1px solid #f0f0f5;
    }
    .tags-row .label {
        color: #9ca3af;
        font-size: 0.82rem;
    }
    .tag-chip {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 8px;
        background: #f0f0ff;
        color: var(--tpl-primary);
        font-size: 0.78rem;
        font-weight: 500;
    }

    /* ─── Attachments ─── */
    .attachments-section {
        padding: 20px 32px;
        border-bottom: 1px solid #f0f0f5;
    }
    .attachments-section h6 {
        font-size: 0.88rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 10px;
    }
    .attachment-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #f7f8fc;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        margin: 4px;
        font-size: 0.84rem;
        color: #4b5563;
        text-decoration: none;
        transition: all 0.2s;
    }
    .attachment-item:hover {
        border-color: var(--tpl-primary-border);
        color: var(--tpl-primary);
        text-decoration: none;
        background: #f0f0ff;
    }
    .attachment-item i { color: var(--tpl-primary-2); }

    /* ─── Feedback ─── */
    .feedback-section {
        padding: 28px 32px;
        text-align: center;
    }
    .feedback-section h5 {
        font-size: 0.95rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 14px;
    }
    .feedback-btns { display: flex; justify-content: center; gap: 12px; }
    .fb-btn {
        padding: 10px 28px;
        border-radius: 12px;
        border: 1px solid var(--tpl-border);
        background: #fff;
        font-size: 0.88rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .fb-btn.yes {
        color: #059669;
    }
    .fb-btn.yes:hover {
        background: #ecfdf5;
        border-color: #6ee7b7;
    }
    .fb-btn.no {
        color: #dc2626;
    }
    .fb-btn.no:hover {
        background: #fef2f2;
        border-color: #fca5a5;
    }
    .feedback-done {
        display: none;
        color: #059669;
        font-weight: 500;
        font-size: 0.9rem;
    }

    /* ─── Related ─── */
    .related-section {
        margin-top: 24px;
    }
    .related-section h5 {
        font-size: 0.95rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }
    .related-card {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 18px;
        background: #fff;
        border: 1px solid #f0f0f5;
        border-radius: 12px;
        margin-bottom: 8px;
        text-decoration: none;
        transition: all 0.2s;
    }
    .related-card:hover {
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        border-color: #e0e0f0;
        transform: translateX(4px);
        text-decoration: none;
    }
    .related-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: linear-gradient(135deg, #f0f0ff, #e8e0ff);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--tpl-primary-2);
        flex-shrink: 0;
    }
    .related-card .r-title {
        font-weight: 600;
        font-size: 0.9rem;
        color: #1f2937;
        line-height: 1.3;
    }
    .related-card .r-excerpt {
        font-size: 0.78rem;
        color: #9ca3af;
        margin-top: 2px;
    }

    @media (max-width: 768px) {
        .article-hero { padding: 24px 20px 20px; }
        .article-hero h1 { font-size: 1.2rem; }
        .article-body-wrap { padding: 20px; }
        .tags-row, .attachments-section, .feedback-section { padding-left: 20px; padding-right: 20px; }
    }
</style>
@stop

@section('content')
{{-- Breadcrumb --}}
<div class="kb-breadcrumb">
    <nav>
        <a href="{{ route('parent.knowledge-base.index') }}"><i class="fas fa-book-open"></i> Knowledge Base</a>
        @if($article->category)
            <span class="sep"><i class="fas fa-chevron-right" style="font-size:0.65rem;"></i></span>
            <a href="{{ route('parent.knowledge-base.index', ['category_id' => $article->category_id]) }}">{{ $article->category->name }}</a>
        @endif
        <span class="sep"><i class="fas fa-chevron-right" style="font-size:0.65rem;"></i></span>
        <span class="current">{{ Str::limit($article->title, 40) }}</span>
    </nav>
    <a href="{{ route('parent.knowledge-base.index') }}" class="btn-back">
        <i class="fas fa-arrow-left"></i> Back
    </a>
</div>

<div class="article-wrapper">
    {{-- Article Card --}}
    <div class="article-card">
        <div class="article-hero">
            @if($article->is_pinned)
                <div class="pinned-tag"><i class="fas fa-thumbtack"></i> Pinned</div>
            @endif
            <h1>{{ $article->title }}</h1>
            <div class="meta-row">
                @if($article->category)
                    <span class="meta-item"><i class="fas fa-folder"></i> {{ $article->category->name }}</span>
                @endif
                <span class="meta-item"><i class="fas fa-eye"></i> {{ number_format($article->view_count) }} views</span>
                @if($article->published_at)
                    <span class="meta-item"><i class="far fa-calendar"></i> {{ $article->published_at->format('d M, Y') }}</span>
                @endif
                @if($article->author)
                    <span class="meta-item"><i class="fas fa-user"></i> {{ $article->author->name }}</span>
                @endif
            </div>
        </div>

        <div class="article-body-wrap">
            <div class="article-body">
                {!! $article->content !!}
            </div>
        </div>

        @if($article->tags->count())
        <div class="tags-row">
            <span class="label"><i class="fas fa-tags"></i></span>
            @foreach($article->tags as $tag)
                <span class="tag-chip">{{ $tag->name }}</span>
            @endforeach
        </div>
        @endif

        @if($article->attachments->count())
        <div class="attachments-section">
            <h6><i class="fas fa-paperclip"></i> Attachments</h6>
            @foreach($article->attachments as $attachment)
                <a href="{{ \App\Support\Media::url($attachment->file_path) }}" class="attachment-item" target="_blank">
                    <i class="fas fa-file-download"></i> {{ $attachment->file_name }}
                </a>
            @endforeach
        </div>
        @endif

        <div class="feedback-section" id="feedback-section">
            <h5>Was this article helpful?</h5>
            <div class="feedback-btns" id="feedback-btns">
                <button class="fb-btn yes" onclick="submitFeedback(true)">
                    <i class="fas fa-thumbs-up"></i> Yes, helpful
                </button>
                <button class="fb-btn no" onclick="submitFeedback(false)">
                    <i class="fas fa-thumbs-down"></i> Not really
                </button>
            </div>
            <div class="feedback-done" id="feedback-done">
                <i class="fas fa-check-circle"></i> Thank you for your feedback!
            </div>
        </div>
    </div>

    {{-- Related --}}
    @if($relatedArticles->count())
    <div class="related-section">
        <h5><i class="fas fa-book-reader" style="color:#a78bfa; margin-right:6px;"></i>Related Articles</h5>
        @foreach($relatedArticles as $related)
            <a href="{{ route('parent.knowledge-base.show', $related) }}" class="related-card">
                <div class="related-icon"><i class="fas fa-file-alt"></i></div>
                <div>
                    <div class="r-title">{{ $related->title }}</div>
                    <div class="r-excerpt">{{ $related->short_excerpt }}</div>
                </div>
            </a>
        @endforeach
    </div>
    @endif
</div>
@stop

@section('js')
<script>
    function submitFeedback(isHelpful) {
        fetch('{{ route("parent.knowledge-base.feedback", $article) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: JSON.stringify({ is_helpful: isHelpful }),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('feedback-btns').style.display = 'none';
                document.getElementById('feedback-done').style.display = 'inline-flex';
            }
        })
        .catch(() => alert('Failed to submit feedback.'));
    }
</script>
@stop
