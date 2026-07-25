@extends('adminlte::page')

@section('title', 'Edit KB Article')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Edit Article</h3>
        <small class="text-muted">{{ $article->title }}</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('superadmin.knowledge-base.articles.show', $article) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-eye mr-1"></i> View
        </a>
        <a href="{{ route('superadmin.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to Articles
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
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form action="{{ route('superadmin.knowledge-base.articles.update', $article) }}" method="POST" enctype="multipart/form-data" class="tpl-form">
    @csrf @method('PUT')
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
                        <input type="text" name="title" class="form-control form-control-lg" value="{{ old('title', $article->title) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content', $article->content) }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label>Excerpt</label>
                        <textarea name="excerpt" class="form-control" rows="2" maxlength="500">{{ old('excerpt', $article->excerpt) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Existing Attachments --}}
            @if($article->attachments->count())
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-paperclip"></i> Current Attachments</h3>
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <tbody>
                        @foreach($article->attachments as $att)
                        <tr>
                            <td><i class="fas fa-file mr-1 text-muted"></i> {{ $att->file_name }}</td>
                            <td class="text-muted text-nowrap">{{ $att->formatted_size }}</td>
                            <td class="text-right" style="width:100px;">
                                <label class="kb-remove-att mb-0">
                                    <input type="checkbox" name="remove_attachments[]" value="{{ $att->id }}">
                                    <span>Remove</span>
                                </label>
                            </td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- Add New Attachments --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h3 class="tpl-card-title"><i class="fas fa-plus-circle"></i> Add New Attachments</h3>
                </div>
                <div class="tpl-card-body">
                    <input type="file" name="attachments[]" class="form-control-file" multiple>
                    <small class="text-muted d-block mt-1">Max 10MB per file.</small>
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
                            @foreach(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $val => $label)
                                <option value="{{ $val }}" {{ old('status', $article->status) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Visibility</label>
                        <select name="visibility" class="form-control">
                            @foreach(['public' => 'Public (Everyone)', 'staff' => 'Staff Only', 'admin' => 'Admin Only'] as $val => $label)
                                <option value="{{ $val }}" {{ old('visibility', $article->visibility) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">— Uncategorized —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tags</label>
                        <input type="text" name="tags" class="form-control" value="{{ old('tags', $article->tags->pluck('name')->implode(', ')) }}">
                    </div>
                    <label class="tpl-switch-row mb-3">
                        <span class="tpl-switch">
                            <input type="hidden" name="is_pinned" value="0">
                            <input type="checkbox" id="is_pinned" name="is_pinned" value="1" {{ old('is_pinned', $article->is_pinned) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </span>
                        <span><i class="fas fa-thumbtack mr-1"></i> Pin to Top</span>
                    </label>

                    {{-- Meta info --}}
                    <div class="kb-meta">
                        <span><strong>Created:</strong> {{ $article->created_at->format('M d, Y') }}</span>
                        <span><strong>Views:</strong> {{ number_format($article->view_count) }}</span>
                        @if($article->published_at)
                            <span><strong>Published:</strong> {{ $article->published_at->format('M d, Y H:i') }}</span>
                        @endif
                    </div>
                </div>
                <div class="tpl-card-foot" style="justify-content: stretch; flex-direction: column; align-items: stretch; gap: 8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Update Article</button>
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
    .kb-remove-att { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--tpl-red); cursor: pointer; }
    .kb-meta { display: flex; flex-direction: column; gap: 5px; font-size: 12.5px; color: var(--tpl-text-3); }
    .kb-meta strong { color: var(--tpl-text-2); }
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
