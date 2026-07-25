<div class="tpl-card-body">
    <div class="form-group">
        <label for="school_class_id">@term('class')</label>
        <select name="school_class_id" id="school_class_id" class="form-control" required>
            <option value="">-- Select @term('class') --</option>
            @foreach($classes as $class)
                <option value="{{ $class->id }}" {{ isset($section) && $section->school_class_id == $class->id ? 'selected' : '' }}>
                    {{ $class->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="name">@term('section') Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="e.g., A, B, Rose" value="{{ old('name', $section->name ?? '') }}" required>
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="form-group mb-0">
        <label for="coordinator_id">@term('section') In-charge / Coordinator</label>
        <select name="coordinator_id" id="coordinator_id" class="form-control select2">
            <option value="">-- Select Coordinator --</option>
            @foreach($staffs as $staff)
                <option value="{{ $staff->id }}" {{ (old('coordinator_id', $section->coordinator_id ?? '') == $staff->id) ? 'selected' : '' }}>
                    {{ $staff->user->full_name ?? 'Unknown' }} ({{ $staff->staff_id_card ?? 'N/A' }})
                </option>
            @endforeach
        </select>
        <small class="text-muted">The teacher responsible for this individual section. When creating multiple sections at once, the same in-charge is applied to all of them &mdash; you can change each one later from Edit.</small>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.sections.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
