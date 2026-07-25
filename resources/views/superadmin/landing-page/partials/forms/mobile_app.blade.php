<div class="alert alert-info">
    <i class="fas fa-mobile-alt"></i> Configure the Mobile App download section.
</div>

<div class="form-group">
    <label>Subtitle</label>
    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}" placeholder="e.g. Mobile Friendly">
</div>

<div class="form-group">
    <label>Description</label>
    <textarea name="content[description]" class="form-control" rows="3">{{ $section->content['description'] ?? '' }}</textarea>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>iOS App Link</label>
            <input type="text" name="content[ios_link]" class="form-control" value="{{ $section->content['ios_link'] ?? '#' }}" placeholder="https://apps.apple.com/...">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Android App Link</label>
            <input type="text" name="content[android_link]" class="form-control" value="{{ $section->content['android_link'] ?? '#' }}" placeholder="https://play.google.com/...">
        </div>
    </div>
</div>

<div class="form-group">
    <label>App Screenshot URL</label>
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-image"></i></span>
        </div>
        <input type="text" name="content[image_url]" class="form-control" value="{{ $section->content['image_url'] ?? '' }}" placeholder="URL to phone mockup image">
    </div>
    <div class="custom-file mt-2">
        <input type="file" class="custom-file-input image-uploader-input" id="upload_app_image" data-target="input[name='content[image_url]']">
        <label class="custom-file-label" for="upload_app_image">Choose screenshot...</label>
    </div>
    <small class="text-muted">Recommended size: 400x800px (Transparent PNG)</small>
</div>

<div class="form-group">
    <label>Section Background Image</label>
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-fill-drip"></i></span>
        </div>
        <input type="text" name="content[background_image]" class="form-control" value="{{ $section->content['background_image'] ?? '' }}" placeholder="URL to background pattern/image">
    </div>
    <div class="custom-file mt-2">
        <input type="file" class="custom-file-input image-uploader-input" id="upload_bg_image" data-target="input[name='content[background_image]']">
        <label class="custom-file-label" for="upload_bg_image">Choose background...</label>
    </div>
    <small class="text-muted">Will be displayed behind the content with overlay.</small>
</div>
