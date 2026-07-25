@extends('adminlte::page')

@section('title', 'New Blog Post')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">New Blog Post</h3>
        <small class="text-muted">Write and publish a public website article</small>
    </div>
    <a href="{{ route('superadmin.blog-posts.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Posts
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

<form action="{{ route('superadmin.blog-posts.store') }}" method="POST" enctype="multipart/form-data" class="tpl-form">
    @csrf
    <div class="row">
        {{-- LEFT COLUMN: Main Content --}}
        <div class="col-lg-8">
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-pen-nib"></i> Post Details</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Post Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg" placeholder="Enter blog post title" value="{{ old('title') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Excerpt / Summary</label>
                        <textarea name="excerpt" class="form-control" rows="3" placeholder="A short summary for listing cards (max 500 chars)">{{ old('excerpt') }}</textarea>
                        <small class="text-muted">Appears on blog listing page. If empty, auto-generated from content.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label>Content</label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- SEO Section --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-search"></i> SEO &amp; Meta Data</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>SEO Title</label>
                        <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title') }}">
                        <small class="text-muted">Leave blank to use Post Title</small>
                    </div>
                    <div class="form-group">
                        <label>Meta Description</label>
                        <textarea name="seo_description" class="form-control" rows="3">{{ old('seo_description') }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label>Keywords (comma separated)</label>
                        <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Sidebar --}}
        <div class="col-lg-4">
            {{-- Publish Settings --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-paper-plane"></i> Publish</h3>
                </div>
                <div class="tpl-card-body">
                    <label class="tpl-switch-row mb-3">
                        <span class="tpl-switch">
                            <input type="hidden" name="is_published" value="0">
                            <input type="checkbox" id="is_published" name="is_published" value="1" {{ old('is_published') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </span>
                        <span>Publish Now</span>
                    </label>
                    <div class="form-group">
                        <label>Schedule Date</label>
                        <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at') }}">
                        <small class="text-muted">Leave empty to publish immediately</small>
                    </div>
                    <div class="form-group mb-0">
                        <label>Custom Slug (URL)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug') }}">
                        <small class="text-muted">Auto-generated from title if blank</small>
                    </div>
                </div>
                <div class="tpl-card-foot" style="justify-content: stretch; flex-direction: column; align-items: stretch; gap: 8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Save Post</button>
                    <a href="{{ route('superadmin.blog-posts.index') }}" class="btn tpl-btn-ghost btn-block">Cancel</a>
                </div>
            </div>

            {{-- Category --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-folder"></i> Category</h3>
                </div>
                <div class="tpl-card-body">
                    <select name="category_id" class="form-control">
                        <option value="">— No Category —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Tags --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-tags"></i> Tags</h3>
                </div>
                <div class="tpl-card-body">
                    <input type="text" name="tags" class="form-control" value="{{ old('tags') }}" placeholder="education, tips, school">
                    <small class="text-muted">Comma separated</small>
                </div>
            </div>

            {{-- Featured Image --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-image"></i> Featured Image</h3>
                </div>
                <div class="tpl-card-body text-center">
                    <div class="tpl-img-drop mb-2">
                        <span class="text-muted"><i class="fas fa-image mr-1"></i> No Image</span>
                    </div>
                    <input type="file" name="featured_image" class="form-control-file">
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    .tpl-switch-row { display: flex; align-items: center; gap: 10px; cursor: pointer; margin: 0; font-weight: 600; color: var(--tpl-text); }
    .tpl-img-drop {
        height: 150px; background: var(--tpl-bg-soft);
        display: flex; align-items: center; justify-content: center;
        border: 1px dashed var(--tpl-border-strong); border-radius: var(--tpl-radius-sm);
    }
</style>
@stop

@section('plugins.Summernote', true)

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 400,
            placeholder: 'Write your blog post here...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video', 'hr']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
    });
</script>
@stop
