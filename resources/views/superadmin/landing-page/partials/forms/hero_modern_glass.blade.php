{{-- HERO MODERN GLASS FORM --}}
<div class="row">
    <div class="col-md-12 mb-3">
        <div class="alert alert-info">
            <i class="fas fa-magic"></i> <strong>Glassmorphism Mode:</strong> This section renders with a blurred glass effect over the background image. High-resolution images recommended.
        </div>
    </div>

    <div class="col-md-12 form-group">
        <label>Main Heading</label>
        <input type="text" name="title" class="form-control form-control-lg" value="{{ old('title', $section->title) }}" placeholder="e.g. The Future of School Management">
    </div>

    <div class="col-md-12 form-group">
        <label>Badge / Tagline (appears above title)</label>
        <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}" placeholder="e.g. TRUSTED BY 500+ SCHOOLS">
    </div>

    <div class="col-md-12 form-group">
        <label>Description (Main Text)</label>
        <textarea name="content[description]" class="form-control" rows="3">{{ old('content.description', $section->content['description'] ?? '') }}</textarea>
    </div>

    <div class="col-md-6 form-group">
        <label>Primary Button Text</label>
        <input type="text" name="content[cta_text_primary]" class="form-control" value="{{ old('content.cta_text_primary', $section->content['cta_text_primary'] ?? '') }}">
    </div>
    <div class="col-md-6 form-group">
        <label>Primary Button Link</label>
        <input type="text" name="content[cta_link_primary]" class="form-control" value="{{ old('content.cta_link_primary', $section->content['cta_link_primary'] ?? '') }}">
    </div>

    <div class="col-md-6 form-group">
        <label>Secondary Button Text</label>
        <input type="text" name="content[cta_text_secondary]" class="form-control" value="{{ old('content.cta_text_secondary', $section->content['cta_text_secondary'] ?? '') }}">
    </div>
    <div class="col-md-6 form-group">
        <label>Secondary Button Link</label>
        <input type="text" name="content[cta_link_secondary]" class="form-control" value="{{ old('content.cta_link_secondary', $section->content['cta_link_secondary'] ?? '') }}">
    </div>

    <div class="col-md-12 form-group">
        <label>Background Image</label>
        <input type="file" name="background_image" class="form-control">
        @if($section->background_image)
            <div class="mt-2 p-2 border rounded bg-light">
                <p class="text-muted mb-1">Current Background:</p>
                <img src="{{ \App\Support\Media::url($section->background_image) }}" style="max-height: 150px; width: auto;" class="rounded">
            </div>
        @endif
    </div>
</div>
