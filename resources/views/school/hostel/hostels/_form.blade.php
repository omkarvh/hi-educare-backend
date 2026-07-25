@csrf
<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="name">Hostel Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="name"
                   value="{{ old('name', $hostel->name ?? '') }}" placeholder="e.g., ABC Hostel" required>
            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="type">Hostel Type <span class="text-danger">*</span></label>
            <select name="type" id="type" class="form-control @error('type') is-invalid @enderror" required>
                <option value="boys" {{ old('type', $hostel->type ?? '') == 'boys' ? 'selected' : '' }}>For Boys</option>
                <option value="girls" {{ old('type', $hostel->type ?? '') == 'girls' ? 'selected' : '' }}>For Girls</option>
                <option value="combined" {{ old('type', $hostel->type ?? '') == 'combined' ? 'selected' : '' }}>Combined</option>
            </select>
            @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="form-group">
        <label for="address">Address</label>
        <input type="text" class="form-control @error('address') is-invalid @enderror" name="address" id="address"
               value="{{ old('address', $hostel->address ?? '') }}">
        @error('address')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="form-group mb-0">
        <label for="note">Note</label>
        <textarea name="note" id="note" class="form-control @error('note') is-invalid @enderror" rows="3">{{ old('note', $hostel->note ?? '') }}</textarea>
        @error('note')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.hostel.hostels.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}
    </button>
</div>
