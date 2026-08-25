@extends('adminlte::page')
@section('title', 'Teacher Timetables')
@section('content')
@include('school.academics.partials.header', ['activeTab' => 'teacher-timetables'])

@if(!$sessionId)
<div class="tpl-banner is-warning mb-3"><i class="fas fa-exclamation-triangle mr-1"></i> No active academic session is set. Mark a session as current to view teacher schedules.</div>
@endif

<div class="row">
    {{-- Workload summary --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-balance-scale"></i> Teacher Workload</h5>
            </div>
            <div class="table-responsive" style="max-height: 520px;">
                <table class="table tpl-table mb-0">
                    <thead><tr><th>Teacher</th><th class="text-center">Periods / week</th></tr></thead>
                    <tbody>
                        @forelse($teachers as $t)
                        <tr>
                            <td><a href="{{ route('school.timetable.teachers', ['staff_id' => $t->id]) }}">{{ optional($t->user)->name }}</a></td>
                            <td class="text-center">
                                <span class="tpl-chip {{ ($workload[$t->id] ?? 0) > 0 ? 'is-indigo' : 'is-muted' }}">{{ $workload[$t->id] ?? 0 }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted">No teachers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Free-teacher finder --}}
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-search"></i> Find a Free Teacher</h5>
            </div>
            <div class="tpl-card-body">
                <div class="form-group">
                    <label>Day</label>
                    <select id="free-day" class="form-control form-control-sm">
                        @foreach($days as $day)<option value="{{ $day }}">{{ $day }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Period</label>
                    <select id="free-slot" class="form-control form-control-sm">
                        @foreach($timeSlots as $slot)
                        <option value="{{ $slot->id }}">{{ $slot->name }} ({{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="free-find-btn" class="btn tpl-btn-primary btn-block"><i class="fas fa-search mr-1"></i> Find free teachers</button>
                <div id="free-results" class="mt-2"></div>
            </div>
        </div>
    </div>

    {{-- Teacher schedule --}}
    <div class="col-lg-8">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user-clock"></i> Teacher Schedule</h5>
                <form method="GET" action="{{ route('school.timetable.teachers') }}" class="d-flex align-items-center" style="gap:6px;">
                    <select name="staff_id" class="form-control form-control-sm" style="min-width: 200px;" onchange="this.form.submit()">
                        <option value="">-- Select a teacher --</option>
                        @foreach($teachers as $t)
                        <option value="{{ $t->id }}" {{ optional($selectedTeacher)->id == $t->id ? 'selected' : '' }}>{{ optional($t->user)->name }}</option>
                        @endforeach
                    </select>
                    @if($selectedTeacher)
                    <a class="tpl-icon-btn" target="_blank" title="Print" href="{{ route('school.timetable.teachers.print', ['staff_id' => $selectedTeacher->id]) }}"><i class="fas fa-print"></i></a>
                    <a class="tpl-icon-btn is-danger" target="_blank" title="Download PDF" href="{{ route('school.timetable.teachers.print', ['staff_id' => $selectedTeacher->id, 'format' => 'pdf']) }}"><i class="fas fa-file-pdf"></i></a>
                    @endif
                </form>
            </div>
            <div class="table-responsive">
                @if(!$selectedTeacher)
                <p class="text-muted text-center p-4 mb-0">Select a teacher to see their weekly schedule, or click a name from the workload list.</p>
                @else
                <table class="table tpl-table tt-grid text-center mb-0">
                    <thead><tr><th>Period</th>@foreach($days as $day)<th>{{ $day }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($gridRows as $slot)
                        @if($slot->type === 'break')
                        {{-- Recess / lunch — a non-teaching row that spans the week for context. --}}
                        <tr class="tt-break-row">
                            <td class="tt-period"><strong>{{ $slot->name }}</strong><br><small class="text-muted">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}</small></td>
                            <td colspan="{{ count($days) }}" class="tt-break-cell text-center text-muted">
                                <i class="fas fa-mug-hot mr-1"></i>{{ $slot->name }}
                                <small class="ml-1">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</small>
                            </td>
                        </tr>
                        @else
                        <tr>
                            <td class="tt-period"><strong>{{ $slot->name }}</strong><br><small class="text-muted">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}</small></td>
                            @foreach($days as $day)
                            @php $cell = $grid->get($day . '-' . $slot->id); @endphp
                            <td>
                                @if($cell)
                                    @foreach($cell as $e)
                                    <div class="tt-block">
                                        <strong class="d-block">{{ optional($e->subject)->name }}</strong>
                                        <small>{{ optional(optional($e->section)->schoolClass)->name }} ({{ optional($e->section)->name }})</small>
                                        @if($e->room_number)<br><small class="text-muted"><i class="fas fa-door-open"></i> {{ $e->room_number }}</small>@endif
                                    </div>
                                    @endforeach
                                @else
                                    <span class="text-muted" style="opacity:.4;">—</span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tt-grid td { vertical-align: middle; }
    .tt-grid .tt-period { background: var(--tpl-bg-soft); white-space: nowrap; }
    .tt-block { background: var(--tpl-blue-soft); border-radius: 6px; padding: 5px 6px; margin-bottom: 4px; }
    .tt-block strong { font-size: .85rem; color: var(--tpl-text); }
    .tt-break-row .tt-break-cell { background: var(--tpl-amber-soft, #fff7e6); font-weight: 600; letter-spacing: .02em; }
    #free-results .tpl-fr-item { display: flex; align-items: center; justify-content: space-between; padding: 6px 4px; border-bottom: 1px solid var(--tpl-divider); }
    #free-results .tpl-fr-item:last-child { border-bottom: 0; }
</style>
@stop

@section('js')
<script>
    $(function() {
        $('#free-find-btn').on('click', function() {
            var $btn = $(this).prop('disabled', true);
            $('#free-results').html('<small class="text-muted">Searching…</small>');
            $.getJSON("{{ route('school.timetable.free-teachers') }}", { day: $('#free-day').val(), time_slot_id: $('#free-slot').val() })
                .done(function(res) {
                    if (!res.free || !res.free.length) {
                        $('#free-results').html('<div class="tpl-banner is-warning mt-2">No teacher is free at that time.</div>');
                        return;
                    }
                    var html = '';
                    res.free.forEach(function(t) {
                        html += '<div class="tpl-fr-item">'
                             +  '<a href="{{ route('school.timetable.teachers') }}?staff_id=' + t.id + '">' + t.name + '</a>'
                             +  '<span class="tpl-chip is-indigo" title="periods/week">' + t.load + '</span></div>';
                    });
                    $('#free-results').html(html);
                })
                .fail(function() { $('#free-results').html('<div class="tpl-banner is-warning mt-2">Lookup failed.</div>'); })
                .always(function() { $btn.prop('disabled', false); });
        });
    });
</script>
@stop
