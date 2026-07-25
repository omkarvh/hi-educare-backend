@extends('adminlte::page')

@section('title', 'Edit Template')

@section('content_header')
    <h1>Edit Template</h1>
@stop

@section('plugins.Summernote', true)

@section('content')
<div class="container-fluid">
    <div class="row">
        {{-- Form Column --}}
        <div class="col-md-9">
            <div class="card card-warning card-outline">
                <div class="card-header">
                    <h3 class="card-title">Edit Template: {{ $template->name }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('superadmin.templates.update', $template->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="name">Template Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" id="name" value="{{ $template->name }}" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="category">Category <span class="text-danger">*</span></label>
                                <input type="text" name="category" class="form-control" id="category" value="{{ $template->category }}" required>
                            </div>
                        </div>

                        {{-- Thumbnail Upload / Replace / Remove --}}
                        <div class="form-group">
                            <label>Thumbnail Preview Image <span class="text-muted">(Optional)</span></label>
                            <div class="d-flex align-items-start">
                                <div class="thumbnail-upload-box mr-3" id="thumbnail-upload-box" style="width: 160px; min-height: 120px; border: 2px dashed {{ $template->thumbnail_path ? '#28a745' : '#ced4da' }}; border-radius: .5rem; display: flex; align-items: center; justify-content: center; cursor: pointer; background: #f8f9fa; overflow: hidden; transition: border-color 0.2s;" onclick="document.getElementById('thumbnail-input').click()">
                                    @if($template->thumbnail_url)
                                        <div id="thumbnail-placeholder" class="text-center p-2" style="display: none;">
                                            <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                            <p class="small text-muted mb-0 mt-1">Click to replace</p>
                                        </div>
                                        <img id="thumbnail-preview" src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}" style="width: 100%; height: 100%; object-fit: contain;">
                                    @else
                                        <div id="thumbnail-placeholder" class="text-center p-2">
                                            <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                            <p class="small text-muted mb-0 mt-1">Click to upload</p>
                                        </div>
                                        <img id="thumbnail-preview" src="" alt="" style="width: 100%; height: 100%; object-fit: contain; display: none;">
                                    @endif
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" name="thumbnail" id="thumbnail-input" class="d-none" accept="image/jpeg,image/png,image/webp">
                                    <small class="text-muted d-block">Upload a screenshot of this template for faster gallery loading.</small>
                                    <small class="text-muted d-block mt-1">Accepted: JPG, PNG, WebP — Max 2MB</small>
                                    @if($template->thumbnail_path)
                                        <div class="mt-2">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="remove-thumbnail" name="remove_thumbnail" value="1">
                                                <label class="custom-control-label text-danger small" for="remove-thumbnail">
                                                    <i class="fas fa-trash-alt mr-1"></i> Remove current thumbnail
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="summernote">Content <span class="text-danger">*</span></label>
                            <textarea name="content" id="summernote">{{ $template->content }}</textarea>
                        </div>
                        <div class="form-group text-right">
                            <a href="{{ route('superadmin.templates.index') }}" class="btn btn-default mr-2">Cancel</a>
                            <button type="submit" class="btn btn-warning px-4">Update Template</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Sidebar Column for Placeholders --}}
        <div class="col-md-3">
            @include('school.certificates.templates._placeholders', ['isCollapsed' => false])
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
$(document).ready(function() {
        // Thumbnail preview
        $('#thumbnail-input').on('change', function() {
            var file = this.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#thumbnail-preview').attr('src', e.target.result).show();
                    $('#thumbnail-placeholder').hide();
                    $('#thumbnail-upload-box').css('border-color', '#28a745');
                    // Uncheck remove if uploading new
                    $('#remove-thumbnail').prop('checked', false);
                };
                reader.readAsDataURL(file);
            }
        });

        // Remove thumbnail checkbox
        $('#remove-thumbnail').on('change', function() {
            if ($(this).is(':checked')) {
                $('#thumbnail-preview').hide();
                $('#thumbnail-placeholder').show();
                $('#thumbnail-upload-box').css('border-color', '#dc3545');
            } else {
                @if($template->thumbnail_url)
                    $('#thumbnail-preview').attr('src', '{{ $template->thumbnail_url }}').show();
                    $('#thumbnail-placeholder').hide();
                    $('#thumbnail-upload-box').css('border-color', '#28a745');
                @endif
            }
        });

        // Helper to swap tags with local SVG placeholders in an HTML string to prevent ANY initial browser 404 calls
        function tagsToSvg(html) {
            if (!html) return html;
            // Strip out zero-width spaces that might have been copied/pasted
            html = html.replace(/\u200B/g, '');
            return html
                .replace(/src="[^"]*logo[^"]*"/gi, 'src="/local-cdn-cache/images/placeholder-logo.svg"')
                .replace(/src="[^"]*\[school_logo_url\][^"]*"/gi, 'src="/local-cdn-cache/images/placeholder-logo.svg"')
                .replace(/src="[^"]*(staff_photo_url|student_photo_url|father_photo_url|mother_photo_url|photo|avatar|signature)[^"]*"/gi, 'src="/local-cdn-cache/images/placeholder-avatar.svg"')
                .replace(/src="[^"]*(qr_code_url|barcode_url|qr_code|barcode)[^"]*"/gi, 'src="/local-cdn-cache/images/placeholder-qr.svg"');
        }

        // Helper to restore raw tags before saving back to the database
        function svgToTags(html) {
            if (!html) return html;
            return html
                .replace(/src="\/local-cdn-cache\/images\/placeholder-logo\.svg"/gi, 'src="[school_logo_url]"')
                .replace(/src="\/local-cdn-cache\/images\/placeholder-avatar\.svg"/gi, 'src="[student_photo_url]"')
                .replace(/src="\/local-cdn-cache\/images\/placeholder-qr\.svg"/gi, 'src="[qr_code_url]"');
        }

        // Preprocess initial value before Summernote starts
        var initialVal = $('#summernote').val();
        if (initialVal) {
            $('#summernote').val(tagsToSvg(initialVal));
        }

        $('#summernote').summernote({
            height: 400, // Increased height
             toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['fontname', ['fontname']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });

        // ModSecurity Bypass: Base64 encode the HTML content before submission
        $('form').on('submit', function() {
            var code = $('#summernote').summernote('code');
            var rawHtml = svgToTags(code); // Swap SVGs back to dynamic database tags
            var base64Html = btoa(unescape(encodeURIComponent(rawHtml)));
            $('#summernote').val(base64Html);
            
            // Add a flag so the backend knows it's base64 encoded
            $('<input>').attr({
                type: 'hidden',
                name: 'is_base64',
                value: '1'
            }).appendTo(this);
        });
    });
</script>
@endsection

@include('partials._placeholders_scripts', ['editor_selector' => '#summernote'])
