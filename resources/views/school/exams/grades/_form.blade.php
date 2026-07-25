<div class="tpl-card-body">
    <div class="form-group">
        <label for="name">Grade Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name"
               placeholder="e.g., A+, A1, Distinction"
               value="{{ old('name', $grade->name ?? '') }}" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="row">
        <div class="form-group col-md-6">
            <label for="min_percentage">Minimum Percentage</label>
            <div class="input-group">
                <input type="number" step="0.01" min="0" max="100" name="min_percentage"
                       class="form-control @error('min_percentage') is-invalid @enderror" id="min_percentage"
                       placeholder="e.g., 91" value="{{ old('min_percentage', $grade->min_percentage ?? '') }}" required>
                <div class="input-group-append"><span class="input-group-text">%</span></div>
                @error('min_percentage') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="form-group col-md-6">
            <label for="max_percentage">Maximum Percentage</label>
            <div class="input-group">
                <input type="number" step="0.01" min="0" max="100" name="max_percentage"
                       class="form-control @error('max_percentage') is-invalid @enderror" id="max_percentage"
                       placeholder="e.g., 100" value="{{ old('max_percentage', $grade->max_percentage ?? '') }}" required>
                <div class="input-group-append"><span class="input-group-text">%</span></div>
                @error('max_percentage') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>
    <div class="form-group mb-0">
        <label for="description">Description <span class="text-muted">(optional)</span></label>
        <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" id="description"
               placeholder="e.g., Outstanding" value="{{ old('description', $grade->description ?? '') }}">
        @error('description') <span class="invalid-feedback">{{ $message }}</span> @enderror
        <small class="text-muted">Shown alongside the grade on report cards where the template has room for it.</small>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.grades.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
