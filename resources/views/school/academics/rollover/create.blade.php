@extends('adminlte::page')

@section('title', 'Year-End Rollover')

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'sessions'])

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-people-arrows"></i> Year-End Rollover</h5>
        <a href="{{ route('school.academic-sessions.index') }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back to Sessions</a>
    </div>
    <div class="tpl-card-body">
        @foreach (['error' => 'danger', 'warning' => 'warning', 'success' => 'success'] as $key => $cls)
            @if(session($key))
                <div class="alert alert-{{ $cls }} alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">×</button>{!! session($key) !!}
                </div>
            @endif
        @endforeach

        <div class="tpl-banner mb-3">
            <i class="fas fa-info-circle mr-1"></i> Promote each @term('class', lower: true) into the next year, mark your final @term('class', lower: true) as <strong>Graduate</strong>, and leave a @term('class', lower: true) on <strong>Hold</strong> to skip it. You'll see a full preview before anything is saved.
        </div>

        {{-- Source selector (reloads the class list) --}}
        <form method="GET" action="{{ route('school.academic-sessions.rollover.create') }}" class="form-inline mb-3">
            <label class="mr-2 font-weight-bold">From (current year):</label>
            <select name="source_session_id" class="form-control" onchange="this.form.submit()">
                @foreach($sessions as $s)
                    <option value="{{ $s->id }}" {{ $s->id == $source->id ? 'selected' : '' }}>{{ $s->name }}{{ $s->is_current ? ' (current)' : '' }}</option>
                @endforeach
            </select>
        </form>

        @if($targets->isEmpty())
            <div class="tpl-banner is-warning">No other session to roll into. <a href="{{ route('school.academic-sessions.create') }}">Create the next session</a> first.</div>
        @elseif($rows->isEmpty())
            <div class="tpl-banner">No active students enrolled in <strong>{{ $source->name }}</strong> — nothing to roll over.</div>
        @else
        <form method="POST" action="{{ route('school.academic-sessions.rollover.preview') }}">
            @csrf
            <input type="hidden" name="source_session_id" value="{{ $source->id }}">

            <div class="form-row align-items-center mb-3">
                <div class="form-group col-md-5">
                    <label class="font-weight-bold">Into (next year) <span class="text-danger">*</span></label>
                    <select name="target_session_id" class="form-control" required>
                        <option value="">— select target session —</option>
                        @foreach($targets as $t)
                            <option value="{{ $t->id }}" {{ old('target_session_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-7 mb-0">
                    <div class="d-flex align-items-center mt-md-4" style="gap: 10px;">
                        <label class="tpl-switch mb-0"><input type="checkbox" id="activate_target" name="activate_target" value="1" {{ old('activate_target') ? 'checked' : '' }}><span class="slider"></span></label>
                        <label for="activate_target" class="mb-0" style="cursor:pointer;">Make the target session <strong>current</strong> after rollover</label>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table tpl-table">
                    <thead>
                        <tr>
                            <th style="width:32%">From (@term('class', lower: true) — @term('section', lower: true))</th>
                            <th style="width:12%">Students</th>
                            <th style="width:22%">Action</th>
                            <th style="width:34%">Promote to (@term('class', lower: true) — @term('section', lower: true))</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $i => $row)
                        <tr>
                            <td class="align-middle">
                                <strong>{{ $row->class_name }}</strong> — {{ $row->section_name }}
                                <input type="hidden" name="rows[{{ $i }}][from_class_id]" value="{{ $row->school_class_id }}">
                                <input type="hidden" name="rows[{{ $i }}][from_section_id]" value="{{ $row->section_id }}">
                            </td>
                            <td class="align-middle"><span class="tpl-chip is-indigo">{{ $row->student_count }}</span></td>
                            <td>
                                <select name="rows[{{ $i }}][action]" class="form-control form-control-sm rollover-action">
                                    <option value="promote" {{ old("rows.$i.action", 'promote') === 'promote' ? 'selected' : '' }}>Promote</option>
                                    <option value="graduate" {{ old("rows.$i.action") === 'graduate' ? 'selected' : '' }}>Graduate (final year)</option>
                                    <option value="hold" {{ old("rows.$i.action") === 'hold' ? 'selected' : '' }}>Hold (skip)</option>
                                </select>
                            </td>
                            <td>
                                <select name="rows[{{ $i }}][to_section_id]" class="form-control form-control-sm rollover-target">
                                    <option value="">— select —</option>
                                    @foreach($sections as $sec)
                                        <option value="{{ $sec['id'] }}" {{ old("rows.$i.to_section_id") == $sec['id'] ? 'selected' : '' }}>{{ $sec['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-eye mr-1"></i> Preview Rollover</button>
        </form>
        @endif
    </div>
</div>
@stop

@section('js')
<script>
    // Disable the "promote to" select when the action isn't Promote (server ignores it either way).
    function syncRow(sel) {
        const target = sel.closest('tr').querySelector('.rollover-target');
        if (!target) return;
        target.disabled = (sel.value !== 'promote');
        if (target.disabled) target.classList.add('bg-light'); else target.classList.remove('bg-light');
    }
    document.querySelectorAll('.rollover-action').forEach(function (sel) {
        syncRow(sel);
        sel.addEventListener('change', function () { syncRow(sel); });
    });
</script>
@stop
