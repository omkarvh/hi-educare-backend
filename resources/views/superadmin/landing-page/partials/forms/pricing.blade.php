<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> The plans are fetched dynamically from the <strong>Subscription Plans</strong> database. 
    Here you can customize the section title and display options.
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Display Settings</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label>Section Subtitle / Description</label>
            <textarea name="content[subtitle]" class="form-control" rows="2" placeholder="e.g. Choose the best plan for your school">{{ $section->content['subtitle'] ?? '' }}</textarea>
        </div>

        <div class="form-group">
            <label>Highlight Text (Optional)</label>
            <input type="text" name="content[highlight]" class="form-control" value="{{ $section->content['highlight'] ?? '' }}" placeholder="e.g. Save 20% on Annual Plans">
        </div>

        <div class="form-group mt-4">
            <label>Section Background Image (Optional)</label>
            @if($section->background_image)
                <div class="mb-2">
                    <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail" style="max-height: 150px;">
                </div>
            @endif
            <input type="file" name="background_image" class="form-control-file">
            <small class="text-muted">Recommended size: 1920x1080px.</small>
        </div>
    </div>
</div>
