@php
    $isEdit = $meeting->exists;
    $val = fn($field, $default = null) => old($field, $meeting->$field ?? $default);
@endphp

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
    <div class="col-md-8 form-group">
        <label>Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" value="{{ $val('title') }}" placeholder="e.g. Term 1 Parent–Teacher Meeting" required>
    </div>
    <div class="col-md-4 form-group">
        <label>Meeting Date <span class="text-danger">*</span></label>
        <input type="date" name="meeting_date" class="form-control" value="{{ $val('meeting_date') ? \Illuminate\Support\Carbon::parse($val('meeting_date'))->format('Y-m-d') : '' }}" required>
    </div>
</div>

<div class="form-group">
    <label>Description / Agenda</label>
    <textarea name="description" class="form-control" rows="2" placeholder="Optional notes shown to staff and guardians">{{ $val('description') }}</textarea>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>Scope <span class="text-danger">*</span></label>
        <select name="scope" id="ptm_scope" class="form-control" required>
            @foreach(['class'=>'Specific class','section'=>'Specific section','school'=>'Whole school'] as $k=>$label)
                <option value="{{ $k }}" @selected($val('scope','class')===$k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group ptm-scope-field">
        <label>@term('class')</label>
        <select name="school_class_id" id="ptm_class" class="form-control">
            <option value="">-- Select @term('class') --</option>
            @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected((string)$val('school_class_id')===(string)$c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group ptm-section-field">
        <label>@term('section')</label>
        <select name="section_id" id="ptm_section" class="form-control" data-selected="{{ $val('section_id') }}">
            <option value="">-- All sections --</option>
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>Mode <span class="text-danger">*</span></label>
        <select name="mode" id="ptm_mode" class="form-control" required>
            @foreach(['in_person'=>'In person','online'=>'Online','hybrid'=>'Hybrid'] as $k=>$label)
                <option value="{{ $k }}" @selected($val('mode','in_person')===$k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>Start Time</label>
        <input type="time" name="start_time" class="form-control" value="{{ $val('start_time') ? \Illuminate\Support\Carbon::parse($val('start_time'))->format('H:i') : '' }}">
    </div>
    <div class="col-md-4 form-group">
        <label>End Time</label>
        <input type="time" name="end_time" class="form-control" value="{{ $val('end_time') ? \Illuminate\Support\Carbon::parse($val('end_time'))->format('H:i') : '' }}">
    </div>
</div>

<div class="row">
    <div class="col-md-6 form-group ptm-venue-field">
        <label>Venue</label>
        <input type="text" name="venue" class="form-control" value="{{ $val('venue') }}" placeholder="e.g. School Auditorium">
    </div>
    <div class="col-md-6 form-group ptm-link-field">
        <label>Online Link</label>
        <input type="url" name="online_link" class="form-control" value="{{ $val('online_link') }}" placeholder="https://meet.google.com/...">
    </div>
</div>

@if($isEdit)
    <div class="form-group col-md-4 px-0">
        <label>Status</label>
        <select name="status" class="form-control">
            @foreach(['draft','scheduled','notified','in_progress','completed','cancelled'] as $s)
                <option value="{{ $s }}" @selected($val('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
            @endforeach
        </select>
    </div>
@else
    <div class="form-group">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="generate_roster" name="generate_roster" value="1" checked>
            <label class="custom-control-label" for="generate_roster">Build the guardian roster now from current enrolment (you can refresh it later)</label>
        </div>
    </div>
@endif

@push('js')
<script>
$(function () {
    var $scope = $('#ptm_scope'), $class = $('#ptm_class'), $section = $('#ptm_section');

    function syncScope() {
        var scope = $scope.val();
        $('.ptm-scope-field')[scope === 'school' ? 'hide' : 'show']();
        $('.ptm-section-field')[scope === 'section' ? 'show' : 'hide']();
    }
    function syncMode() {
        var mode = $('#ptm_mode').val();
        $('.ptm-venue-field')[mode === 'online' ? 'hide' : 'show']();
        $('.ptm-link-field')[mode === 'in_person' ? 'hide' : 'show']();
    }
    function loadSections(preselect) {
        var classId = $class.val();
        $section.empty().append('<option value="">-- All sections --</option>');
        if (!classId) return;
        $.getJSON('{{ route("school.get-sections", ["class_id" => ":id"]) }}'.replace(':id', classId), function (data) {
            $.each(data, function (i, s) {
                $section.append('<option value="' + s.id + '"' + (String(s.id) === String(preselect) ? ' selected' : '') + '>' + s.name + '</option>');
            });
        });
    }

    $scope.on('change', syncScope);
    $('#ptm_mode').on('change', syncMode);
    $class.on('change', function () { loadSections(null); });

    syncScope(); syncMode();
    if ($class.val()) loadSections($section.data('selected'));
});
</script>
@endpush
