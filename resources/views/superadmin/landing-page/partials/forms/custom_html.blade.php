<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Design your custom HTML block below. You can write custom markup, embed widgets, or style custom text layouts with the visual editor.
</div>

<div class="card card-secondary shadow-sm">
    <div class="card-header bg-secondary text-white">
        <h3 class="card-title font-weight-bold mb-0">
            <i class="fas fa-code mr-2"></i> Custom HTML Content
        </h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label for="summernote" class="font-weight-bold">Visual Rich Text Editor <span class="text-danger">*</span></label>
            <textarea name="content[custom_html]" id="summernote" class="form-control" rows="12">{{ $section->content['custom_html'] ?? '' }}</textarea>
            <small class="text-muted">Use the toolbar to style text, embed links, insert images/tables, or switch to raw HTML code view.</small>
        </div>
    </div>
</div>

<div class="card card-secondary shadow-sm mt-4">
    <div class="card-header bg-dark text-white">
        <h3 class="card-title font-weight-bold mb-0">
            <i class="fas fa-sliders-h mr-2"></i> Layout & Styling Options
        </h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Container Layout</label>
                <select name="content[container_type]" class="form-control">
                    <option value="container" {{ ($section->content['container_type'] ?? '') === 'container' ? 'selected' : '' }}>Standard Container (Max-Width)</option>
                    <option value="container-fluid" {{ ($section->content['container_type'] ?? '') === 'container-fluid' ? 'selected' : '' }}>Wide Container (Fluid)</option>
                    <option value="full_width" {{ ($section->content['container_type'] ?? '') === 'full_width' ? 'selected' : '' }}>Full Width (No Margins)</option>
                </select>
                <small class="text-muted">Controls the maximum width boundary of your content block.</small>
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Vertical Padding</label>
                <select name="content[padding_y]" class="form-control">
                    <option value="py-0" {{ ($section->content['padding_y'] ?? '') === 'py-0' ? 'selected' : '' }}>None (py-0)</option>
                    <option value="py-3" {{ ($section->content['padding_y'] ?? '') === 'py-3' ? 'selected' : '' }}>Compact (py-3)</option>
                    <option value="py-4" {{ ($section->content['padding_y'] ?? '') === 'py-4' ? 'selected' : '' }}>Medium (py-4)</option>
                    <option value="py-5" {{ ($section->content['padding_y'] ?? 'py-5') === 'py-5' ? 'selected' : '' }}>Large (py-5)</option>
                </select>
                <small class="text-muted">Adjusts the top and bottom padding space for the section.</small>
            </div>
        </div>

        <div class="row mt-2">
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Custom Background Color</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-palette"></i></span>
                    </div>
                    <input type="color" name="background_color" class="form-control" value="{{ $section->background_color ?? '#ffffff' }}">
                </div>
                <small class="text-muted">Select a background color for the custom block.</small>
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Background Image (Optional)</label>
                @if($section->background_image)
                    <div class="mb-2">
                        <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail d-block" style="max-height: 100px;">
                    </div>
                @endif
                <div class="custom-file">
                    <input type="file" name="background_image" class="custom-file-input" id="backgroundImageFile">
                    <label class="custom-file-label" for="backgroundImageFile">Choose image file...</label>
                </div>
                <small class="text-muted">Recommended: 1920x1080px with a transparent or simple overlay.</small>
            </div>
        </div>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    // Custom label for file uploader
    $('#backgroundImageFile').on('change', function() {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName || 'Choose image file...');
    });

    // Initialize Summernote visual editor
    $('#summernote').summernote({
        height: 380,
        placeholder: 'Write your custom HTML here or toggle to Code View (</>) to paste raw HTML/CSS/JS code...',
        dialogsFade: true,
        dialogsInBody: true,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['fontname', ['fontname']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ],
        callbacks: {
            onChange: function(contents) {
                // Instantly sync Summernote visual content to the native textarea 
                // and trigger a debounced change event to update the Live Preview panel!
                $('#summernote').val(contents).trigger('change');
            }
        }
    });
});
</script>
@endpush
