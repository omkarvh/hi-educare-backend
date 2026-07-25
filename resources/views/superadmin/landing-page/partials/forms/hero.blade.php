
{{-- Fields for HERO section --}}
<div class="form-group"><label>Eyebrow Badge <small class="text-muted">(small pill above the title, empty = hidden)</small></label><input type="text" name="content[eyebrow]" class="form-control" value="{{ old('content.eyebrow', $section->content['eyebrow'] ?? '') }}" placeholder="e.g. #1 School Management Platform"></div>
<div class="form-group"><label>Primary Button Text</label><input type="text" name="content[cta_text_primary]" class="form-control" value="{{ old('content.cta_text_primary', $section->content['cta_text_primary'] ?? '') }}"></div>
<div class="form-group"><label>Primary Button Link</label><input type="text" name="content[cta_link_primary]" class="form-control" value="{{ old('content.cta_link_primary', $section->content['cta_link_primary'] ?? '') }}"></div>
<div class="form-group"><label>Secondary Button Text</label><input type="text" name="content[cta_text_secondary]" class="form-control" value="{{ old('content.cta_text_secondary', $section->content['cta_text_secondary'] ?? '') }}"></div>
<div class="form-group"><label>Secondary Button Link</label><input type="text" name="content[cta_link_secondary]" class="form-control" value="{{ old('content.cta_link_secondary', $section->content['cta_link_secondary'] ?? '') }}"></div>
<div class="form-group"><label>Background Image</label><input type="file" name="background_image" class="form-control">@if($section->background_image)<p class="text-muted mt-2">Current: {{ $section->background_image }}</p>@endif</div>
