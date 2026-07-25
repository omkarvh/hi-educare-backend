@extends('adminlte::page')

@section('title', 'Blog Categories')

@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Blog Categories</h3>
        <small class="text-muted">Group your public website articles</small>
    </div>
    <a href="{{ route('superadmin.blog-categories.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add Category
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

@if(session('error'))
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
    </div>
@endif

<table class="table tpl-table" id="categories-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">Order</th>
            <th>Name</th>
            <th>Slug</th>
            <th>Posts</th>
            <th>Status</th>
            <th class="text-right" style="width:110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($categories as $category)
        <tr>
            <td class="tpl-td-num">{{ $category->sort_order }}</td>
            <td>
                <span class="bc-name">
                    <i class="{{ $category->icon ?? 'fas fa-folder' }} mr-2" style="color: var(--tpl-primary);"></i>{{ $category->name }}
                </span>
            </td>
            <td><code class="bc-slug">/blog/category/{{ $category->slug }}</code></td>
            <td><span class="tpl-chip is-blue">{{ $category->posts_count }}</span></td>
            <td>
                @if($category->is_active)
                    <span class="tpl-chip is-green">Active</span>
                @else
                    <span class="tpl-chip is-amber">Inactive</span>
                @endif
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('superadmin.blog-categories.edit', $category->id) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                <form action="{{ route('superadmin.blog-categories.destroy', $category->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this category?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($categories->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
            <div class="tpl-empty-title">No categories yet</div>
            <div class="tpl-empty-sub mb-3">Create categories to organise your blog posts on the public website.</div>
            <a href="{{ route('superadmin.blog-categories.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add Category
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .bc-name { font-weight: 600; color: var(--tpl-text); }
    .bc-slug {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px; color: var(--tpl-text-3);
        background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border);
        border-radius: 6px; padding: 2px 8px;
    }
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    tplDataTable('#categories-table', {
        tplTitle: '<i class="fas fa-folder"></i> All Categories',
        tplView: { key: 'superadmin-blog-categories' },
        columnDefs: [
            { targets: 0, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[0, 'asc']],
        language: { searchPlaceholder: 'Search categories…' }
    });
});
</script>
@endpush
