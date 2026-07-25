
{{-- Fields for FEATURES section (Repeater) --}}
<h4>Features</h4>
<div id="features-container">
    @foreach(old('content.features', $section->content['features'] ?? []) as $index => $feature)
        <div class="feature-item row mb-3 p-3 border rounded">
            <div class="col-md-3"><label>Font Awesome Icon</label><input type="text" name="content[features][{{$index}}][icon]" class="form-control" value="{{ $feature['icon'] ?? '' }}" placeholder="e.g., fa-user-graduate"></div>
            <div class="col-md-3"><label>Title</label><input type="text" name="content[features][{{$index}}][title]" class="form-control" value="{{ $feature['title'] ?? '' }}"></div>
            <div class="col-md-5"><label>Description</label><input type="text" name="content[features][{{$index}}][description]" class="form-control" value="{{ $feature['description'] ?? '' }}"></div>
            <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-feature">Remove</button></div>
        </div>
    @endforeach
</div>
<button type="button" id="add-feature" class="btn btn-success mt-2">Add Feature</button>

@push('js')
<script>
$(document).ready(function() {
    $("#add-feature").click(function() {
        var index = Date.now();
        var featureHtml = `
            <div class="feature-item row mb-3 p-3 border rounded">
                <div class="col-md-3"><label>Icon</label><input type="text" name="content[features][${index}][icon]" class="form-control" placeholder="e.g., fa-user-graduate"></div>
                <div class="col-md-3"><label>Title</label><input type="text" name="content[features][${index}][title]" class="form-control"></div>
                <div class="col-md-5"><label>Description</label><input type="text" name="content[features][${index}][description]" class="form-control"></div>
                <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-feature">Remove</button></div>
            </div>`;
        $("#features-container").append(featureHtml);
    });
    $(document).on('click', '.remove-feature', function() {
        $(this).closest('.feature-item').remove();
    });
});
</script>
@endpush
