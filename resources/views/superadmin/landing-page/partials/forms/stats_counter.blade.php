{{-- STATS COUNTER FORM --}}
<div class="alert alert-info">
    <i class="fas fa-chart-bar"></i> <strong>Stats Counter:</strong> Numbers will animate/count up when the user scrolls to this section.
</div>

<div class="form-group"><label>Background Color (Optional)</label><input type="color" name="background_color" class="form-control" value="{{ $section->background_color ?? '#0d6efd' }}"></div>

<div class="form-group">
    <label>Section Background Image</label>
    @if($section->background_image)
        <div class="mb-2">
            <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail" style="max-height: 150px;">
        </div>
    @endif
    <input type="file" name="background_image" class="form-control-file">
    <small class="text-muted">Recommended size: 1920x1080px. High-quality gradients work best.</small>
</div>

<h4>Statistics Items</h4>
<div id="stats-container">
    @foreach(old('content.stats', $section->content['stats'] ?? []) as $index => $stat)
        <div class="stat-item row mb-3 p-3 border rounded bg-white shadow-sm">
            <div class="col-md-3"><label>Icon (FA Class)</label><input type="text" name="content[stats][{{$index}}][icon]" class="form-control" value="{{ $stat['icon'] ?? 'fas fa-star' }}" placeholder="fas fa-users"></div>
            <div class="col-md-3"><label>Number (Target)</label><input type="number" name="content[stats][{{$index}}][number]" class="form-control" value="{{ $stat['number'] ?? '' }}" placeholder="5000"></div>
            <div class="col-md-4"><label>Label</label><input type="text" name="content[stats][{{$index}}][label]" class="form-control" value="{{ $stat['label'] ?? '' }}" placeholder="Happy Students"></div>
            <div class="col-md-2 d-flex align-items-end"><button type="button" class="btn btn-danger btn-sm remove-stat">X</button></div>
        </div>
    @endforeach
</div>
<button type="button" id="add-stat" class="btn btn-success"><i class="fas fa-plus"></i> Add Stat</button>

@push('js')
<script>
$(document).ready(function() {
    $("#add-stat").click(function() {
        var index = Date.now();
        var statHtml = `
            <div class="stat-item row mb-3 p-3 border rounded bg-white shadow-sm">
                <div class="col-md-3"><label>Icon (FA Class)</label><input type="text" name="content[stats][${index}][icon]" class="form-control" placeholder="fas fa-star"></div>
                <div class="col-md-3"><label>Number</label><input type="number" name="content[stats][${index}][number]" class="form-control"></div>
                <div class="col-md-4"><label>Label</label><input type="text" name="content[stats][${index}][label]" class="form-control"></div>
                <div class="col-md-2 d-flex align-items-end"><button type="button" class="btn btn-danger btn-sm remove-stat">X</button></div>
            </div>`;
        $("#stats-container").append(statHtml);
    });
    $(document).on('click', '.remove-stat', function() {
        $(this).closest('.stat-item').remove();
    });
});
</script>
@endpush
