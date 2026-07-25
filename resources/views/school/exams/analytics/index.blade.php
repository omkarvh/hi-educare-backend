@extends('adminlte::page')

@section('title', 'Result Analytics')

@section('content_header')
    <h3 class="mb-0"><i class="fas fa-chart-pie text-success"></i> Result Analytics</h3>
@stop

@section('content')
<div class="card card-success card-outline">
    <div class="card-body">
        <form method="GET" action="{{ route('school.exam-analytics.index') }}">
            <div class="row">
                <div class="col-md-3 form-group">
                    <label>Exam <span class="text-danger">*</span></label>
                    <select name="exam_id" class="form-control select2" required onchange="this.form.submit()">
                        <option value="">Select Exam</option>
                        @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" {{ $selectedExamId == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label>@term('class') <span class="text-danger">*</span></label>
                    <select name="class_id" id="class_id" class="form-control select2" required onchange="getSections()">
                        <option value="">Select @term('class')</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label>@term('section')</label>
                    <select name="section_id" id="section_id" class="form-control">
                        <option value="">All sections</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label>Rank by</label>
                    <select name="rank_by" class="form-control">
                        <option value="total" {{ $rankBy === 'total' ? 'selected' : '' }}>Total marks</option>
                        <option value="weighted" {{ $rankBy === 'weighted' ? 'selected' : '' }}>Percentage</option>
                    </select>
                </div>
                <div class="col-md-2 form-group align-self-end">
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search"></i> Analyse</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if($data)
    @php($s = $data['summary'])
    @if($s['total'] === 0)
        <div class="alert alert-warning"><i class="fas fa-info-circle"></i> No result snapshots found for this selection. Publish the report card or use <strong>Recompute</strong> on the Result Settings page to freeze snapshots.</div>
    @else
    {{-- Summary cards --}}
    <div class="row">
        <div class="col-md-3 col-6"><div class="small-box bg-info"><div class="inner"><h3>{{ $s['pass_pct'] }}%</h3><p>Pass Rate</p></div><div class="icon"><i class="fas fa-percent"></i></div></div></div>
        <div class="col-md-3 col-6"><div class="small-box bg-success"><div class="inner"><h3>{{ $s['appeared'] }}</h3><p>Appeared ({{ $s['absent'] }} absent)</p></div><div class="icon"><i class="fas fa-user-check"></i></div></div></div>
        <div class="col-md-3 col-6"><div class="small-box bg-primary"><div class="inner"><h3>{{ $s['highest_pct'] }}%</h3><p>Highest</p></div><div class="icon"><i class="fas fa-trophy"></i></div></div></div>
        <div class="col-md-3 col-6"><div class="small-box bg-secondary"><div class="inner"><h3>{{ $s['average_pct'] }}%</h3><p>Average (Low {{ $s['lowest_pct'] }}%)</p></div><div class="icon"><i class="fas fa-chart-line"></i></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card"><div class="card-header"><h3 class="card-title">Division Distribution</h3></div>
                <div class="card-body"><canvas id="divisionChart" height="200"></canvas></div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card"><div class="card-header"><h3 class="card-title">@term('subject') Averages (%)</h3></div>
                <div class="card-body"><canvas id="subjectChart" height="200"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card card-warning card-outline">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-medal"></i> Merit List (Top {{ count($data['merit']) }})</h3>
                    <form method="POST" action="{{ route('school.exam-analytics.merit-pdf') }}" target="_blank">
                        @csrf
                        <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
                        <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                        <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
                        <input type="hidden" name="rank_by" value="{{ $rankBy }}">
                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf"></i> PDF</button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>#</th><th>Student</th><th class="text-right">%</th><th>Grade</th></tr></thead>
                        <tbody>
                        @forelse($data['merit'] as $m)
                            <tr><td><span class="badge badge-warning">{{ $m['rank'] }}</span></td>
                                <td>{{ $m['student']['name'] }} <small class="text-muted">({{ $m['student']['roll_no'] }})</small></td>
                                <td class="text-right">{{ $m['percentage'] }}</td><td>{{ $m['grade'] }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">No ranked students.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">All Students ({{ count($data['rows']) }})</h3></div>
                <div class="card-body table-responsive p-0" style="max-height:480px;">
                    <table class="table table-sm table-striped">
                        <thead><tr><th>Rank</th><th>Student</th><th class="text-right">Total</th><th class="text-right">%</th><th>Grade</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($data['rows'] as $r)
                            <tr>
                                <td>{{ $r['rank'] ?? '—' }}</td>
                                <td>{{ $r['student']['name'] }} <small class="text-muted">({{ $r['student']['roll_no'] }})</small></td>
                                <td class="text-right">{{ $r['total_obtained'] }}/{{ $r['total_max'] }}</td>
                                <td class="text-right">{{ $r['percentage'] }}</td>
                                <td>{{ $r['grade'] }}</td>
                                <td>
                                    @php($badge = ['pass'=>'success','compartment'=>'warning','fail'=>'danger','absent'=>'secondary','withheld'=>'dark'][$r['status']] ?? 'light')
                                    <span class="badge badge-{{ $badge }}">{{ ucfirst($r['status']) }}</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
@else
    <div class="alert alert-light border"><i class="fas fa-arrow-up"></i> Select an exam and class to view analytics.</div>
@endif
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    function getSections() {
        var classId = document.getElementById('class_id').value;
        var sel = document.getElementById('section_id');
        if (!classId) { sel.innerHTML = '<option value="">All sections</option>'; return; }
        fetch('/school/get-sections/' + classId)
            .then(r => r.json())
            .then(data => {
                sel.innerHTML = '<option value="">All sections</option>';
                data.forEach(function (x) { sel.innerHTML += '<option value="' + x.id + '">' + x.name + '</option>'; });
            });
    }

    @if($data && $data['summary']['total'] > 0)
    (function () {
        var spread = @json($data['division_spread']);
        new Chart(document.getElementById('divisionChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(spread),
                datasets: [{ data: Object.values(spread), backgroundColor: ['#28a745','#17a2b8','#ffc107','#dc3545'] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        var subjects = @json($data['subject_averages']);
        new Chart(document.getElementById('subjectChart'), {
            type: 'bar',
            data: {
                labels: subjects.map(s => s.subject),
                datasets: [{ label: 'Average %', data: subjects.map(s => s.average_pct), backgroundColor: '#059669' }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    })();
    @endif
</script>
@stop
