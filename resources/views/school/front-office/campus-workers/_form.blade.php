@php
    $w = $worker ?? null;
    $today = now()->format('Y-m-d');
@endphp

<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-4 form-group">
            <label>Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $w->name ?? '') }}" required>
        </div>
        <div class="col-md-4 form-group">
            <label>Mobile number</label>
            <input type="text" name="phone" class="form-control" value="{{ old('phone', $w->phone ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label>Type of work <span class="text-danger">*</span></label>
            <input type="text" name="category" class="form-control" list="worker-categories"
                   value="{{ old('category', $w->category ?? 'housekeeping') }}" required>
            <datalist id="worker-categories">
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </datalist>
        </div>

        <div class="col-md-4 form-group">
            <label>Agency / contractor</label>
            <input type="text" name="agency_name" class="form-control" placeholder="Who employs them"
                   value="{{ old('agency_name', $w->agency_name ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label>Agency contact</label>
            <input type="text" name="agency_contact" class="form-control" placeholder="Supervisor to call about them"
                   value="{{ old('agency_contact', $w->agency_contact ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label>ID proof</label>
            <input type="text" name="id_proof" class="form-control" placeholder="e.g. Aadhaar last 4 / DL number"
                   value="{{ old('id_proof', $w->id_proof ?? '') }}">
        </div>
    </div>

    <hr>
    <h6 class="text-uppercase text-muted mb-1"><i class="fas fa-calendar-alt mr-1"></i> How long are they here?</h6>
    <p class="text-muted small">
        Leave both dates on today for a one-off worker. For a contract, set the end date — the gate
        refuses the badge automatically the day after it passes.
    </p>

    <div class="row">
        <div class="col-md-4 form-group">
            <label>From <span class="text-danger">*</span></label>
            <input type="date" name="valid_from" id="valid_from" class="form-control"
                   value="{{ old('valid_from', isset($w) ? $w->valid_from?->format('Y-m-d') : $today) }}" required>
        </div>
        <div class="col-md-4 form-group">
            <label>Until <span class="text-danger">*</span></label>
            <input type="date" name="valid_to" id="valid_to" class="form-control"
                   value="{{ old('valid_to', isset($w) ? $w->valid_to?->format('Y-m-d') : $today) }}" required>
            <small class="text-muted" id="duration-hint"></small>
        </div>
        <div class="col-md-4 form-group">
            <label>Photo {!! isset($w) && $w->photo ? '' : '<span class="text-danger" id="photo-req">*</span>' !!}</label>
            <input type="file" name="photo" class="form-control-file" accept="image/*" capture="environment">
            @if(isset($w) && $w->photo)
                <div class="mt-2">
                    <img src="{{ \App\Support\Media::url($w->photo) }}" alt=""
                         style="width:64px;height:76px;object-fit:cover;border:1px solid #ddd;border-radius:4px;">
                    <small class="text-muted d-block">Upload a new file to replace it.</small>
                </div>
            @else
                <small class="text-muted">Required for anyone here more than one day — a badge with no photo verifies nothing.</small>
            @endif
        </div>
    </div>

    <hr>
    <h6 class="text-uppercase text-muted mb-1"><i class="fas fa-user-shield mr-1"></i> Police verification</h6>
    <p class="text-muted small">
        Not recording this does not block anyone — the register and the gate simply flag them, so the
        office can chase the agency.
    </p>

    <div class="row">
        <div class="col-md-4 form-group">
            <div class="custom-control custom-switch mt-2">
                <input type="hidden" name="police_verified" value="0">
                <input type="checkbox" class="custom-control-input" id="police_verified" name="police_verified" value="1"
                       {{ old('police_verified', $w->police_verified ?? false) ? 'checked' : '' }}>
                <label class="custom-control-label" for="police_verified">Verification on record</label>
            </div>
        </div>
        <div class="col-md-4 form-group">
            <label>Verified on</label>
            <input type="date" name="police_verified_on" class="form-control"
                   value="{{ old('police_verified_on', isset($w) ? $w->police_verified_on?->format('Y-m-d') : '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label>Document</label>
            <input type="file" name="police_document" class="form-control-file" accept="image/*,application/pdf">
            @if(isset($w) && $w->police_document)
                <small class="d-block mt-1">
                    <a href="{{ \App\Support\Media::url($w->police_document) }}" target="_blank">
                        <i class="fas fa-paperclip"></i> View current document
                    </a>
                </small>
            @endif
        </div>
        <div class="col-md-12 form-group mb-0">
            <label>Notes</label>
            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $w->notes ?? '') }}</textarea>
        </div>
    </div>
</div>

@push('js')
<script>
$(function () {
    // Say plainly whether this is a one-day person or a contract, and surface the photo
    // requirement the moment it starts applying rather than on a failed submit.
    function refresh() {
        const from = $('#valid_from').val();
        const to = $('#valid_to').val();
        const hint = $('#duration-hint');
        if (!from || !to) { hint.text(''); return; }

        if (from === to) {
            hint.text('One day only.').removeClass('text-warning').addClass('text-muted');
        } else {
            const days = Math.round((new Date(to) - new Date(from)) / 86400000) + 1;
            hint.text(days + ' days — photo required.').removeClass('text-muted').addClass('text-warning');
        }
    }
    $('#valid_from, #valid_to').on('change', refresh);
    refresh();
});
</script>
@endpush
