{{-- FEATURES GRID ANIMATED FORM --}}
<div class="alert alert-info">
    <i class="fas fa-layer-group"></i> <strong>Animated Grid:</strong> Features will be displayed in a modern grid with hover-lift effects.
</div>

<div class="form-group"><label>Section Title</label><input type="text" name="title" class="form-control" value="{{ old('title', $section->title) }}"></div>
<div class="form-group"><label>Subtitle (Badge)</label><input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}"></div>
<div class="form-group"><label>Description</label><textarea name="content[description]" class="form-control" rows="2">{{ old('content.description', $section->content['description'] ?? '') }}</textarea></div>

<div class="form-group">
    <label>Background Image</label>
    @if($section->background_image)
        <div class="mb-2">
            <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail" style="max-height: 150px;">
        </div>
    @endif
    <input type="file" name="background_image" class="form-control-file">
    <small class="text-muted">Recommended size: 1920x1080px. High-quality gradients work best.</small>
</div>

<hr>
<h4>Features List</h4>
<div id="features-animated-container">
    @foreach(old('content.features', $section->content['features'] ?? []) as $index => $feature)
        <div class="feature-item row mb-3 p-3 border rounded bg-white shadow-sm">
            <div class="col-md-2">
                <label>Icon (FontAwesome)</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="{{ $feature['icon'] ?? 'fas fa-star' }}"></i></span></div>
                    <input type="text" name="content[features][{{$index}}][icon]" class="form-control" value="{{ $feature['icon'] ?? '' }}" placeholder="fa-solid fa-rocket">
                </div>
            </div>
            <div class="col-md-3"><label>Title</label><input type="text" name="content[features][{{$index}}][title]" class="form-control" value="{{ $feature['title'] ?? '' }}"></div>
            <div class="col-md-6"><label>Description</label><input type="text" name="content[features][{{$index}}][description]" class="form-control" value="{{ $feature['description'] ?? '' }}"></div>
            <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger btn-sm remove-feature">X</button></div>
        </div>
    @endforeach
</div>
<button type="button" id="add-feature-animated" class="btn btn-success"><i class="fas fa-plus"></i> Add Feature</button>

@push('js')
<script>
$(document).ready(function() {
    $("#add-feature-animated").click(function() {
        var index = Date.now();
        var featureHtml = `
            <div class="feature-item row mb-3 p-3 border rounded bg-white shadow-sm">
                <div class="col-md-2"><label>Icon</label><input type="text" name="content[features][${index}][icon]" class="form-control" placeholder="fa-solid fa-rocket"></div>
                <div class="col-md-3"><label>Title</label><input type="text" name="content[features][${index}][title]" class="form-control"></div>
                <div class="col-md-6"><label>Description</label><input type="text" name="content[features][${index}][description]" class="form-control"></div>
                <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger btn-sm remove-feature">X</button></div>
            </div>`;
        $("#features-animated-container").append(featureHtml);
    });
    $(document).on('click', '.remove-feature', function() {
        $(this).closest('.feature-item').remove();
    });
});
</script>
@endpush
