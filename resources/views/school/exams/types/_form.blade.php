<div class="tpl-card-body">
    <div class="form-group">
        <label for="name">Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name"
               placeholder="e.g., Half Yearly Theory, Periodic Test 1"
               value="{{ old('name', $examType->name ?? '') }}" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="form-group mb-0">
        <label for="abbreviation">Abbreviation <span class="text-muted">(optional)</span></label>
        <input type="text" name="abbreviation" class="form-control @error('abbreviation') is-invalid @enderror" id="abbreviation"
               placeholder="e.g., HYT, PT1"
               value="{{ old('abbreviation', $examType->abbreviation ?? '') }}">
        @error('abbreviation') <span class="invalid-feedback">{{ $message }}</span> @enderror
        <small class="text-muted">Short code used on marksheets and report cards where space is tight.</small>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.exam-types.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
