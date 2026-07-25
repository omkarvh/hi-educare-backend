@extends('adminlte::page')

@section('title', 'Knowledge Base - Categories')

@php
    // Defined once here, not inside the ownCategories loop: the Platform
    // Categories table below also needs it, and a school with no own
    // categories left it undefined there (every badge fell back to grey).
    $visTones = ['public' => 'is-green', 'staff' => 'is-blue', 'admin' => 'is-amber'];
@endphp

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-layer-group mr-2"></i>KB Categories</h3>
        <small class="text-muted">Group help articles for staff, parents and admins</small>
    </div>
    <a href="{{ route('school.knowledge-base.categories.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add Category
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- School's Own Categories --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-school"></i> Your Categories</h5>
        <span class="tpl-chip is-muted">{{ $ownCategories->count() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th class="tpl-td-num" width="60">Order</th>
                    <th>Name</th>
                    <th>Visibility</th>
                    <th class="text-center">Articles</th>
                    <th>Status</th>
                    <th class="text-right" width="110">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ownCategories as $category)
                    <tr>
                        <td class="tpl-td-num">{{ $category->sort_order }}</td>
                        <td>
                            @if($category->icon)<i class="{{ $category->icon }} kb-icon"></i>@endif
                            <span class="kb-name">{{ $category->name }}</span>
                            @if($category->children->count())
                                <span class="tpl-chip is-muted ml-1">{{ $category->children->count() }} sub</span>
                            @endif
                        </td>
                        <td>
                            <span class="tpl-chip {{ $visTones[$category->visibility] ?? 'is-muted' }}">{{ ucfirst($category->visibility) }}</span>
                        </td>
                        <td class="text-center">{{ $category->articles()->count() }}</td>
                        <td>
                            <span class="tpl-chip {{ $category->is_active ? 'is-green' : 'is-red' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-right text-nowrap">
                            <a href="{{ route('school.knowledge-base.categories.edit', $category) }}" class="tpl-icon-btn" title="Edit category">
                                <i class="fas fa-pen"></i>
                            </a>
                            <form action="{{ route('school.knowledge-base.categories.destroy', $category) }}" method="POST" class="d-inline m-0"
                                  onsubmit="return confirm('Delete this category?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="tpl-icon-btn is-danger" title="Delete category">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>

                    @foreach($category->children as $child)
                        <tr class="kb-child">
                            <td></td>
                            <td>
                                <i class="fas fa-level-up-alt fa-rotate-90 kb-child-arrow"></i>
                                @if($child->icon)<i class="{{ $child->icon }} kb-icon"></i>@endif
                                {{ $child->name }}
                            </td>
                            <td>
                                <span class="tpl-chip {{ $visTones[$child->visibility] ?? 'is-muted' }}">{{ ucfirst($child->visibility) }}</span>
                            </td>
                            <td class="text-center">{{ $child->articles()->count() }}</td>
                            <td>
                                <span class="tpl-chip {{ $child->is_active ? 'is-green' : 'is-red' }}">
                                    {{ $child->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.knowledge-base.categories.edit', $child) }}" class="tpl-icon-btn" title="Edit category">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <form action="{{ route('school.knowledge-base.categories.destroy', $child) }}" method="POST" class="d-inline m-0"
                                      onsubmit="return confirm('Delete this category?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete category">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="6" class="p-0">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-layer-group"></i></div>
                                <div class="tpl-empty-title">No categories yet</div>
                                <div class="tpl-empty-sub mb-3">
                                    Create your own categories to organise articles written for this school.
                                </div>
                                <a href="{{ route('school.knowledge-base.categories.create') }}" class="btn tpl-btn-primary">
                                    <i class="fas fa-plus mr-1"></i> Add Category
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Global Platform Categories (Read-Only) --}}
@if($globalCategories->count())
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-globe"></i> Platform Categories</h5>
        <span class="tpl-chip is-muted">Read-only</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Visibility</th>
                    <th class="text-center">Articles</th>
                </tr>
            </thead>
            <tbody>
                @foreach($globalCategories as $gc)
                <tr>
                    <td>
                        @if($gc->icon)<i class="{{ $gc->icon }} kb-icon"></i>@endif
                        <span class="kb-name">{{ $gc->name }}</span>
                    </td>
                    <td>
                        <span class="tpl-chip {{ $visTones[$gc->visibility] ?? 'is-muted' }}">{{ ucfirst($gc->visibility) }}</span>
                    </td>
                    <td class="text-center">{{ $gc->articles()->published()->count() }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@stop

@section('css')
<style>
    .kb-name { font-weight: 600; color: var(--tpl-text); }
    .kb-icon { color: var(--tpl-primary); margin-right: 6px; width: 16px; text-align: center; }

    /* Child rows sit under their parent, visually indented. */
    .kb-child { background: var(--tpl-bg-soft); }
    .kb-child td:nth-child(2) { padding-left: 32px; }
    .kb-child-arrow { color: var(--tpl-text-muted); margin-right: 4px; font-size: 11px; }
</style>
@stop
