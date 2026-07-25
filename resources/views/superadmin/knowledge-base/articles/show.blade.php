@extends('adminlte::page')

@section('title', $article->title)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">{{ $article->title }}</h3>
        <small class="text-muted">Knowledge base article</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('superadmin.knowledge-base.articles.edit', $article) }}" class="btn tpl-btn-primary">
            <i class="fas fa-pen mr-1"></i> Edit
        </a>
        <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-lg-8">
        {{-- Article Content --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                <div class="article-content">
                    {!! $article->content !!}
                </div>
            </div>
        </div>

        {{-- Attachments --}}
        @if($article->attachments->count())
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-paperclip"></i> Attachments ({{ $article->attachments->count() }})</h3>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <tbody>
                    @foreach($article->attachments as $att)
                    <tr>
                        <td><i class="fas fa-file mr-1 text-muted"></i> {{ $att->file_name }}</td>
                        <td class="text-muted text-nowrap">{{ $att->formatted_size }}</td>
                        <td class="text-right" style="width:130px;">
                            <a href="{{ \App\Support\Media::url($att->file_path) }}" class="btn tpl-btn-ghost btn-sm" target="_blank"><i class="fas fa-download mr-1"></i> Download</a>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Feedback --}}
        @if($article->feedback->count())
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-comments"></i> Feedback ({{ $article->feedback->count() }})</h3>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr><th>User</th><th>Rating</th><th>Comment</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @foreach($article->feedback as $fb)
                        <tr>
                            <td>{{ $fb->user->name ?? 'Unknown' }}</td>
                            <td>
                                @if($fb->is_helpful)
                                    <span class="tpl-chip is-green"><i class="fas fa-thumbs-up mr-1"></i>Helpful</span>
                                @else
                                    <span class="tpl-chip is-red"><i class="fas fa-thumbs-down mr-1"></i>Not Helpful</span>
                                @endif
                            </td>
                            <td>{{ $fb->comment ?? '—' }}</td>
                            <td class="text-muted text-nowrap">{{ $fb->created_at->diffForHumans() }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-info-circle"></i> Article Info</h3>
            </div>
            <div class="tpl-card-body">
                @php
                    $statusTone = ['published' => 'is-green', 'draft' => 'is-amber', 'archived' => 'is-muted'];
                @endphp
                <dl class="kb-info">
                    <dt>Status</dt>
                    <dd><span class="tpl-chip {{ $statusTone[$article->status] ?? 'is-muted' }}">{{ ucfirst($article->status) }}</span></dd>
                    <dt>Visibility</dt>
                    <dd>{{ ucfirst($article->visibility) }}</dd>
                    <dt>Category</dt>
                    <dd>{{ $article->category->name ?? 'Uncategorized' }}</dd>
                    <dt>Author</dt>
                    <dd>{{ $article->author->name ?? 'System' }}</dd>
                    <dt>Views</dt>
                    <dd>{{ number_format($article->view_count) }}</dd>
                    @if($article->helpful_percentage !== null)
                    <dt>Helpfulness</dt>
                    <dd>
                        <div class="kb-progress">
                            <div class="kb-progress-bar" style="width: {{ $article->helpful_percentage }}%">{{ $article->helpful_percentage }}%</div>
                        </div>
                        <small class="text-muted">{{ $article->feedback->count() }} votes</small>
                    </dd>
                    @endif
                    @if($article->is_pinned)
                    <dt>Pinned</dt>
                    <dd><span class="tpl-chip is-amber"><i class="fas fa-thumbtack mr-1"></i>Yes</span></dd>
                    @endif
                    <dt>Published</dt>
                    <dd>{{ $article->published_at?->format('M d, Y H:i') ?? 'Not published' }}</dd>
                    <dt>Last Updated</dt>
                    <dd>{{ $article->updated_at->format('M d, Y H:i') }}</dd>
                    @if($article->tags->count())
                    <dt>Tags</dt>
                    <dd>
                        @foreach($article->tags as $tag)
                            <span class="tpl-chip is-indigo">{{ $tag->name }}</span>
                        @endforeach
                    </dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .article-content img { max-width: 100%; height: auto; }
    .article-content table { border-collapse: collapse; width: 100%; }
    .article-content table td, .article-content table th { border: 1px solid var(--tpl-border); padding: 8px; }

    .kb-info dt { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); margin-top: 12px; }
    .kb-info dt:first-child { margin-top: 0; }
    .kb-info dd { margin: 3px 0 0; color: var(--tpl-text); font-size: 14px; }
    .kb-info dd .tpl-chip { margin-right: 4px; }

    .kb-progress { height: 20px; background: var(--tpl-divider); border-radius: 999px; overflow: hidden; }
    .kb-progress-bar {
        height: 100%; background: var(--tpl-green-2); color: #fff;
        font-size: 11px; font-weight: 600; text-align: center; line-height: 20px;
    }
</style>
@stop
