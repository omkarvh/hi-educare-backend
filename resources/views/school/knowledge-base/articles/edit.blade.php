@extends('adminlte::page')

@section('title', 'Edit KB Article')

@section('plugins.Summernote', true)

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-book-open mr-2"></i>Edit Article</h3>
        <small class="text-muted">{{ $article->title }}</small>
    </div>
    <div class="d-flex flex-wrap" style="gap:8px;">
        <a href="{{ route('school.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
        <a href="{{ route('school.knowledge-base.articles.show', $article) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-eye mr-1"></i> View
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.knowledge-base.articles.update', $article) }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row">
        <div class="col-lg-9 mb-3">
            <div class="tpl-card no-hover tpl-form mb-3">
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="title">Article Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg @error('title') is-invalid @enderror"
                               value="{{ old('title', $article->title) }}" required>
                        @error('title')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="summernote">Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content', $article->content) }}</textarea>
                        @error('content')<span class="text-danger small d-block mt-1">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group mb-0">
                        <label for="excerpt">Excerpt</label>
                        <textarea name="excerpt" id="excerpt" class="form-control @error('excerpt') is-invalid @enderror"
                                  rows="2" maxlength="500">{{ old('excerpt', $article->excerpt) }}</textarea>
                        @error('excerpt')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="form-text text-muted">Short summary shown in search results and listings.</small>
                    </div>
                </div>
            </div>

            @if($article->attachments->count())
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-paperclip"></i> Current Attachments</h5>
                    <span class="tpl-chip is-muted">{{ $article->attachments->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <tbody>
                            @foreach($article->attachments as $att)
                            <tr>
                                <td><i class="fas fa-file kb-file-ico"></i> {{ $att->file_name }}</td>
                                <td class="text-muted text-nowrap">{{ $att->formatted_size }}</td>
                                <td width="110" class="text-right">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="rm_{{ $att->id }}"
                                               name="remove_attachments[]" value="{{ $att->id }}">
                                        <label class="custom-control-label text-danger font-weight-normal" for="rm_{{ $att->id }}">
                                            <small>Remove</small>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="tpl-card-foot justify-content-start">
                    <small class="text-muted">Ticked files are deleted when you save.</small>
                </div>
            </div>
            @endif

            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-plus-circle"></i> Add Attachments</h5>
                </div>
                <div class="tpl-card-body">
                    <input type="file" name="attachments[]" class="form-control-file" multiple>
                    <small class="form-text text-muted">Max 10MB per file.</small>
                    @error('attachments.*')<span class="text-danger small d-block mt-1">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-paper-plane"></i> Publish Settings</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            @foreach(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $val => $label)
                                <option value="{{ $val }}" {{ old('status', $article->status) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="visibility">Visibility</label>
                        <select name="visibility" id="visibility" class="form-control">
                            @foreach(['staff' => 'Staff & Admin', 'admin' => 'Admin Only'] as $val => $label)
                                <option value="{{ $val }}" {{ old('visibility', $article->visibility) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Articles are visible within your school only.</small>
                    </div>
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select name="category_id" id="category_id" class="form-control">
                            <option value="">&mdash; Uncategorized &mdash;</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}@if($cat->isGlobal()) (Global) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tags">Tags <span class="text-muted">(comma separated)</span></label>
                        <input type="text" name="tags" id="tags" class="form-control"
                               value="{{ old('tags', $article->tags->pluck('name')->implode(', ')) }}">
                    </div>
                    <div class="form-group">
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <input type="hidden" name="is_pinned" value="0">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" id="is_pinned" name="is_pinned" value="1"
                                       {{ old('is_pinned', $article->is_pinned) ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <label for="is_pinned" class="mb-0 font-weight-normal" style="cursor:pointer;">
                                <i class="fas fa-thumbtack mr-1"></i> Pin to top
                            </label>
                        </div>
                    </div>

                    <div class="kb-stats mb-0">
                        <div><span>Views</span><strong>{{ number_format($article->view_count) }}</strong></div>
                        @if($article->published_at)
                            <div><span>Published</span><strong>{{ $article->published_at->format('M d, Y') }}</strong></div>
                        @endif
                    </div>
                </div>
                <div class="tpl-card-foot flex-column" style="gap:8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Update</button>
                    <a href="{{ route('school.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost btn-block m-0">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    .kb-file-ico { color: var(--tpl-text-muted); margin-right: 6px; }
    .kb-stats {
        border-top: 1px solid var(--tpl-divider);
        padding-top: 10px;
        font-size: 12.5px;
        color: var(--tpl-text-3);
    }
    .kb-stats > div { display: flex; justify-content: space-between; padding: 3px 0; }
    .kb-stats strong { color: var(--tpl-text-2); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 350,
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
