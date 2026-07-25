{{-- Ratings bar: overall + per-platform rows --}}
<div class="form-group">
    <label>Subtitle</label>
    <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
</div>
<div class="form-group">
    <label>Overall Rating</label>
    <input type="text" name="content[overall]" class="form-control" value="{{ $section->content['overall'] ?? '4.8' }}" placeholder="4.8">
</div>
<hr>
<h5>Platforms</h5>
<div id="rb-rows">
    @foreach($section->content['items'] ?? [] as $i => $item)
        <div class="border rounded p-2 mb-2 position-relative rb-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.rb-row').remove()">&times;</button>
            <label class="small mb-0">Platform</label>
            <input type="text" name="content[items][{{ $i }}][platform]" class="form-control form-control-sm mb-1" value="{{ $item['platform'] ?? '' }}">
            <label class="small mb-0">Icon</label>
            <input type="text" name="content[items][{{ $i }}][icon]" class="form-control form-control-sm mb-1" value="{{ $item['icon'] ?? 'fas fa-star' }}">
            <label class="small mb-0">Rating</label>
            <input type="text" name="content[items][{{ $i }}][rating]" class="form-control form-control-sm" value="{{ $item['rating'] ?? '' }}">
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('rb-rows', 'items', ['platform', 'icon', 'rating'])"><i class="fas fa-plus"></i> Add Platform</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
