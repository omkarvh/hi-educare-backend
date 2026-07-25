@extends('adminlte::page')

@section('title', 'Create KB Article')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Create Article</h3>
        <small class="text-muted">Add a knowledge base article</small>
    </div>
    <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Articles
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

<form action="{{ route('superadmin.knowledge-base.articles.store') }}" method="POST" enctype="multipart/form-data" class="tpl-form">
    @csrf
    <div class="row">
        {{-- Left: Main Content --}}
        <div class="col-lg-8">
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-book-open"></i> Article Content</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Article Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-lg" placeholder="Enter article title" value="{{ old('title') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content') }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label>Excerpt <small class="text-muted">(optional summary)</small></label>
                        <textarea name="excerpt" class="form-control" rows="2" maxlength="500">{{ old('excerpt') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Attachments --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-paperclip"></i> Attachments</h3>
                </div>
                <div class="tpl-card-body">
                    <input type="file" name="attachments[]" class="form-control-file" multiple>
                    <small class="text-muted d-block mt-1">Max 10MB per file. PDF, DOC, images, etc.</small>
                </div>
            </div>
        </div>

        {{-- Right: Sidebar --}}
        <div class="col-lg-4">
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-paper-plane"></i> Publish Settings</h3>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ old('status', 'published') === 'published' ? 'selected' : '' }}>Published</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Visibility</label>
                        <select name="visibility" class="form-control">
                            <option value="public" {{ old('visibility', 'public') === 'public' ? 'selected' : '' }}>Public (Everyone)</option>
                            <option value="staff" {{ old('visibility') === 'staff' ? 'selected' : '' }}>Staff Only</option>
                            <option value="admin" {{ old('visibility') === 'admin' ? 'selected' : '' }}>Admin Only</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">— Uncategorized —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tags <small class="text-muted">(comma separated)</small></label>
                        <input type="text" name="tags" class="form-control" placeholder="e.g. fees, admission" value="{{ old('tags') }}">
                    </div>
                    <label class="tpl-switch-row mb-0">
                        <span class="tpl-switch">
                            <input type="hidden" name="is_pinned" value="0">
                            <input type="checkbox" id="is_pinned" name="is_pinned" value="1" {{ old('is_pinned') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </span>
                        <span><i class="fas fa-thumbtack mr-1"></i> Pin to Top</span>
                    </label>
                </div>
                <div class="tpl-card-foot" style="justify-content: stretch; flex-direction: column; align-items: stretch; gap: 8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Publish Article</button>
                    <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost btn-block">Cancel</a>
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

@section('plugins.Summernote', true)

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 350,
            placeholder: 'Write your article content here...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'strikethrough', 'clear']],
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
