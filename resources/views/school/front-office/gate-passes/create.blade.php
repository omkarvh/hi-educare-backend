@extends('adminlte::page')

@section('title', 'Issue Gate Pass')

@section('plugins.Select2', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Issue Gate Pass</h3>
    <small class="text-muted">Authorise a student to leave campus before dismissal</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-door-open"></i> Student Exit Pass</h5>
    </div>
    <form action="{{ route('school.front-office.gate-passes.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Student <span class="text-danger">*</span></label>
                    <select name="student_id" id="student-picker" class="form-control" required style="width:100%;"></select>
                    <small class="text-muted">Search by name or admission number.</small>
                </div>
                <div class="col-md-3 form-group">
                    <label>Reason <span class="text-danger">*</span></label>
                    <select name="reason_id" id="reason-picker" class="form-control" required>
                        <option value="">Select reason</option>
                        @foreach($reasons as $reason)
                            <option value="{{ $reason->id }}"
                                    data-effect="{{ $reason->default_attendance_effect }}"
                                    {{ old('reason_id') == $reason->id ? 'selected' : '' }}>{{ $reason->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Leaving at</label>
                    <input type="datetime-local" name="exit_expected_at" class="form-control"
                           value="{{ old('exit_expected_at', now()->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="col-md-12 form-group">
                    <label>Note</label>
                    <input type="text" name="reason_text" class="form-control" maxlength="255"
                           placeholder="Anything the gate should know" value="{{ old('reason_text') }}">
                </div>
            </div>

            <hr>
            <h6 class="text-uppercase text-muted mb-3"><i class="fas fa-user-shield mr-1"></i> Who is collecting the child</h6>
            <p class="text-muted small mt-n2">
                This block is the school's record of the handover. Fill it in from the ID the person is carrying, not from what they say.
            </p>

            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="escort_name" class="form-control" value="{{ old('escort_name') }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Relation to student <span class="text-danger">*</span></label>
                    <input type="text" name="escort_relation" class="form-control" placeholder="Father, Uncle, Driver…"
                           value="{{ old('escort_relation') }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Mobile number <span class="text-danger">*</span></label>
                    <input type="text" name="escort_phone" class="form-control" value="{{ old('escort_phone') }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>ID proof {!! $settings->require_escort_id ? '<span class="text-danger">*</span>' : '' !!}</label>
                    <input type="text" name="escort_id_proof" class="form-control" placeholder="e.g. Aadhaar last 4 / DL number"
                           value="{{ old('escort_id_proof') }}" {{ $settings->require_escort_id ? 'required' : '' }}>
                </div>
                <div class="col-md-6 form-group">
                    <label>Photo {!! $settings->require_escort_photo ? '<span class="text-danger">*</span>' : '' !!}</label>
                    <input type="file" name="escort_photo" class="form-control-file" accept="image/*" capture="environment">
                    <small class="text-muted">Optional on this school's settings.</small>
                </div>
            </div>

            <hr>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Effect on attendance</label>
                    <select name="attendance_effect" id="effect-picker" class="form-control">
                        <option value="">Decide automatically</option>
                        @foreach($effects as $key => $label)
                            <option value="{{ $key }}" {{ old('attendance_effect') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted" id="effect-hint">
                        Left automatic, the exit time decides: Absent before
                        {{ \Carbon\Carbon::parse($settings->absent_before_time)->format('g:i A') }}, Half Day before
                        {{ \Carbon\Carbon::parse($settings->half_day_cutoff_time)->format('g:i A') }}.
                    </small>
                </div>
                <div class="col-md-4 form-group">
                    <label>Gate</label>
                    <select name="gate_name" class="form-control">
                        @foreach($settings->gates() as $gate)
                            <option value="{{ $gate }}" {{ old('gate_name') === $gate ? 'selected' : '' }}>{{ $gate }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Coming back today?</label>
                    <div class="custom-control custom-switch mt-2">
                        <input type="hidden" name="is_return_expected" value="0">
                        <input type="checkbox" class="custom-control-input" id="return-toggle" name="is_return_expected" value="1"
                               {{ old('is_return_expected') ? 'checked' : '' }}>
                        <label class="custom-control-label" for="return-toggle">Expect a return the same day</label>
                    </div>
                </div>
                <div class="col-md-12 form-group mb-0">
                    <label>Internal notes</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.gate-passes.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-door-open mr-1"></i> Issue Pass</button>
        </div>
    </form>
</div>
@stop

@section('js')
<script>
$(function () {
    $('#student-picker').select2({
        placeholder: 'Search student by name or admission no…',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.front-office.gate-passes.search-students') }}',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data.results })
        }
    });

    // A reason that pins the effect (a match keeps the child Present) overrides the
    // time-based rule, so show what will actually happen.
    $('#reason-picker').on('change', function () {
        const effect = $(this).find(':selected').data('effect');
        const hint = $('#effect-hint');
        if (effect === 'keep_present') {
            hint.text('This reason keeps the student Present — they are representing the school.');
        } else if (effect === 'absent') {
            hint.text('This reason marks the student Absent for the day.');
        } else {
            hint.text('Left automatic, the exit time decides against the school cutoffs.');
        }
    });
});
</script>
@endsection
