@php
    $content = is_array($section->content) ? $section->content : [];
    $videos = $content['videos'] ?? [];
@endphp

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Add YouTube, Vimeo, or direct video (MP4) URLs. YouTube thumbnails are auto-detected.
    <br><small class="text-muted"><strong>Tip:</strong> Use <code>{curly braces}</code> around words in the Title to apply a gradient effect. E.g. <code>See It {In Action}</code></small>
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Section Settings</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label>Subtitle / Description</label>
            <textarea name="subtitle" class="form-control" rows="2" placeholder="Watch our platform demo videos...">{{ old('subtitle', $section->subtitle) }}</textarea>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label>Background Style</label>
                    <select name="content[bg_style]" class="form-control">
                        <option value="gradient" {{ ($content['bg_style'] ?? '') === 'gradient' ? 'selected' : '' }}>Gradient (Purple/Indigo)</option>
                        <option value="solid" {{ ($content['bg_style'] ?? '') === 'solid' ? 'selected' : '' }}>Solid Dark</option>
                        <option value="pattern" {{ ($content['bg_style'] ?? '') === 'pattern' ? 'selected' : '' }}>Dark with Patterns</option>
                        <option value="image" {{ ($content['bg_style'] ?? '') === 'image' ? 'selected' : '' }}>Custom Image</option>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Layout</label>
                    <select name="content[layout]" class="form-control">
                        <option value="grid" {{ ($content['layout'] ?? '') === 'grid' ? 'selected' : '' }}>Responsive Grid</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="form-group mt-2">
            <label>Background Image <small class="text-muted">(Optional — used when style is "Custom Image")</small></label>
            <div class="input-group">
                <input type="text" name="content[bg_image]" id="dv_bg_img" class="form-control" placeholder="Upload or paste image URL" value="{{ $content['bg_image'] ?? '' }}">
                <div class="input-group-append">
                    <div class="custom-file" style="max-width:120px;">
                        <input type="file" class="custom-file-input image-uploader-input" id="upload_dv_bg" data-target="#dv_bg_img">
                        <label class="custom-file-label" for="upload_dv_bg"><i class="fas fa-upload"></i> Upload</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-video mr-1"></i> Demo Videos</h3>
    </div>
    <div class="card-body">
        <div id="demo_videos_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-demo-video">
            <i class="fas fa-plus"></i> Add Video
        </button>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    let vIdx = 1000;
    const existingVideos = @json($videos);

    function addVideoItem(data) {
        data = data || {};
        const index = vIdx++;
        const url = (data.url || '').replace(/"/g, '&quot;');
        const thumb = (data.thumbnail || '').replace(/"/g, '&quot;');
        const title = (data.title || '').replace(/"/g, '&quot;');
        const desc = (data.description || '').replace(/"/g, '&quot;');
        const duration = (data.duration || '').replace(/"/g, '&quot;');
        const category = (data.category || '').replace(/"/g, '&quot;');

        const row = `
            <div class="demo-video-item card border mb-3">
                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                    <span class="text-muted small"><i class="fas fa-grip-vertical mr-1"></i> Video #${index - 999}</span>
                    <button type="button" class="btn btn-danger btn-xs remove-demo-video"><i class="fas fa-trash"></i></button>
                </div>
                <div class="card-body p-3">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Video URL <span class="text-danger">*</span></label>
                        <input type="text" name="content[videos][${index}][url]" class="form-control form-control-sm" placeholder="https://www.youtube.com/watch?v=..." value="${url}">
                        <small class="form-text text-muted">YouTube, Vimeo, or direct .mp4 link</small>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Title</label>
                        <input type="text" name="content[videos][${index}][title]" class="form-control form-control-sm" placeholder="e.g. Student Dashboard Walkthrough" value="${title}">
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Short Description</label>
                        <textarea name="content[videos][${index}][description]" class="form-control form-control-sm" rows="2" placeholder="Brief overview of what this video shows...">${desc}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Duration</label>
                                <input type="text" name="content[videos][${index}][duration]" class="form-control form-control-sm" placeholder="e.g. 3:25" value="${duration}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Category</label>
                                <input type="text" name="content[videos][${index}][category]" class="form-control form-control-sm" placeholder="e.g. Fees, Attendance" value="${category}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Custom Thumbnail</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="content[videos][${index}][thumbnail]" id="dv_thumb_${index}" class="form-control" placeholder="Auto-detected for YouTube" value="${thumb}">
                                    <div class="input-group-append">
                                        <div class="custom-file" style="max-width:80px;">
                                            <input type="file" class="custom-file-input image-uploader-input" id="upload_dv_${index}" data-target="#dv_thumb_${index}">
                                            <label class="custom-file-label" for="upload_dv_${index}"><i class="fas fa-upload"></i></label>
                                        </div>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Leave empty for YouTube auto-thumbnail</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('#demo_videos_container').append(row);
    }

    // Load existing
    if (Array.isArray(existingVideos) && existingVideos.length > 0) {
        existingVideos.forEach(function(item) { addVideoItem(item); });
    } else if (typeof existingVideos === 'object' && existingVideos !== null && Object.keys(existingVideos).length > 0) {
        Object.values(existingVideos).forEach(function(item) { addVideoItem(item); });
    } else {
        addVideoItem(); // One empty row by default
    }

    $('#add-demo-video').click(function() { addVideoItem(); });

    $(document).on('click', '.remove-demo-video', function() {
        $(this).closest('.demo-video-item').remove();
    });
});
</script>
@endpush
