@extends('adminlte::page')

@section('title', 'Knowledge Base - Categories')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">KB Categories</h3>
        <small class="text-muted">Organise your knowledge base articles</small>
    </div>
    <a href="{{ route('superadmin.knowledge-base.categories.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add Category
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

@php
    $visTone = ['public' => 'is-green', 'staff' => 'is-blue', 'admin' => 'is-amber'];
@endphp

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h3 class="tpl-card-title"><i class="fas fa-layer-group"></i> All Categories</h3>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Visibility</th>
                    <th>Articles</th>
                    <th>Status</th>
                    <th class="text-right" style="width:110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td class="tpl-td-num">{{ $category->sort_order }}</td>
                    <td>
                        <span class="kb-cat-name">
                            @if($category->icon)<i class="{{ $category->icon }} mr-1" style="color: var(--tpl-primary);"></i>@endif
                            {{ $category->name }}
                        </span>
                        @if($category->children->count())
                            <span class="tpl-chip is-muted ml-1">{{ $category->children->count() }} sub</span>
                        @endif
                    </td>
                    <td><code class="kb-slug">{{ $category->slug }}</code></td>
                    <td><span class="tpl-chip {{ $visTone[$category->visibility] ?? 'is-muted' }}">{{ ucfirst($category->visibility) }}</span></td>
                    <td><span class="tpl-chip is-indigo">{{ $category->articles()->count() }}</span></td>
                    <td>
                        <span class="tpl-chip {{ $category->is_active ? 'is-green' : 'is-red' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('superadmin.knowledge-base.categories.edit', $category) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                        <form action="{{ route('superadmin.knowledge-base.categories.destroy', $category) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this category? Articles will be uncategorized.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                {{-- Children --}}
                @foreach($category->children as $child)
                <tr class="kb-child-row">
                    <td class="tpl-td-num"></td>
                    <td>
                        <span class="kb-child-arrow"><i class="fas fa-level-up-alt fa-rotate-90"></i></span>
                        @if($child->icon)<i class="{{ $child->icon }} mr-1 text-muted"></i>@endif
                        {{ $child->name }}
                    </td>
                    <td><code class="kb-slug">{{ $child->slug }}</code></td>
                    <td><span class="tpl-chip {{ $visTone[$child->visibility] ?? 'is-muted' }}">{{ ucfirst($child->visibility) }}</span></td>
                    <td><span class="tpl-chip is-indigo">{{ $child->articles()->count() }}</span></td>
                    <td>
                        <span class="tpl-chip {{ $child->is_active ? 'is-green' : 'is-red' }}">{{ $child->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('superadmin.knowledge-base.categories.edit', $child) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                        <form action="{{ route('superadmin.knowledge-base.categories.destroy', $child) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this sub-category?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @endforeach
                @empty
                <tr>
                    <td colspan="7">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
                            <div class="tpl-empty-title">No categories created yet</div>
                            <div class="tpl-empty-sub">Add categories to organise your knowledge base articles.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    .kb-cat-name { font-weight: 600; color: var(--tpl-text); }
    .kb-child-row td { background: var(--tpl-bg-soft); }
    .kb-child-arrow { color: var(--tpl-text-muted); margin: 0 6px 0 8px; }
    .kb-slug {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 12px; color: var(--tpl-text-3);
        background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border);
        border-radius: 6px; padding: 2px 8px;
    }
</style>
@stop
