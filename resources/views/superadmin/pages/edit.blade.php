@extends('adminlte::page')

@section('title', 'Edit Page')

@section('content_header')
    <h1>
        Edit Page: {{ $page->title }}
        <a href="{{ url($page->slug) }}" target="_blank" class="btn btn-outline-secondary btn-sm float-right"><i class="fas fa-eye"></i> View Page</a>
    </h1>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<form action="{{ route('superadmin.pages.update', $page->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        {{-- LEFT COLUMN: Main Content --}}
        <div class="col-md-9">
            <div class="card card-primary card-outline">
                <div class="card-body">
                    <div class="form-group">
                        <label>Page Title</label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg" value="{{ old('title', $page->title) }}" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Content (Full HTML Editor)</label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content', $page->content) }}</textarea>
                    </div>
                </div>
            </div>
            
            {{-- SEO Section --}}
            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title">SEO & Meta Data</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>SEO Title</label>
                        <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $page->seo_title) }}">
                    </div>
                    <div class="form-group">
                        <label>Meta Description</label>
                        <textarea name="seo_description" class="form-control" rows="3">{{ old('seo_description', $page->seo_description) }}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Keywords (comma separated)</label>
                        <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords', $page->seo_keywords) }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Sidebar Settings --}}
        <div class="col-md-3">
            <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Publish</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="1" {{ $page->is_published ? 'selected' : '' }}>Published</option>
                            <option value="0" {{ !$page->is_published ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Custom Slug (URL)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug', $page->slug) }}">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> Update Page</button>
                    <a href="{{ route('superadmin.pages.index') }}" class="btn btn-default btn-block">Cancel</a>
                </div>
            </div>

            <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Featured Image</h3></div>
                <div class="card-body text-center">
                    @if($page->featured_image)
                        <img src="{{ \App\Support\Media::url($page->featured_image) }}" class="img-fluid mb-2 border rounded" style="max-height: 150px;">
                    @else
                        <div class="image-preview mb-2" style="height: 150px; background: #f4f6f9; display: flex; align-items: center; justify-content: center; border: 1px dashed #ccc;">
                            <span class="text-muted">No Image</span>
                        </div>
                    @endif
                    <input type="file" name="featured_image" class="form-control-file">
                </div>
            </div>
            
            <div class="card card-danger mt-3">
                 <div class="card-header"><h3 class="card-title">Danger Zone</h3></div>
                 <div class="card-body">
                      <p class="small">Delete this page permanently?</p>
                      <button type="button" class="btn btn-danger btn-block" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete Page</button>
                 </div>
            </div>
        </div>
    </div>
</form>

{{-- Separate Hidden Delete Form --}}
<form id="delete-page-form" action="{{ route('superadmin.pages.destroy', $page->id) }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@stop

@section('plugins.Summernote', true)

@section('js')
<script>
    $(document).ready(function() {
        // Initialize Summernote
        const $summernote = $('#summernote').summernote({
            height: 400,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video', 'hr']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            callbacks: {
                onChange: function(contents, $editable) {
                    // Pre-sync on change for extra safety
                    $('#summernote').val(contents);
                }
            }
        });

        // Robust Sync on Form Submit
        $('form').on('submit', function() {
            if ($('#summernote').summernote('isEmpty')) {
                $('#summernote').val('');
            } else {
                // Force sync Summernote content to textarea
                const content = $('#summernote').summernote('code');
                $('#summernote').val(content);
            }
        });
    });

    function confirmDelete() {
        if (confirm('Are you sure you want to delete this page? This action cannot be undone.')) {
            document.getElementById('delete-page-form').submit();
        }
    }
</script>
@stop
