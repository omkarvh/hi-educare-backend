{{-- Polished slider: autoplay + slide rows --}}
<div class="form-group">
    <label>Autoplay Speed (ms)</label>
    <select name="content[autoplay]" class="form-control">
        @foreach([4000 => '4 seconds', 6000 => '6 seconds', 8000 => '8 seconds', 12000 => '12 seconds'] as $ms => $label)
            <option value="{{ $ms }}" {{ (int) ($section->content['autoplay'] ?? 6000) === $ms ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>
<hr>
<h5>Slides</h5>
<p class="text-muted small">Title supports one highlighted word: wrap it in braces, e.g. <code>Run Your {Entire School}</code>. Image can be a full URL or an uploaded media path.</p>
<div id="hs-rows">
    @foreach($section->content['slides'] ?? [] as $i => $slide)
        <div class="border rounded p-2 mb-2 position-relative hs-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.hs-row').remove()">&times;</button>
            <label class="small mb-0">Eyebrow (small badge)</label>
            <input type="text" name="content[slides][{{ $i }}][eyebrow]" class="form-control form-control-sm mb-1" value="{{ $slide['eyebrow'] ?? '' }}">
            <label class="small mb-0">Title</label>
            <input type="text" name="content[slides][{{ $i }}][title]" class="form-control form-control-sm mb-1" value="{{ $slide['title'] ?? '' }}">
            <label class="small mb-0">Description</label>
            <textarea name="content[slides][{{ $i }}][description]" class="form-control form-control-sm mb-1" rows="2">{{ $slide['description'] ?? '' }}</textarea>
            <label class="small mb-0">Image URL</label>
            <input type="text" name="content[slides][{{ $i }}][image]" class="form-control form-control-sm mb-1" value="{{ $slide['image'] ?? '' }}" placeholder="https://... or landing-page/uploads/...">
            <div class="row no-gutters">
                <div class="col-6 pr-1">
                    <label class="small mb-0">Primary CTA Text</label>
                    <input type="text" name="content[slides][{{ $i }}][cta_text]" class="form-control form-control-sm mb-1" value="{{ $slide['cta_text'] ?? '' }}">
                </div>
                <div class="col-6">
                    <label class="small mb-0">Primary CTA Link</label>
                    <input type="text" name="content[slides][{{ $i }}][cta_link]" class="form-control form-control-sm mb-1" value="{{ $slide['cta_link'] ?? '' }}">
                </div>
                <div class="col-6 pr-1">
                    <label class="small mb-0">Ghost CTA Text</label>
                    <input type="text" name="content[slides][{{ $i }}][cta2_text]" class="form-control form-control-sm mb-1" value="{{ $slide['cta2_text'] ?? '' }}">
                </div>
                <div class="col-6">
                    <label class="small mb-0">Ghost CTA Link</label>
                    <input type="text" name="content[slides][{{ $i }}][cta2_link]" class="form-control form-control-sm" value="{{ $slide['cta2_link'] ?? '' }}">
                </div>
            </div>
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('hs-rows', 'slides', ['eyebrow', 'title', 'description', 'image', 'cta_text', 'cta_link', 'cta2_text', 'cta2_link'])"><i class="fas fa-plus"></i> Add Slide</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
