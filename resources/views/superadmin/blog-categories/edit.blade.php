@extends('adminlte::page')

@section('title', 'Edit Blog Category')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Edit Category</h3>
        <small class="text-muted">{{ $blogCategory->name }}</small>
    </div>
    <a href="{{ route('superadmin.blog-categories.index') }}" class="btn tpl-btn-ghost">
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
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form action="{{ route('superadmin.blog-categories.update', $blogCategory->id) }}" method="POST" class="tpl-form">
    @csrf
    @method('PUT')
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-folder"></i> Category Details</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $blogCategory->name) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Slug (URL)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug', $blogCategory->slug) }}">
                        <small class="text-muted">Will appear as: /blog/category/<strong>{{ $blogCategory->slug }}</strong></small>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $blogCategory->description) }}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label>Icon Class</label>
                                <input type="text" name="icon" class="form-control" value="{{ old('icon', $blogCategory->icon) }}">
                                <small class="text-muted">FontAwesome class</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label>Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $blogCategory->sort_order) }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="d-block">Status</label>
                                <label class="tpl-switch-row mt-1">
                                    <span class="tpl-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $blogCategory->is_active) ? 'checked' : '' }}>
                                        <span class="slider"></span>
                                    </span>
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('superadmin.blog-categories.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Category</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-info-circle" style="color: var(--tpl-primary);"></i> Category Info</div>
                    <ul class="tpl-tips">
                        <li><strong>{{ $blogCategory->posts_count ?? 0 }}</strong> posts currently in this category.</li>
                        <li>Changing the <strong>slug</strong> updates the public URL — existing links may break.</li>
                        <li>Set <strong>Status</strong> to inactive to hide the category without deleting it.</li>
                        <li><strong>Sort order</strong> controls the display sequence (lower shows first).</li>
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
