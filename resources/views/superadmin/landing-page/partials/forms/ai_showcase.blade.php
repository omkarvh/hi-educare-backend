{{-- AI showcase: bullets + sample chat --}}
<div class="form-group">
    <label>Eyebrow Badge (Subtitle)</label>
    <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
</div>
<div class="form-group">
    <label>Sample Question (chat preview)</label>
    <input type="text" name="content[sample_question]" class="form-control" value="{{ $section->content['sample_question'] ?? '' }}">
</div>
<div class="form-group">
    <label>Sample Answer</label>
    <textarea name="content[sample_answer]" class="form-control" rows="2">{{ $section->content['sample_answer'] ?? '' }}</textarea>
</div>
<hr>
<h5>Capability Bullets</h5>
<div id="ai-rows">
    @foreach($section->content['bullets'] ?? [] as $i => $bullet)
        <div class="border rounded p-2 mb-2 position-relative ai-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.ai-row').remove()">&times;</button>
            <label class="small mb-0">Icon</label>
            <input type="text" name="content[bullets][{{ $i }}][icon]" class="form-control form-control-sm mb-1" value="{{ $bullet['icon'] ?? 'fas fa-check' }}">
            <label class="small mb-0">Title</label>
            <input type="text" name="content[bullets][{{ $i }}][title]" class="form-control form-control-sm mb-1" value="{{ $bullet['title'] ?? '' }}">
            <label class="small mb-0">Description</label>
            <input type="text" name="content[bullets][{{ $i }}][desc]" class="form-control form-control-sm" value="{{ $bullet['desc'] ?? '' }}">
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('ai-rows', 'bullets', ['icon', 'title', 'desc'])"><i class="fas fa-plus"></i> Add Bullet</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
