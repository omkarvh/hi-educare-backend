@extends('adminlte::page')

@section('title', 'Edit Blog Post')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Edit Blog Post</h3>
        <small class="text-muted">{{ $blogPost->title }}</small>
    </div>
    <div class="tpl-head-actions">
        @if($blogPost->is_published)
            <a href="{{ url('blog/' . $blogPost->slug) }}" target="_blank" class="btn tpl-btn-ghost">
                <i class="fas fa-eye mr-1"></i> View Post
            </a>
        @endif
        <a href="{{ route('superadmin.blog-posts.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to Posts
        </a>
    </div>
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

<form action="{{ route('superadmin.blog-posts.update', $blogPost->id) }}" method="POST" enctype="multipart/form-data" class="tpl-form">
    @csrf
    @method('PUT')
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
                        <input type="text" name="title" id="title" class="form-control form-control-lg" value="{{ old('title', $blogPost->title) }}" required>
                    </div>

                    <div class="form-group">
                        <label>Excerpt / Summary</label>
                        <textarea name="excerpt" class="form-control" rows="3">{{ old('excerpt', $blogPost->excerpt) }}</textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label>Content</label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content', $blogPost->content) }}</textarea>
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
                        <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $blogPost->seo_title) }}">
                    </div>
                    <div class="form-group">
                        <label>Meta Description</label>
                        <textarea name="seo_description" class="form-control" rows="3">{{ old('seo_description', $blogPost->seo_description) }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label>Keywords (comma separated)</label>
                        <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords', $blogPost->seo_keywords) }}">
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
                            <input type="checkbox" id="is_published" name="is_published" value="1" {{ old('is_published', $blogPost->is_published) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </span>
                        <span>Published</span>
                    </label>
                    <div class="form-group">
                        <label>Schedule Date</label>
                        <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $blogPost->published_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="form-group mb-0">
                        <label>Custom Slug (URL)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug', $blogPost->slug) }}">
                    </div>

                    {{-- Post Stats --}}
                    <div class="tpl-post-stats mt-3">
                        <span><i class="fas fa-eye"></i> {{ number_format($blogPost->views_count) }} views</span>
                        <span><i class="far fa-clock"></i> {{ $blogPost->reading_time ?? '?' }} min read</span>
                        <span><i class="far fa-calendar"></i> Created {{ $blogPost->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                <div class="tpl-card-foot" style="justify-content: stretch; flex-direction: column; align-items: stretch; gap: 8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Update Post</button>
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
                            <option value="{{ $cat->id }}" {{ old('category_id', $blogPost->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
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
                    <input type="text" name="tags" class="form-control" value="{{ old('tags', is_array($blogPost->tags) ? implode(', ', $blogPost->tags) : '') }}">
                    <small class="text-muted">Comma separated</small>
                </div>
            </div>

            {{-- Featured Image --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-image"></i> Featured Image</h3>
                </div>
                <div class="tpl-card-body text-center">
                    @if($blogPost->featured_image)
                        <img src="{{ \App\Support\Media::url($blogPost->featured_image) }}" class="img-fluid mb-2 rounded" style="max-height: 150px; border: 1px solid var(--tpl-border);">
                    @else
                        <div class="tpl-img-drop mb-2">
                            <span class="text-muted"><i class="fas fa-image mr-1"></i> No Image</span>
                        </div>
                    @endif
                    <input type="file" name="featured_image" class="form-control-file">
                </div>
            </div>

            {{-- Danger Zone --}}
            <div class="tpl-card no-hover tpl-danger-card">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-exclamation-triangle" style="color: var(--tpl-red);"></i> Danger Zone</h3>
                </div>
                <div class="tpl-card-body">
                    <p class="small text-muted mb-2">Delete this blog post permanently? This action cannot be undone.</p>
                    <button type="button" class="btn tpl-btn-danger btn-block" onclick="confirmDelete()"><i class="fas fa-trash mr-1"></i> Delete Post</button>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Separate Delete Form --}}
<form id="delete-post-form" action="{{ route('superadmin.blog-posts.destroy', $blogPost->id) }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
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
    .tpl-post-stats { display: flex; flex-direction: column; gap: 6px; }
    .tpl-post-stats span { font-size: 12.5px; color: var(--tpl-text-3); }
    .tpl-post-stats i { width: 16px; text-align: center; margin-right: 4px; color: var(--tpl-text-muted); }
    .tpl-danger-card { border-color: var(--tpl-red-soft); }
    .tpl-danger-card .tpl-card-head { border-bottom-color: var(--tpl-red-soft); }
    .tpl-btn-danger {
        background: var(--tpl-red); color: #fff !important; border: none;
        font-weight: 600; border-radius: var(--tpl-radius-sm); padding: 8px 16px;
        transition: filter .15s ease;
    }
    .tpl-btn-danger:hover { filter: brightness(1.08); color: #fff !important; }
</style>
@stop

@section('plugins.Summernote', true)

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 400,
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
            ],
            callbacks: {
                onChange: function(contents) {
                    $('#summernote').val(contents);
                }
            }
        });

        $('form').on('submit', function() {
            if ($('#summernote').summernote('isEmpty')) {
                $('#summernote').val('');
            } else {
                $('#summernote').val($('#summernote').summernote('code'));
            }
        });
    });

    function confirmDelete() {
        if (confirm('Are you sure you want to delete this blog post? This action cannot be undone.')) {
            document.getElementById('delete-post-form').submit();
        }
    }
</script>
@stop
