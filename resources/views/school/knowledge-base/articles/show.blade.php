@extends('adminlte::page')

@section('title', $article->title)

@php
    $statusTones = ['published' => 'is-green', 'draft' => 'is-amber', 'archived' => 'is-muted'];
@endphp

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-start">
    <div>
        <h3 class="mb-0">
            @if($article->is_pinned)<i class="fas fa-thumbtack kb-pin mr-1" title="Pinned"></i>@endif
            {{ $article->title }}
        </h3>
        <small class="text-muted">
            {{ $article->category->name ?? 'Uncategorized' }}
            @if($article->published_at) &middot; {{ $article->published_at->format('M d, Y') }} @endif
        </small>
    </div>
    <div class="d-flex flex-wrap" style="gap:8px;">
        <a href="{{ route('school.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
        @if(!$article->isGlobal())
            <a href="{{ route('school.knowledge-base.articles.edit', $article) }}" class="btn tpl-btn-primary">
                <i class="fas fa-pen mr-1"></i> Edit
            </a>
        @endif
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-9 mb-3">
        @if($article->isGlobal())
            <div class="tpl-banner mb-3">
                <i class="fas fa-globe"></i>
                This is a platform-level article shared across all schools, so it cannot be edited here.
            </div>
        @endif

        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                <div class="article-content">{!! $article->content !!}</div>
            </div>
        </div>

        @if($article->attachments->count())
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-paperclip"></i> Attachments</h5>
                <span class="tpl-chip is-muted">{{ $article->attachments->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <tbody>
                        @foreach($article->attachments as $att)
                        <tr>
                            <td><i class="fas fa-file kb-file-ico"></i> {{ $att->file_name }}</td>
                            <td class="text-muted text-nowrap">{{ $att->formatted_size }}</td>
                            <td width="60" class="text-right">
                                <a href="{{ \App\Support\Media::url($att->file_path) }}" class="tpl-icon-btn" target="_blank" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Feedback --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-thumbs-up"></i> Was this helpful?</h5>
            </div>
            <div class="tpl-card-body" id="feedback-area">
                <div class="kb-feedback-btns">
                    <button type="button" class="btn tpl-btn-ghost feedback-btn" data-helpful="1">
                        <i class="fas fa-thumbs-up mr-1"></i> Yes
                    </button>
                    <button type="button" class="btn tpl-btn-ghost feedback-btn" data-helpful="0">
                        <i class="fas fa-thumbs-down mr-1"></i> No
                    </button>
                </div>
                <div class="mt-3 d-none tpl-form" id="feedback-comment">
                    <textarea class="form-control mb-2" id="comment" rows="2" placeholder="Any additional comments? (optional)"></textarea>
                    <button type="button" class="btn tpl-btn-primary" id="submit-feedback">Submit Feedback</button>
                </div>
                <div class="d-none mt-3" id="feedback-thanks">
                    <div class="tpl-banner is-success mb-0">
                        <i class="fas fa-check-circle"></i> Thank you for your feedback!
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Info</h5>
            </div>
            <div class="tpl-card-body">
                <dl class="kb-meta">
                    <dt>Status</dt>
                    <dd><span class="tpl-chip {{ $statusTones[$article->status] ?? 'is-muted' }}">{{ ucfirst($article->status) }}</span></dd>

                    <dt>Source</dt>
                    <dd>
                        @if($article->isGlobal())
                            <span class="tpl-chip is-muted"><i class="fas fa-globe mr-1"></i>Platform</span>
                        @else
                            <span class="tpl-chip is-indigo"><i class="fas fa-school mr-1"></i>Own</span>
                        @endif
                    </dd>

                    <dt>Category</dt><dd>{{ $article->category->name ?? 'Uncategorized' }}</dd>
                    <dt>Author</dt><dd>{{ $article->author->name ?? 'System' }}</dd>
                    <dt>Views</dt><dd>{{ number_format($article->view_count) }}</dd>
                    <dt>Published</dt><dd>{{ $article->published_at?->format('M d, Y') ?? '—' }}</dd>
                </dl>

                @if($article->helpful_percentage !== null)
                    <div class="kb-helpful">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Helpfulness</span>
                            <strong>{{ $article->helpful_percentage }}%</strong>
                        </div>
                        <div class="kb-bar"><div class="kb-bar-fill" style="width: {{ $article->helpful_percentage }}%"></div></div>
                    </div>
                @endif

                @if($article->tags->count())
                    <div class="kb-tag-list">
                        @foreach($article->tags as $tag)
                            <span class="tpl-chip is-muted">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .article-content img { max-width: 100%; height: auto; }
    .article-content h1, .article-content h2, .article-content h3 { color: var(--tpl-text); }
    .article-content { color: var(--tpl-text-2); line-height: 1.7; }

    .kb-pin { color: var(--tpl-amber); }
    .kb-file-ico { color: var(--tpl-text-muted); margin-right: 6px; }

    .kb-meta { display: grid; grid-template-columns: 45% 1fr; gap: 8px 10px; margin: 0; font-size: 13px; }
    .kb-meta dt { font-weight: 600; color: var(--tpl-text-3); }
    .kb-meta dd { margin: 0; color: var(--tpl-text); overflow-wrap: anywhere; }

    .kb-helpful {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--tpl-divider);
        font-size: 13px;
        color: var(--tpl-text-3);
    }
    .kb-bar { height: 8px; border-radius: 999px; background: var(--tpl-divider); overflow: hidden; }
    .kb-bar-fill { height: 100%; background: var(--tpl-green); }

    .kb-tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--tpl-divider);
    }

    .kb-feedback-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    /* Selected choice reads as chosen, not just focused. */
    .feedback-btn.is-selected {
        border-color: var(--tpl-primary);
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary) !important;
    }

    .tpl-banner.is-success {
        background: var(--tpl-green-soft);
        border-color: var(--tpl-green);
        color: var(--tpl-green);
    }
</style>
@stop

@section('js')
<script>
$(function() {
    let selectedHelpful = null;

    $('.feedback-btn').on('click', function() {
        selectedHelpful = $(this).data('helpful');
        $('.feedback-btn').removeClass('is-selected');
        $(this).addClass('is-selected');
        $('#feedback-comment').removeClass('d-none');
    });

    $('#submit-feedback').on('click', function() {
        var $btn = $(this).prop('disabled', true);

        $.ajax({
            url: '{{ route("school.knowledge-base.articles.feedback", $article) }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                is_helpful: selectedHelpful,
                comment: $('#comment').val()
            },
            success: function() {
                $('#feedback-comment, .kb-feedback-btns').addClass('d-none');
                $('#feedback-thanks').removeClass('d-none');
            },
            error: function() {
                $btn.prop('disabled', false);
                if (window.toastr) { toastr.error('Could not send feedback. Please try again.'); }
                else { alert('Could not send feedback. Please try again.'); }
            }
        });
    });
});
</script>
@stop
