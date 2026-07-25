{{-- Blog feed — data-driven; only the count is configurable --}}
<div class="form-group">
    <label>Subtitle</label>
    <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
</div>
<div class="form-group">
    <label>Number of Posts</label>
    <select name="content[count]" class="form-control">
        @foreach([3, 6] as $n)
            <option value="{{ $n }}" {{ (int) ($section->content['count'] ?? 3) === $n ? 'selected' : '' }}>{{ $n }} latest posts</option>
        @endforeach
    </select>
    <small class="text-muted">Posts come automatically from your Blog — newest published first. The section hides itself if there are no published posts.</small>
</div>
