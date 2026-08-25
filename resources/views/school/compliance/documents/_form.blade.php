@php($rd = old('reminder_days', $document->reminder_days ?? [30,7]))
<div class="row">
    <div class="col-md-3 form-group">
        <label>Owner Type</label>
        <select name="owner_type" class="form-control" id="owner_type_select" {{ isset($isEdit) && $isEdit ? '' : '' }}>
            @foreach($ownerTypes as $key => $label)
                <option value="{{ $key }}" @selected(old('owner_type', $ownerType) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4 form-group" id="staff_picker" style="{{ old('owner_type', $ownerType) === 'staff' ? '' : 'display:none;' }}">
        <label>Staff Member</label>
        <select name="owner_id" class="form-control">
            <option value="">— Select staff —</option>
            @foreach($staff as $s)
                <option value="{{ $s['id'] }}" @selected((int)old('owner_id', $document->owner_id ?? 0) === (int)$s['id'])>{{ $s['name'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-5 form-group">
        <label>Category</label>
        <select name="category" class="form-control">
            @foreach($categories as $key => $meta)
                <option value="{{ $key }}" @selected(old('category', $document->category ?? '') === $key)>{{ $meta['label'] }}</option>
            @endforeach
            <option value="other" @selected(old('category', $document->category ?? '') === 'other')>Other</option>
        </select>
        <small class="text-muted">Categories come from your installed Compliance Pack.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-6 form-group">
        <label>Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" value="{{ old('title', $document->title ?? '') }}" required>
    </div>
    <div class="col-md-3 form-group">
        <label>Document No.</label>
        <input type="text" name="doc_number" class="form-control" value="{{ old('doc_number', $document->doc_number ?? '') }}">
    </div>
    <div class="col-md-3 form-group">
        <label>Issuing Authority</label>
        <input type="text" name="issuing_authority" class="form-control" value="{{ old('issuing_authority', $document->issuing_authority ?? '') }}">
    </div>
</div>

<div class="row">
    <div class="col-md-3 form-group">
        <label>Issue Date</label>
        <input type="date" name="issue_date" class="form-control" value="{{ old('issue_date', optional($document->issue_date ?? null)->format('Y-m-d')) }}">
    </div>
    <div class="col-md-3 form-group">
        <label>Expiry Date</label>
        <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', optional($document->expiry_date ?? null)->format('Y-m-d')) }}">
        <small class="text-muted">Leave blank if it never expires.</small>
    </div>
    <div class="col-md-6 form-group">
        <label>Remind me (days before expiry)</label>
        <div class="d-flex flex-wrap align-items-center" style="gap:1rem;padding-top:.3rem;">
            @foreach([60,30,14,7] as $d)
                <label class="d-flex align-items-center mb-0" style="gap:.35rem;">
                    <label class="tpl-switch mb-0">
                        <input type="checkbox" name="reminder_days[]" value="{{ $d }}" @checked(in_array($d, (array)$rd))>
                        <span class="slider"></span>
                    </label>
                    <span>{{ $d }}d</span>
                </label>
            @endforeach
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 form-group">
        <label>File (PDF / image / doc, max 10 MB)</label>
        <input type="file" name="file" class="form-control-file">
        @if(!empty($document->file_path))
            <small class="text-success d-block mt-1"><i class="fas fa-check mr-1"></i>A file is already attached. Upload to replace it.</small>
        @endif
    </div>
    @if(isset($isEdit) && $isEdit)
        <div class="col-md-6 form-group">
            <label class="d-block">Verification</label>
            <div class="d-flex align-items-center mt-2" style="gap:.5rem;">
                <label class="tpl-switch mb-0">
                    <input type="checkbox" name="verified" value="1" @checked($document->isVerified())>
                    <span class="slider"></span>
                </label>
                <span>Mark as verified</span>
            </div>
        </div>
    @endif
</div>

<div class="form-group">
    <label>Notes</label>
    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $document->notes ?? '') }}</textarea>
</div>

@push('js')
<script>
    document.getElementById('owner_type_select')?.addEventListener('change', function () {
        document.getElementById('staff_picker').style.display = this.value === 'staff' ? '' : 'none';
    });
</script>
@endpush
