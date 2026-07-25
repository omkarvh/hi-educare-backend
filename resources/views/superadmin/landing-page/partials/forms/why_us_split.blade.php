{{-- Why-us split: image + numbered points + CTA --}}
<div class="form-group">
    <label>Subtitle</label>
    <textarea name="subtitle" class="form-control" rows="2">{{ $section->subtitle }}</textarea>
</div>
<div class="form-group">
    <label>Side Image</label>
    @if(!empty($section->content['image']))
        <div class="mb-2"><img src="{{ \App\Support\Media::url($section->content['image']) }}" class="img-thumbnail" style="max-height: 120px;"></div>
    @endif
    <input type="file" name="content[image]" class="form-control-file">
</div>
<div class="form-group">
    <label>CTA Text</label>
    <input type="text" name="content[cta_text]" class="form-control" value="{{ $section->content['cta_text'] ?? '' }}">
</div>
<div class="form-group">
    <label>CTA Link</label>
    <input type="text" name="content[cta_link]" class="form-control" value="{{ $section->content['cta_link'] ?? '/register' }}">
</div>
<hr>
<h5>Points</h5>
<div id="wu-rows">
    @foreach($section->content['points'] ?? [] as $i => $point)
        <div class="border rounded p-2 mb-2 position-relative wu-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.wu-row').remove()">&times;</button>
            <label class="small mb-0">Title</label>
            <input type="text" name="content[points][{{ $i }}][title]" class="form-control form-control-sm mb-1" value="{{ $point['title'] ?? '' }}">
            <label class="small mb-0">Description</label>
            <input type="text" name="content[points][{{ $i }}][description]" class="form-control form-control-sm" value="{{ $point['description'] ?? '' }}">
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('wu-rows', 'points', ['title', 'description'])"><i class="fas fa-plus"></i> Add Point</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
