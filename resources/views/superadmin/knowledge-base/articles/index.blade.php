@extends('adminlte::page')

@section('title', 'Knowledge Base - Articles')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">KB Articles</h3>
        <small class="text-muted">Help articles &amp; documentation</small>
    </div>
    <a href="{{ route('superadmin.knowledge-base.articles.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> New Article
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

@if(session('success'))
    <div class="tpl-banner is-success mb-3">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

{{-- Stat tiles --}}
<div class="row mb-3">
    <div class="col-lg-3 col-6 mb-3 mb-lg-0">
        <div class="tpl-stat">
            <span class="tpl-ico is-blue"><i class="fas fa-file-alt"></i></span>
            <div><div class="tpl-stat-num">{{ $stats['total'] }}</div><div class="tpl-stat-label">Total Articles</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6 mb-3 mb-lg-0">
        <div class="tpl-stat">
            <span class="tpl-ico is-green"><i class="fas fa-check-circle"></i></span>
            <div><div class="tpl-stat-num">{{ $stats['published'] }}</div><div class="tpl-stat-label">Published</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="tpl-stat">
            <span class="tpl-ico is-amber"><i class="fas fa-pencil-alt"></i></span>
            <div><div class="tpl-stat-num">{{ $stats['drafts'] }}</div><div class="tpl-stat-label">Drafts</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="tpl-stat">
            <span class="tpl-ico is-violet"><i class="fas fa-eye"></i></span>
            <div><div class="tpl-stat-num">{{ number_format($stats['views']) }}</div><div class="tpl-stat-label">Total Views</div></div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <form method="GET" class="row align-items-end">
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search articles..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-0">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Filter</button>
                <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">Clear</a>
            </div>
        </form>
    </div>
</div>

{{-- Articles Table --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h3 class="tpl-card-title"><i class="fas fa-book-open"></i> All Articles</h3>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th>Views</th>
                    <th>Updated</th>
                    <th class="text-right" style="width:130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $statusTone = ['published' => 'is-green', 'draft' => 'is-amber', 'archived' => 'is-muted'];
                    $visTone = ['public' => 'is-green', 'staff' => 'is-blue', 'admin' => 'is-amber'];
                @endphp
                @forelse($articles as $article)
                <tr>
                    <td>
                        @if($article->is_pinned)<i class="fas fa-thumbtack text-warning mr-1" title="Pinned"></i>@endif
                        <a href="{{ route('superadmin.knowledge-base.articles.show', $article) }}" class="kb-art-title">{{ $article->title }}</a>
                        @if($article->tags->count())
                            <div class="mt-1">
                                @foreach($article->tags->take(3) as $tag)
                                    <span class="tpl-chip is-muted">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ $article->category->name ?? '—' }}</td>
                    <td><span class="tpl-chip {{ $statusTone[$article->status] ?? 'is-muted' }}">{{ ucfirst($article->status) }}</span></td>
                    <td><span class="tpl-chip {{ $visTone[$article->visibility] ?? 'is-muted' }}">{{ ucfirst($article->visibility) }}</span></td>
                    <td>{{ number_format($article->view_count) }}</td>
                    <td class="text-nowrap text-muted">{{ $article->updated_at->diffForHumans() }}</td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('superadmin.knowledge-base.articles.edit', $article) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                        <a href="{{ route('superadmin.knowledge-base.articles.show', $article) }}" class="tpl-icon-btn" title="View"><i class="fas fa-eye"></i></a>
                        <form action="{{ route('superadmin.knowledge-base.articles.destroy', $article) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this article?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-file-alt"></i></div>
                            <div class="tpl-empty-title">No articles found</div>
                            <div class="tpl-empty-sub">Try adjusting your filters, or create a new article.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($articles->hasPages())
    <div class="tpl-card-foot" style="justify-content: center;">
        {{ $articles->appends(request()->query())->links() }}
    </div>
    @endif
</div>
@stop

@section('css')
<style>
    .tpl-stat {
        display: flex; align-items: center; gap: 14px;
        background: #fff; border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius); padding: 16px; height: 100%;
    }
    .tpl-stat .tpl-ico { width: 46px; height: 46px; font-size: 1.15rem; }
    .tpl-stat-num { font-size: 1.5rem; font-weight: 800; line-height: 1.1; color: var(--tpl-text); }
    .tpl-stat-label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); }
    .kb-art-title { font-weight: 600; color: var(--tpl-text); }
    .kb-art-title:hover { color: var(--tpl-primary); }
</style>
@stop
