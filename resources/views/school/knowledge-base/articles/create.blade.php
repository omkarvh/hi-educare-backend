@extends('adminlte::page')

@section('title', 'Create KB Article')

@section('plugins.Summernote', true)

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-book-open mr-2"></i>Create Article</h3>
        <small class="text-muted">Written for your school &mdash; platform articles cannot be edited here</small>
    </div>
    <a href="{{ route('school.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Help Center
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.knowledge-base.articles.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        <div class="col-lg-9 mb-3">
            <div class="tpl-card no-hover tpl-form mb-3">
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="title">Article Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg @error('title') is-invalid @enderror"
                               placeholder="Enter article title" value="{{ old('title') }}" required>
                        @error('title')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="summernote">Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content') }}</textarea>
                        @error('content')<span class="text-danger small d-block mt-1">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group mb-0">
                        <label for="excerpt">Excerpt</label>
                        <textarea name="excerpt" id="excerpt" class="form-control @error('excerpt') is-invalid @enderror"
                                  rows="2" maxlength="500">{{ old('excerpt') }}</textarea>
                        @error('excerpt')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="form-text text-muted">Short summary shown in search results and listings.</small>
                    </div>
                </div>
            </div>

            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-paperclip"></i> Attachments</h5>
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
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ old('status', 'published') === 'published' ? 'selected' : '' }}>Published</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="visibility">Visibility</label>
                        <select name="visibility" id="visibility" class="form-control">
                            <option value="staff" {{ old('visibility', 'staff') === 'staff' ? 'selected' : '' }}>Staff &amp; Admin</option>
                            <option value="admin" {{ old('visibility') === 'admin' ? 'selected' : '' }}>Admin Only</option>
                        </select>
                        <small class="form-text text-muted">Articles are visible within your school only.</small>
                    </div>
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select name="category_id" id="category_id" class="form-control">
                            <option value="">&mdash; Uncategorized &mdash;</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}@if($cat->isGlobal()) (Global) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tags">Tags <span class="text-muted">(comma separated)</span></label>
                        <input type="text" name="tags" id="tags" class="form-control" placeholder="fees, admission" value="{{ old('tags') }}">
                    </div>
                    <div class="form-group mb-0">
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <input type="hidden" name="is_pinned" value="0">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" id="is_pinned" name="is_pinned" value="1" {{ old('is_pinned') ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <label for="is_pinned" class="mb-0 font-weight-normal" style="cursor:pointer;">
                                <i class="fas fa-thumbtack mr-1"></i> Pin to top
                            </label>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot flex-column" style="gap:8px;">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Publish</button>
                    <a href="{{ route('school.knowledge-base.articles.index') }}" class="btn tpl-btn-ghost btn-block m-0">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 350,
            placeholder: 'Write your article...',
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
