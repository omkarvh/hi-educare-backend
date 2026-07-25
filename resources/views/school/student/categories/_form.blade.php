<div class="tpl-card-body">
    <div class="form-group mb-0">
        <label for="name">Category Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="e.g. General, OBC, SC/ST" value="{{ old('name', $category->name ?? '') }}" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.student-categories.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
