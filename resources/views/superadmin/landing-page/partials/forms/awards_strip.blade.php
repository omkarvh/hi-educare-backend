{{-- Awards strip rows --}}
<div class="form-group">
    <label>Subtitle</label>
    <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
</div>
<hr>
<h5>Awards</h5>
<div id="aw-rows">
    @foreach($section->content['awards'] ?? [] as $i => $award)
        <div class="border rounded p-2 mb-2 position-relative aw-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.aw-row').remove()">&times;</button>
            <label class="small mb-0">Title</label>
            <input type="text" name="content[awards][{{ $i }}][title]" class="form-control form-control-sm mb-1" value="{{ $award['title'] ?? '' }}">
            <label class="small mb-0">Organisation</label>
            <input type="text" name="content[awards][{{ $i }}][org]" class="form-control form-control-sm mb-1" value="{{ $award['org'] ?? '' }}">
            <label class="small mb-0">Year</label>
            <input type="text" name="content[awards][{{ $i }}][year]" class="form-control form-control-sm mb-1" value="{{ $award['year'] ?? '' }}">
            <label class="small mb-0">Icon</label>
            <input type="text" name="content[awards][{{ $i }}][icon]" class="form-control form-control-sm" value="{{ $award['icon'] ?? 'fas fa-trophy' }}">
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('aw-rows', 'awards', ['title', 'org', 'year', 'icon'])"><i class="fas fa-plus"></i> Add Award</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
