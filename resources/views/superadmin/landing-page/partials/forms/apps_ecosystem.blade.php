{{-- Apps ecosystem grid --}}
<div class="form-group">
    <label>Eyebrow Badge (Subtitle)</label>
    <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
</div>
<div class="form-group">
    <label>Description</label>
    <textarea name="content[description]" class="form-control" rows="2">{{ $section->content['description'] ?? '' }}</textarea>
</div>
<hr>
<h5>Apps</h5>
<div id="eco-rows">
    @foreach($section->content['apps'] ?? [] as $i => $app)
        <div class="border rounded p-2 mb-2 position-relative eco-row">
            <button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.closest('.eco-row').remove()">&times;</button>
            <label class="small mb-0">Name</label>
            <input type="text" name="content[apps][{{ $i }}][name]" class="form-control form-control-sm mb-1" value="{{ $app['name'] ?? '' }}">
            <label class="small mb-0">Icon</label>
            <input type="text" name="content[apps][{{ $i }}][icon]" class="form-control form-control-sm mb-1" value="{{ $app['icon'] ?? 'fas fa-cube' }}">
            <label class="small mb-0">Platform</label>
            <input type="text" name="content[apps][{{ $i }}][platform]" class="form-control form-control-sm mb-1" value="{{ $app['platform'] ?? '' }}">
            <label class="small mb-0">Description</label>
            <input type="text" name="content[apps][{{ $i }}][desc]" class="form-control form-control-sm mb-1" value="{{ $app['desc'] ?? '' }}">
            <label class="small mb-0">Link (optional)</label>
            <input type="text" name="content[apps][{{ $i }}][link]" class="form-control form-control-sm" value="{{ $app['link'] ?? '' }}">
        </div>
    @endforeach
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="lpAddRow('eco-rows', 'apps', ['name', 'icon', 'platform', 'desc', 'link'])"><i class="fas fa-plus"></i> Add App</button>

@include('superadmin.landing-page.partials.forms._repeater-js')
