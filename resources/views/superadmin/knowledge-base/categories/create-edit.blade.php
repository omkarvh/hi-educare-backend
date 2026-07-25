@extends('adminlte::page')

@php $isEdit = isset($category); @endphp

@section('title', $isEdit ? 'Edit Category' : 'Add Category')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">{{ $isEdit ? 'Edit' : 'Add' }} Category</h3>
        <small class="text-muted">Knowledge base category</small>
    </div>
    <a href="{{ route('superadmin.knowledge-base.categories.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Categories
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

@if($errors->any())
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i> Please fix the following:
        <ul class="mb-0 mt-1 pl-3">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form action="{{ $isEdit ? route('superadmin.knowledge-base.categories.update', $category) : route('superadmin.knowledge-base.categories.store') }}" method="POST" class="tpl-form">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-layer-group"></i> Category Details</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $category->name ?? '') }}" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Parent Category</label>
                                <select name="parent_id" class="form-control">
                                    <option value="">— None (Root) —</option>
                                    @foreach($parentCategories as $parent)
                                        <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id ?? '') == $parent->id ? 'selected' : '' }}>
                                            {{ $parent->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Icon Class</label>
                                <input type="text" name="icon" class="form-control" placeholder="e.g. fas fa-book" value="{{ old('icon', $category->icon ?? '') }}">
                                <small class="text-muted">FontAwesome class name</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="1000">{{ old('description', $category->description ?? '') }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label>Visibility <span class="text-danger">*</span></label>
                                <select name="visibility" class="form-control" required>
                                    @foreach(['public' => 'Public (Everyone)', 'staff' => 'Staff Only', 'admin' => 'Admin Only'] as $val => $label)
                                        <option value="{{ $val }}" {{ old('visibility', $category->visibility ?? 'public') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label>Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="d-block">Status</label>
                                <label class="tpl-switch-row mt-1">
                                    <span class="tpl-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
                                        <span class="slider"></span>
                                    </span>
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('superadmin.knowledge-base.categories.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $isEdit ? 'Update' : 'Create' }} Category</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-lightbulb" style="color: var(--tpl-primary);"></i> Tips</div>
                    <ul class="tpl-tips">
                        <li>Pick a <strong>Parent Category</strong> to nest this as a sub-category.</li>
                        <li><strong>Visibility</strong> controls who can see the category — public, staff, or admin only.</li>
                        <li>The <strong>icon</strong> uses any FontAwesome class, e.g. <code>fas fa-book</code>.</li>
                        <li>Set <strong>Status</strong> to inactive to hide it without deleting.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    .tpl-switch-row { display: flex; align-items: center; gap: 10px; cursor: pointer; margin: 0; font-weight: 600; color: var(--tpl-text); }
</style>
@stop
