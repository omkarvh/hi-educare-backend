{{-- Shared album form partial --}}
<div class="tpl-card-body">
    <div class="form-group">
        <label for="title">Album Title <span class="text-danger">*</span></label>
        <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $album->title ?? '') }}" required placeholder="e.g., Annual Day 2026">
        @error('title')
            <span class="invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="description">Description</label>
        <textarea name="description" id="description" rows="3"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Optional description of this album...">{{ old('description', $album->description ?? '') }}</textarea>
        @error('description')
            <span class="invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="cover_image">Cover Image</label>
        <div class="input-group">
            <div class="custom-file">
                <input type="file" name="cover_image" id="cover_image"
                       class="custom-file-input @error('cover_image') is-invalid @enderror"
                       accept="image/jpeg,image/png,image/jpg,image/webp">
                <label class="custom-file-label" for="cover_image">Choose file...</label>
            </div>
        </div>
        <small class="form-text text-muted">Max 5 MB. If not set, the first uploaded image will be used as cover.</small>
        @error('cover_image')
            <span class="text-danger small">{{ $message }}</span>
        @enderror
        @if(isset($album) && $album->cover_url)
            <div class="gal-current-cover mt-2">
                <img src="{{ $album->cover_url }}" alt="Current cover">
                <small class="d-block text-muted mt-1">Current cover image</small>
            </div>
        @endif
    </div>

    <div class="form-group mb-0">
        <label>Visibility</label>
        <div class="d-flex align-items-center" style="gap:10px;">
            <input type="hidden" name="is_published" value="0">
            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
            <label class="tpl-switch mb-0">
                <input type="checkbox" name="is_published" value="1" id="is_published"
                       {{ old('is_published', $album->is_published ?? true) ? 'checked' : '' }}>
                <span class="slider"></span>
            </label>
            <label for="is_published" class="mb-0 font-weight-normal" style="cursor:pointer;">
                <strong>Published</strong>
                <span class="text-muted">&mdash; visible to other roles with view permission</span>
            </label>
        </div>
    </div>

    @if(!isset($album))
        @include('components.social-post-checkboxes', ['hasImage' => true])
    @endif
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.gallery.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ isset($album) ? 'Update Album' : 'Create Album' }}
    </button>
</div>
