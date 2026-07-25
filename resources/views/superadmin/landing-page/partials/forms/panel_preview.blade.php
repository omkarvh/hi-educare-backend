
{{-- Fields for PANEL PREVIEW section --}}
<div class="form-group"><label>Image Position</label><select name="content[image_position]" class="form-control"><option value="right" {{ ($section->content['image_position'] ?? 'right') == 'right' ? 'selected' : '' }}>Right</option><option value="left" {{ ($section->content['image_position'] ?? '') == 'left' ? 'selected' : '' }}>Left</option></select></div>
<div class="form-group"><label>Image</label><input type="file" name="content[image]" class="form-control">@if(isset($section->content['image']))<p class="text-muted mt-2">Current: {{ $section->content['image'] }}</p>@endif</div>

<h4>Points (Repeater)</h4>
<div id="points-container">
    @foreach(old('content.points', $section->content['points'] ?? []) as $index => $point)
    <div class="point-item row mb-3 p-3 border rounded">
        <div class="col-md-5"><label>Title</label><input type="text" name="content[points][{{$index}}][title]" class="form-control" value="{{ $point['title'] ?? '' }}"></div>
        <div class="col-md-6"><label>Description</label><input type="text" name="content[points][{{$index}}][description]" class="form-control" value="{{ $point['description'] ?? '' }}"></div>
        <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-point">Remove</button></div>
    </div>
    @endforeach
</div>
<button type="button" id="add-point" class="btn btn-success mt-2">Add Point</button>

@push('js')
<script>
$(document).ready(function() {
    $("#add-point").click(function() {
        var index = Date.now();
        var pointHtml = `
            <div class="point-item row mb-3 p-3 border rounded">
                <div class="col-md-5"><label>Title</label><input type="text" name="content[points][${index}][title]" class="form-control"></div>
                <div class="col-md-6"><label>Description</label><input type="text" name="content[points][${index}][description]" class="form-control"></div>
                <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-point">Remove</button></div>
            </div>`;
        $("#points-container").append(pointHtml);
    });
    $(document).on('click', '.remove-point', function() {
        $(this).closest('.point-item').remove();
    });
});
</script>
@endpush
