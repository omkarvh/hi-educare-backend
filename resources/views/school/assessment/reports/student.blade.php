@extends('adminlte::page')

@section('title', 'Student Report')

@section('content_header')@stop

@php
    $hasReport = $report !== null;
    $tl = $hasReport ? $report['timeline'] : [];
    $subs = $hasReport ? $report['subjects'] : [];
    $sum = $hasReport ? $report['summary'] : null;
    $lineLabels = array_map(fn($t) => $t['date_short'] . ' · ' . \Illuminate\Support\Str::limit($t['assessment'] ?? '', 12), $tl);
    $lineData = array_map(fn($t) => $t['percentage'], $tl);
    $subjLabels = array_column($subs, 'subject');
    $subjData = array_column($subs, 'avg_pct');
@endphp

@section('content')
@include('school.assessment.partials.header', ['activeTab' => 'students'])
@include('school.assessment.partials.flash')

<div class="card">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end" id="student-pick">
            <div class="col-md-3 form-group mb-2">
                <label class="small mb-1">@term('class')</label>
                <select name="class_id" class="form-control form-control-sm" onchange="document.getElementById('student-pick').submit()">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string)($filters['class_id'] ?? '') === (string)$class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group mb-2">
                <label class="small mb-1">Student</label>
                <select name="student_id" class="form-control form-control-sm" {{ $students->isEmpty() ? 'disabled' : '' }}
                        onchange="document.getElementById('student-pick').submit()">
                    <option value="">{{ $students->isEmpty() ? 'Pick a class first' : 'Select student' }}</option>
                    @foreach($students as $s)
                        <option value="{{ $s->id }}" @selected((string)($filters['student_id'] ?? '') === (string)$s->id)>
                            {{ trim($s->first_name . ' ' . $s->last_name) }} ({{ $s->roll_no }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-2">
                <label class="small mb-1">@term('subject') (optional)</label>
                <select name="subject_id" class="form-control form-control-sm" {{ empty($filters['class_id']) ? 'disabled' : '' }}
                        onchange="document.getElementById('student-pick').submit()">
                    <option value="">{{ empty($filters['class_id']) ? 'Pick a class first' : 'All subjects' }}</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            @if($student)
                <div class="col-md-2 form-group mb-2">
                    <a href="{{ route('school.assessment.reports.student.pdf', $filters) }}" target="_blank" class="btn btn-sm btn-outline-danger btn-block"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
                </div>
            @endif
        </form>
    </div>
</div>

@if(!$student)
    <div class="callout callout-info"><i class="fas fa-info-circle mr-1"></i> Pick a class and a student to see their full progress report.</div>
@elseif(empty($tl))
    <div class="callout callout-warning"><i class="fas fa-exclamation-triangle mr-1"></i> No assessment results for this student yet.</div>
@else
    {{-- Student identity --}}
    <div class="pa-card">
        <div class="d-flex align-items-center" style="padding:18px 20px;">
            <div class="pa-stat-icon pa-bg-blue" style="width:54px;height:54px;font-size:1.5rem;"><i class="fas fa-user-graduate"></i></div>
            <div class="ml-3">
                <h4 style="font-weight:800;color:#0f172a;margin:0;">{{ trim($student->first_name . ' ' . $student->last_name) }}</h4>
                <div class="text-muted small">Roll: {{ $student->roll_no ?? '—' }} · Adm: {{ $student->admission_no ?? '—' }}</div>
            </div>
            @if($sum['trend'])
                @php($tr = $sum['trend'])
                <div class="ml-auto text-right">
                    <div class="pa-stat-label">Recent trend</div>
                    <div style="font-weight:800;font-size:1.2rem;color:{{ $tr['direction']==='up' ? '#059669' : ($tr['direction']==='down' ? '#e11d48' : '#64748b') }};">
                        <i class="fas fa-arrow-{{ $tr['direction']==='up' ? 'up' : ($tr['direction']==='down' ? 'down' : 'right') }}"></i>
                        {{ $tr['delta'] > 0 ? '+' : '' }}{{ $tr['delta'] }}%
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row mb-1">
        @php($cards = [
            ['Average','pa-bg-blue','fa-percentage', $sum['avg_pct'] !== null ? $sum['avg_pct'].'%' : '—'],
            ['Best','pa-bg-emerald','fa-trophy', $sum['best_pct'] !== null ? $sum['best_pct'].'%' : '—'],
            ['Pass rate','pa-bg-violet','fa-check-circle', $sum['pass_rate'] !== null ? $sum['pass_rate'].'%' : '—'],
            ['Tests taken','pa-bg-amber','fa-layer-group', $sum['graded'].' / '.$sum['tests']],
            ['Absent','pa-bg-slate','fa-user-slash', $sum['absent']],
        ])
        @foreach($cards as $c)
            <div class="col-6 col-lg">
                <div class="pa-card pa-stat-card h-100">
                    <div class="pa-stat-icon {{ $c[1] }}"><i class="fas {{ $c[2] }}"></i></div>
                    <div><div class="pa-stat-label">{{ $c[0] }}</div><div class="pa-stat-value">{{ $c[3] }}</div></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="pa-card"><div class="pa-section-title">Performance over time</div>
                <div style="padding:16px 20px;"><canvas id="lineChart" height="130"></canvas></div></div>
        </div>
        <div class="col-lg-5">
            <div class="pa-card"><div class="pa-section-title">Average by subject</div>
                <div style="padding:16px 20px;"><canvas id="subjChart" height="130"></canvas></div></div>
        </div>
    </div>

    {{-- Subject breakdown --}}
    <div class="pa-card">
        <div class="pa-section-title">@term('subject') breakdown</div>
        <div class="table-responsive">
            <table class="pa-table">
                <thead><tr><th>@term('subject')</th><th class="text-center">Tests</th><th class="text-center">Average</th><th class="text-center">Best</th><th class="text-center">Latest</th></tr></thead>
                <tbody>
                    @foreach($subs as $s)
                        <tr>
                            <td><strong>{{ $s['subject'] }}</strong></td>
                            <td class="text-center">{{ $s['count'] }}</td>
                            <td class="text-center">{{ $s['avg_pct'] }}%</td>
                            <td class="text-center">{{ $s['best_pct'] }}%</td>
                            <td class="text-center">{{ $s['last_pct'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Full results --}}
    <div class="pa-card">
        <div class="pa-section-title">All results ({{ count($tl) }})</div>
        <div class="table-responsive">
            <table class="pa-table">
                <thead><tr><th>Date</th><th>Assessment</th><th>@term('subject')</th><th class="text-center">Marks</th><th class="text-center">%</th><th class="text-center">Result</th></tr></thead>
                <tbody>
                    @foreach(array_reverse($tl) as $t)
                        <tr>
                            <td>{{ $t['date'] }}</td>
                            <td>{{ $t['assessment'] }} <span class="pa-badge pa-bg-slate">{{ $t['type'] }}</span></td>
                            <td>{{ $t['subject'] }}</td>
                            <td class="text-center">
                                @if($t['absent'])<span class="text-danger">Absent</span>
                                @else {{ rtrim(rtrim(number_format((float)$t['marks'],2),'0'),'.') }}/{{ rtrim(rtrim(number_format((float)$t['max'],2),'0'),'.') }} @endif
                            </td>
                            <td class="text-center">{{ $t['percentage'] !== null ? $t['percentage'].'%' : '—' }}</td>
                            <td class="text-center">
                                @if($t['absent'])<span class="pa-badge pa-bg-slate">—</span>
                                @elseif($t['passed'] === true)<span class="pa-badge pa-bg-emerald">Pass</span>
                                @elseif($t['passed'] === false)<span class="pa-badge pa-bg-rose" style="background:#ffe4e6;color:#e11d48;">Fail</span>
                                @else<span class="pa-badge pa-bg-slate">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@stop

@if($hasReport && !empty($tl))
@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const pctScale = { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } };
        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: { labels: @json($lineLabels), datasets: [{ label: 'Score %', data: @json($lineData), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.1)', fill: true, tension: .3, spanGaps: true }] },
            options: { scales: pctScale, plugins: { legend: { display: false } } }
        });
        new Chart(document.getElementById('subjChart'), {
            type: 'bar',
            data: { labels: @json($subjLabels), datasets: [{ label: 'Avg %', data: @json($subjData), backgroundColor: '#7c3aed' }] },
            options: { indexAxis: 'y', scales: { x: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } }, plugins: { legend: { display: false } } }
        });
    })();
</script>
@endpush
@endif
