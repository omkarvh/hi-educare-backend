@csrf
<div class="tpl-card-body">
    <div class="form-group">
        <label for="name">Head Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $expenseHead->name ?? '') }}" placeholder="e.g. Salaries, Utilities, Maintenance" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="form-group mb-0">
        <label for="description">Description</label>
        <textarea name="description" class="form-control" rows="3" placeholder="Optional — what this head is used for">{{ old('description', $expenseHead->description ?? '') }}</textarea>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.accounts.expense-heads.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
