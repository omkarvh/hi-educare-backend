@extends('adminlte::page')
@section('title', 'Edit Section')
@section('plugins.Summernote', true)
@section('content_header')
    <h1>
        Edit Section: <span class="text-primary">{{ ucfirst(str_replace('_', ' ', $section->section_type)) }}</span>
        <a href="{{ route('superadmin.landingpage.index') }}" class="btn btn-secondary btn-sm float-right">Back to List</a>
    </h1>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<form id="edit-section-form" action="{{ route('superadmin.landingpage.update', $section->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    
    {{-- Hidden field for section type to ensure preview knows what to render --}}
    <input type="hidden" name="section_type" value="{{ $section->section_type }}">

    <div class="row">
        {{-- LEFT COLUMN: EDIT FORM (Narrower) --}}
        <div class="col-lg-4">
            
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title">Content Editor</h3></div>
                <div class="card-body">
                    {{-- Common Fields --}}
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $section->title) }}">
                    </div>
                    <div class="form-group">
                        <label>Visibility</label>
                        <select name="is_visible" class="form-control">
                            <option value="1" {{ $section->is_visible ? 'selected' : '' }}>Visible</option>
                            <option value="0" {{ !$section->is_visible ? 'selected' : '' }}>Hidden</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Background Override</label>
                        @php $bgChoice = $section->content['bg'] ?? ''; @endphp
                        <select name="content[bg]" class="form-control">
                            <option value="">Layout default</option>
                            <option value="white" {{ $bgChoice === 'white' ? 'selected' : '' }}>White</option>
                            <option value="soft" {{ $bgChoice === 'soft' ? 'selected' : '' }}>Soft (warm off-white)</option>
                            <option value="dark" {{ $bgChoice === 'dark' ? 'selected' : '' }}>Dark</option>
                            <option value="brand" {{ $bgChoice === 'brand' ? 'selected' : '' }}>Brand gradient</option>
                        </select>
                        <small class="text-muted">Overrides this section's background on the live page. Dark/brand suit light-text sections.</small>
                    </div>
                    <div class="form-group">
                        <label>Anchor (for menu links)</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">/#</span></div>
                            <input type="text" name="anchor" class="form-control" value="{{ old('anchor', $section->anchor) }}" placeholder="features">
                        </div>
                        <small class="text-muted">Use this in the Navigation menu, e.g. <code>/#{{ $section->anchor ?: 'features' }}</code></small>
                    </div>
                    
                    {{-- Dynamic Section Loading --}}
                    <div class="mt-4">
                        @if(View::exists('superadmin.landing-page.partials.forms.' . $section->section_type))
                            @include('superadmin.landing-page.partials.forms.' . $section->section_type)
                        @else
                            <div class="alert alert-warning">
                                No edit form found for: <strong>{{ $section->section_type }}</strong>. 
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-lg btn-block"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN: LIVE PREVIEW (Wider) --}}
        <div class="col-lg-8">
            <div class="card card-info card-outline sticky-top" style="top: 20px;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-eye"></i> Live Preview</h3>
                    <div class="card-tools">
                        <div class="btn-group mr-2">
                            <button type="button" class="btn btn-tool" id="preview-desktop" title="Desktop View"><i class="fas fa-desktop"></i></button>
                            <button type="button" class="btn btn-tool" id="preview-mobile" title="Mobile View"><i class="fas fa-mobile-alt"></i></button>
                            <button type="button" class="btn btn-tool" id="preview-fullscreen" title="Fullscreen"><i class="fas fa-expand"></i></button>
                        </div>
                        <button type="button" class="btn btn-tool" id="refresh-preview"><i class="fas fa-sync-alt"></i></button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="embed-responsive embed-responsive-16by9" style="height: 600px;">
                        <iframe id="preview-iframe" class="embed-responsive-item w-100 h-100 border-0" src="about:blank"></iframe>
                    </div>
                </div>
                <div class="card-footer text-muted text-sm">
                    Preview updates automatically as you type. Images may not preview until saved.
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
$(document).ready(function() {
    const form = $('#edit-section-form');
    const iframe = $('#preview-iframe');
    const iframeDoc = iframe[0].contentDocument || iframe[0].contentWindow.document;

    // Debounce function
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    }

    // Function to fetch preview
    function updatePreview() {
        // Collect form data (excluding files for now, as they are hard to send via AJAX simply)
        // To handle files, we would need FormData() and process it differently, 
        // but simple serialization works for text fields.
        // Collect form data but EXCLUDE the _method="PUT" field
        // Otherwise Laravel treats this AJAX POST as a PUT request, 
        // causing it to skip the Route::post('/preview') and hit Route::put('/{section}') instead!
        let formDataArray = form.serializeArray();
        formDataArray = formDataArray.filter(function(item) {
            return item.name !== '_method';
        });
        const formData = $.param(formDataArray);

        $.ajax({
            url: "{{ route('superadmin.landingpage.preview') }}",
            method: "POST",
            data: formData,
            success: function(response) {
                // Write the response HTML into the iframe
                const doc = iframe[0].contentDocument || iframe[0].contentWindow.document;
                doc.open();
                doc.write(response);
                doc.close();
            },
            error: function(xhr) {
                console.error("Preview error:", xhr.responseText);
            }
        });
    }

    // Trigger update on load
    updatePreview();

    // Trigger on input change (debounced)
    form.on('keyup change', 'input, textarea, select', debounce(function() {
        updatePreview();
    }, 800)); // 800ms delay to avoid aggressive requests

    // Manual refresh
    $('#refresh-preview').click(function() {
        updatePreview();
    });

    // Device Toggles
    $('#preview-desktop').click(function() {
        $('.embed-responsive').css({ 'width': '100%', 'margin': '0 auto', 'border': 'none', 'border-radius': '0' });
        $(this).addClass('text-primary');
        $('#preview-mobile').removeClass('text-primary');
    });

    $('#preview-mobile').click(function() {
        $('.embed-responsive').css({ 
            'width': '375px', 
            'margin': '0 auto', 
            'border': '10px solid #333', 
            'border-radius': '20px',
            'border-top-width': '40px',
            'border-bottom-width': '40px',
            'height': '650px',
            'transition': 'all 0.3s ease'
        });
        $(this).addClass('text-primary');
        $('#preview-desktop').removeClass('text-primary');
        $('#preview-fullscreen').removeClass('text-primary');
        
        // Remove fullscreen if active
        $('.card-info').removeClass('fullscreen-preview');
        $('body').removeClass('overflow-hidden');
    });

    $('#preview-fullscreen').click(function() {
        const card = $(this).closest('.card');
        card.toggleClass('fullscreen-preview');
        $('body').toggleClass('overflow-hidden');
        
        $(this).toggleClass('text-primary');
        
        // Reset iframe styles to full width
        $('.embed-responsive').css({ 'width': '100%', 'height': '100%', 'border': 'none', 'border-radius': '0' });
    });
    // Generic Image Uploader Logic
    $(document).on('change', '.image-uploader-input', function() {
        const input = $(this);
        const file = input[0].files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('image', file);
        formData.append('_token', "{{ csrf_token() }}");

        // Show loading state if using custom file input
        const label = input.next('.custom-file-label');
        const originalText = label.length ? label.html() : 'Choose file';
        if(label.length) label.html('<i class="fas fa-spinner fa-spin"></i> Uploading...');

        $.ajax({
            url: "{{ route('superadmin.landingpage.upload_image') }}",
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                if(response.status === 'success') {
                    // Find the target text input by data-target
                    const targetSelector = input.data('target');
                    const targetInput = $(targetSelector);
                    
                    if(targetInput.length) {
                        targetInput.val(response.url).trigger('change'); // Trigger change to update preview
                        toastr.success('Image uploaded successfully!');
                    }
                    
                    if(label.length) label.html(file.name);
                } else {
                    toastr.error('Upload failed: ' + response.message);
                    if(label.length) label.html(originalText);
                }
            },
            error: function() {
                toastr.error('Upload server error');
                if(label.length) label.html(originalText);
            }
        });
    });
});
</script>

<style>
    .fullscreen-preview {
        position: fixed !important;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        z-index: 9999;
        margin: 0 !important;
        border-radius: 0 !important;
    }
    .fullscreen-preview .card-body {
        height: calc(100vh - 60px) !important;
    }
    .fullscreen-preview .embed-responsive {
        height: 100% !important;
    }
</style>

{{-- Push scripts from partials --}}
@stack('js')

@stop
