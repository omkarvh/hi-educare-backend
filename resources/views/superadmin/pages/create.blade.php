@extends('adminlte::page')

@section('title', 'Add New Page')

@section('content_header')
    <h1>Add New Page</h1>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<form action="{{ route('superadmin.pages.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    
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
                        <input type="text" name="title" id="title" class="form-control form-control-lg" placeholder="Enter title here" value="{{ old('title') }}" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Content (Full HTML Editor)</label>
                        <textarea name="content" id="summernote" class="form-control">{{ old('content') }}</textarea>
                    </div>
                </div>
            </div>
            
            {{-- SEO Section --}}
            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title">SEO & Meta Data</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>SEO Title</label>
                        <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title') }}">
                        <small class="text-muted">Leave blank to use Page Title</small>
                    </div>
                    <div class="form-group">
                        <label>Meta Description</label>
                        <textarea name="seo_description" class="form-control" rows="3">{{ old('seo_description') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Keywords (comma separated)</label>
                        <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords') }}">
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
                            <option value="1" selected>Published</option>
                            <option value="0">Draft</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Custom Slug (URL)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug') }}">
                        <small class="text-muted">Auto-generated from title if blank.</small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> Publish Page</button>
                    <a href="{{ route('superadmin.pages.index') }}" class="btn btn-default btn-block">Cancel</a>
                </div>
            </div>

            <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Featured Image</h3></div>
                <div class="card-body text-center">
                    <div class="image-preview mb-2" style="height: 150px; background: #f4f6f9; display: flex; align-items: center; justify-content: center; border: 1px dashed #ccc;">
                        <span class="text-muted">No Image</span>
                    </div>
                    <input type="file" name="featured_image" class="form-control-file">
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('plugins.Summernote', true)

@section('js')
<script>
    $(document).ready(function() {
        $('#summernote').summernote({
            height: 400,
            placeholder: 'Start writing your beautiful page content here...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video', 'hr']],
                ['view', ['fullscreen', 'codeview', 'help']] // codeview is CRITICAL for custom HTML
            ]
        });
    });
</script>
@stop
