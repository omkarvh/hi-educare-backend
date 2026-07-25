<div class="tpl-card-body">
    <div class="form-group">
        <label for="name">@term('class') Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="e.g., Grade 10" value="{{ old('name', $class->name ?? '') }}" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>

    <div class="form-group mb-0">
        <label for="coordinator_id">@term('class') Coordinator / Head Teacher</label>
        <select name="coordinator_id" id="coordinator_id" class="form-control select2">
            <option value="">-- Select Coordinator --</option>
            @foreach($staffs as $staff)
                <option value="{{ $staff->id }}" {{ (old('coordinator_id', $class->coordinator_id ?? '') == $staff->id) ? 'selected' : '' }}>
                    {{ $staff->user->full_name ?? 'Unknown' }} ({{ $staff->staff_id_card ?? 'N/A' }})
                </option>
            @endforeach
        </select>
        <small class="text-muted">The coordinator oversees all sections and subjects for this grade.</small>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.classes.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
