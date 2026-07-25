@extends('adminlte::page')

@section('title', 'Assessment Analytics')

@section('content_header')@stop

@php
    $hasClass = !empty($filters['class_id']);
    $trendLabels = array_map(fn($s) => $s['date_short'] . ' · ' . \Illuminate\Support\Str::limit($s['assessment'] ?? '', 14), $sittings);
    $trendData = array_map(fn($s) => $s['avg_pct'], $sittings);
    $subjLabels = array_column($subjectComparison, 'subject');
    $subjData = array_column($subjectComparison, 'avg_pct');
    $stuLabels = array_map(fn($t) => $t['date'] . ' · ' . \Illuminate\Support\Str::limit($t['label'] ?? '', 14), $trend);
    $stuData = array_column($trend, 'percentage');
@endphp

@section('content')
    @include('school.assessment.partials.header', ['activeTab' => 'reports'])
    @include('school.assessment.partials.flash')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="form-row align-items-end">
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">@term('class') <span class="text-danger">*</span></label>
                    <select name="class_id" class="form-control form-control-sm" required onchange="this.form.submit()">
                        <option value="">Select class</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((string)($filters['class_id'] ?? '') === (string)$class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">@term('subject')</label>
                    <select name="subject_id" class="form-control form-control-sm" {{ empty($filters['class_id']) ? 'disabled' : '' }}>
                        <option value="">{{ empty($filters['class_id']) ? 'Pick a class first' : 'All' }}</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">Type</label>
                    <select name="type" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">From</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">To</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">Student trend</label>
                    <select name="student_id" class="form-control form-control-sm">
                        <option value="">— none —</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string)($filters['student_id'] ?? '') === (string)$student->id)>
                                {{ trim($student->first_name . ' ' . $student->last_name) }} ({{ $student->roll_no }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 mt-1">
                    <button class="btn btn-sm btn-primary"><i class="fas fa-chart-bar mr-1"></i> Run</button>
                    @if($hasClass)
                        <a class="btn btn-sm btn-outline-danger" href="{{ route('school.assessment.reports.export.pdf', $filters) }}" target="_blank"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
                        <a class="btn btn-sm btn-outline-success" href="{{ route('school.assessment.reports.export.csv', $filters) }}"><i class="fas fa-file-csv mr-1"></i> CSV</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if(!$hasClass)
        <div class="callout callout-info"><i class="fas fa-info-circle mr-1"></i> Select a class and run the report to see analytics.</div>
    @elseif(empty($sittings))
        <div class="callout callout-warning"><i class="fas fa-exclamation-triangle mr-1"></i> No graded sittings match these filters yet.</div>
    @else
        <div class="row">
            <div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-primary"><i class="fas fa-percentage"></i></span>
                <div class="info-box-content"><span class="info-box-text">@term('class') average</span><span class="info-box-number">{{ $summary['class_avg'] ?? '—' }}%</span></div></div></div>
            <div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-success"><i class="fas fa-trophy"></i></span>
                <div class="info-box-content"><span class="info-box-text">Best sitting avg</span><span class="info-box-number">{{ $summary['best'] ?? '—' }}%</span></div></div></div>
            <div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-info"><i class="fas fa-layer-group"></i></span>
                <div class="info-box-content"><span class="info-box-text">Sittings</span><span class="info-box-number">{{ $summary['sittings'] }}</span></div></div></div>
        </div>

        <div class="row">
            <div class="col-md-7">
                <div class="card"><div class="card-header"><h3 class="card-title">@term('class') average over time</h3></div>
                    <div class="card-body"><canvas id="trendChart" height="120"></canvas></div></div>
            </div>
            <div class="col-md-5">
                <div class="card"><div class="card-header"><h3 class="card-title">Average by subject</h3></div>
                    <div class="card-body"><canvas id="subjectChart" height="120"></canvas></div></div>
            </div>
        </div>

        @if($filters['student_id'] ?? false)
            <div class="card"><div class="card-header"><h3 class="card-title">Student progress</h3></div>
                <div class="card-body">
                    @if(empty($trend))
                        <p class="text-muted mb-0">No graded results for this student in the selected range.</p>
                    @else
                        <canvas id="studentChart" height="80"></canvas>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header"><h3 class="card-title">Per-sitting breakdown</h3></div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap mb-0">
                    <thead><tr>
                        <th>Date</th><th>Assessment</th><th>@term('subject')</th><th class="text-center">Graded</th>
                        <th class="text-center">Avg %</th><th class="text-center">High</th><th class="text-center">Low</th><th class="text-center">Pass %</th>
                    </tr></thead>
                    <tbody>
                        @foreach($sittings as $s)
                            <tr>
                                <td>{{ $s['date'] }}</td>
                                <td>{{ $s['assessment'] }} <span class="badge badge-light border">{{ $s['type'] }}</span></td>
                                <td>{{ $s['subject'] }}</td>
                                <td class="text-center">{{ $s['graded'] }}</td>
                                <td class="text-center"><strong>{{ $s['avg_pct'] ?? '—' }}</strong></td>
                                <td class="text-center">{{ $s['highest'] ?? '—' }}</td>
                                <td class="text-center">{{ $s['lowest'] ?? '—' }}</td>
                                <td class="text-center">{{ $s['pass_rate'] !== null ? $s['pass_rate'] . '%' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@stop

@if($hasClass && !empty($sittings))
@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const pctScale = { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } };

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{ label: '@term('class') avg %', data: @json($trendData), borderColor: '#007bff', backgroundColor: 'rgba(0,123,255,.1)', fill: true, tension: .3, spanGaps: true }]
            },
            options: { scales: pctScale, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('subjectChart'), {
            type: 'bar',
            data: {
                labels: @json($subjLabels),
                datasets: [{ label: 'Avg %', data: @json($subjData), backgroundColor: '#28a745' }]
            },
            options: { scales: pctScale, plugins: { legend: { display: false } } }
        });

        @if(($filters['student_id'] ?? false) && !empty($trend))
        new Chart(document.getElementById('studentChart'), {
            type: 'line',
            data: {
                labels: @json($stuLabels),
                datasets: [{ label: 'Score %', data: @json($stuData), borderColor: '#6f42c1', backgroundColor: 'rgba(111,66,193,.1)', fill: true, tension: .3, spanGaps: true }]
            },
            options: { scales: pctScale, plugins: { legend: { display: false } } }
        });
        @endif
    })();
</script>
@endpush
@endif
