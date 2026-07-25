@extends('adminlte::page')

@section('title', 'Blog Posts')

@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Blog Posts</h3>
        <small class="text-muted">Public website articles &amp; product updates</small>
    </div>
    <a href="{{ route('superadmin.blog-posts.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> New Blog Post
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

{{-- Stat tiles --}}
<div class="row tpl-stats mb-3">
    <div class="col-lg-3 col-6 mb-3 mb-lg-0">
        <div class="tpl-stat">
            <span class="tpl-ico is-blue"><i class="fas fa-blog"></i></span>
            <div>
                <div class="tpl-stat-num">{{ $stats['total'] }}</div>
                <div class="tpl-stat-label">Total Posts</div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6 mb-3 mb-lg-0">
        <div class="tpl-stat">
            <span class="tpl-ico is-green"><i class="fas fa-check-circle"></i></span>
            <div>
                <div class="tpl-stat-num">{{ $stats['published'] }}</div>
                <div class="tpl-stat-label">Published</div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="tpl-stat">
            <span class="tpl-ico is-amber"><i class="fas fa-pencil-alt"></i></span>
            <div>
                <div class="tpl-stat-num">{{ $stats['draft'] }}</div>
                <div class="tpl-stat-label">Drafts</div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="tpl-stat">
            <span class="tpl-ico is-gray"><i class="fas fa-eye"></i></span>
            <div>
                <div class="tpl-stat-num">{{ number_format($stats['views']) }}</div>
                <div class="tpl-stat-label">Total Views</div>
            </div>
        </div>
    </div>
</div>

<table class="table tpl-table" id="blog-posts-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Title</th>
            <th>Category</th>
            <th>Author</th>
            <th>Status</th>
            <th>Views</th>
            <th>Published</th>
            <th class="text-right" style="width:140px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($posts as $post)
        <tr>
            <td class="tpl-td-num">{{ $post->id }}</td>
            <td>
                <span class="bp-title">{{ $post->title }}</span>
                @if($post->reading_time)
                    <small class="d-block text-muted mt-1"><i class="far fa-clock mr-1"></i>{{ $post->reading_time }} min read</small>
                @endif
            </td>
            <td>
                @if($post->category)
                    <span class="tpl-chip is-indigo">{{ $post->category->name }}</span>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td class="text-nowrap">{{ $post->author?->name ?? '—' }}</td>
            <td>
                @if($post->is_published)
                    <span class="tpl-chip is-green">Published</span>
                @else
                    <span class="tpl-chip is-amber">Draft</span>
                @endif
            </td>
            <td><span class="tpl-chip is-muted">{{ number_format($post->views_count) }}</span></td>
            <td class="text-nowrap">
                @if($post->published_at)
                    {{ $post->published_at->format('M d, Y') }}
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td class="text-right text-nowrap">
                @if($post->is_published)
                    <a href="{{ url('blog/' . $post->slug) }}" target="_blank" class="tpl-icon-btn" title="View on site"><i class="fas fa-eye"></i></a>
                @endif
                <a href="{{ route('superadmin.blog-posts.edit', $post->id) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                <form action="{{ route('superadmin.blog-posts.destroy', $post->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this blog post?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($posts->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-blog"></i></div>
            <div class="tpl-empty-title">No blog posts yet</div>
            <div class="tpl-empty-sub mb-3">Publish articles and product updates to your public website.</div>
            <a href="{{ route('superadmin.blog-posts.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> New Blog Post
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .bp-title { font-weight: 600; color: var(--tpl-text); }
    .tpl-stat {
        display: flex; align-items: center; gap: 14px;
        background: #fff; border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius); padding: 16px;
        height: 100%;
    }
    .tpl-stat .tpl-ico { width: 46px; height: 46px; font-size: 1.15rem; }
    .tpl-stat-num { font-size: 1.5rem; font-weight: 800; line-height: 1.1; color: var(--tpl-text); }
    .tpl-stat-label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); }
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    tplDataTable('#blog-posts-table', {
        tplTitle: '<i class="fas fa-blog"></i> All Blog Posts',
        tplView: { key: 'superadmin-blog-posts' },
        columnDefs: [
            { targets: 0, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        language: { searchPlaceholder: 'Search posts…' }
    });
});
</script>
@endpush
