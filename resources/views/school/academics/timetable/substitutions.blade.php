@extends('adminlte::page')
@section('title', 'Substitutions')
@section('content')
@include('school.academics.partials.header', ['activeTab' => 'substitutions'])

@foreach(['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $cls)
@if(session($key))
<div class="alert alert-{{ $cls }} alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">×</button>
    @if($key !== 'success')<i class="fas fa-exclamation-triangle mr-1"></i>@endif{{ session($key) }}
</div>
@endif
@endforeach

@if(!$sessionId)
<div class="tpl-banner is-warning mb-3"><i class="fas fa-exclamation-triangle mr-1"></i> No active academic session is set.</div>
@endif

{{-- Arrange Cover --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-people-arrows"></i> Arrange Cover</h5>
    </div>
    <form method="GET" action="{{ route('school.substitutions.index') }}">
        <div class="tpl-card-body">
            <div class="row">
                <div class="form-group col-md-4 mb-3 mb-md-0">
                    <label>Date</label>
                    <input type="date" name="date" value="{{ $date }}" class="form-control" onchange="this.form.submit()">
                    <small class="text-muted">{{ $weekday }}</small>
                </div>
                <div class="form-group col-md-5 mb-0">
                    <label>Absent Teacher</label>
                    <select name="staff_id" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Select teacher who is absent --</option>
                        @foreach($teachers as $t)
                        <option value="{{ $t->id }}" {{ $absentId == $t->id ? 'selected' : '' }}>{{ optional($t->user)->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </form>
</div>

@if($absentTeacher)
<form method="POST" action="{{ route('school.substitutions.store') }}">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">
    <input type="hidden" name="original_staff_id" value="{{ $absentTeacher->id }}">
    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-user-clock"></i> {{ optional($absentTeacher->user)->name }}'s periods on {{ \Carbon\Carbon::parse($date)->format('D, d M Y') }}</h5>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead><tr><th style="width:140px;">Period</th><th>@term('class') / @term('subject')</th><th style="width:280px;">Cover Teacher</th></tr></thead>
                <tbody>
                    @forelse($periods as $p)
                    @php $sub = $existing->get($p->id); @endphp
                    <tr>
                        <td><strong>{{ $p->timeSlot->name }}</strong><br><small class="text-muted">{{ \Carbon\Carbon::parse($p->timeSlot->start_time)->format('h:i A') }}</small></td>
                        <td>
                            <strong>{{ optional($p->subject)->name }}</strong>
                            <br><small class="text-muted">{{ optional(optional($p->section)->schoolClass)->name }} ({{ optional($p->section)->name }})@if($p->room_number) · Room {{ $p->room_number }}@endif</small>
                        </td>
                        <td>
                            <select name="assignments[{{ $p->id }}]" class="form-control form-control-sm">
                                <option value="">— No cover —</option>
                                @foreach($teachers as $t)
                                @if($t->id != $absentTeacher->id)
                                <option value="{{ $t->id }}" {{ optional($sub)->substitute_staff_id == $t->id ? 'selected' : '' }}>{{ optional($t->user)->name }}</option>
                                @endif
                                @endforeach
                            </select>
                            @if($sub)<small class="text-success"><i class="fas fa-check"></i> Covered by {{ optional(optional($sub->substituteStaff)->user)->name }}</small>@endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted p-3">This teacher has no scheduled periods on {{ $weekday }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($periods->isNotEmpty())
        <div class="tpl-card-foot justify-content-between">
            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (optional) — e.g. sick leave" style="max-width:360px;">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Cover</button>
        </div>
        @endif
    </div>
</form>
@endif

{{-- Recent Cover --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-history"></i> Recent Cover (last 7 days)</h5>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead><tr><th>Date</th><th>Period</th><th>@term('class')</th><th>Absent</th><th>Covered by</th><th>Reason</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse($recent as $r)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($r->date)->format('d M') }}</td>
                    <td>{{ optional(optional($r->timetable)->timeSlot)->name }}</td>
                    <td>{{ optional(optional(optional($r->timetable)->section)->schoolClass)->name }} ({{ optional(optional($r->timetable)->section)->name }}) · {{ optional(optional($r->timetable)->subject)->name }}</td>
                    <td>{{ optional(optional($r->originalStaff)->user)->name }}</td>
                    <td><span class="tpl-chip is-green">{{ optional(optional($r->substituteStaff)->user)->name }}</span></td>
                    <td><small class="text-muted">{{ $r->reason }}</small></td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('school.substitutions.destroy', $r->id) }}" class="d-inline m-0" onsubmit="return confirm('Remove this cover?')">
                            @csrf @method('DELETE')
                            <button class="tpl-icon-btn is-danger" title="Remove cover"><i class="fas fa-times"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted p-3">No cover assigned recently.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
