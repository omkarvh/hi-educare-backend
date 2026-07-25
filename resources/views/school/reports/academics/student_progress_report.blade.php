@extends('adminlte::page')
@section('title', 'Student Progress Report')
@section('plugins.Select2', true)
@section('plugins.Chartjs', true)

@section('content_header')
 <x-reports.quick-menu />
    <h3>Student Progress Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.academics.student-progress-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                     <x-adminlte-select name="academic_session_id" label="Academic Session">
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}" {{ request('academic_session_id', $current_session->id ?? '') == $session->id ? 'selected' : '' }}>
                                {{ $session->name }}
                            </option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                 <div class="col-md-6">
                    <div class="form-group">
                        <label for="student_id">Search Student</label>
                        <select name="student_id" id="student_id" class="form-control" required>
                            @if($selectedStudent)
                                <option value="{{ $selectedStudent->id }}" selected>
                                    {{ $selectedStudent->fullName }} ({{$selectedStudent->admission_no}})
                                </option>
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Progress Report for {{ $reportData['student']->fullName }} (Session: {{ $reportData['session']->name }})</h3>
        <form action="{{ route('school.reports.academics.export.student-progress-report') }}" method="POST">
            @csrf
            <input type="hidden" name="academic_session_id" value="{{ request('academic_session_id') }}">
            <input type="hidden" name="student_id" value="{{ request('student_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h4>Performance Table</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th class="text-right">Marks Obtained</th>
                            <th class="text-right">Maximum Marks</th>
                            <th class="text-right">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reportData['progress'] as $item)
                        <tr>
                            <td>{{ $item->exam_name }}</td>
                            <td class="text-right">{{ $item->total_obtained }}</td>
                            <td class="text-right">{{ $item->total_max }}</td>
                            <td class="text-right font-weight-bold">{{ $item->percentage }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="col-md-6">
                <h4>Performance Chart</h4>
                <canvas id="progressChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    // Student search
    $('#student_id').select2({
        ajax: {
            url: '{{ route("school.select2.search.students") }}',
            dataType: 'json',
            delay: 250,
            data: function (params) { return { term: params.term }; },
            processResults: function (data) { return { results: data.results }; }
        },
        minimumInputLength: 1,
        placeholder: 'Search by Name or Admission No.'
    });

    // Chart.js
    @if(isset($reportData))
    var ctx = document.getElementById('progressChart').getContext('2d');
    var progressChart = new Chart(ctx, {
        type: 'bar', // or 'line'
        data: {
            labels: @json($reportData['chartData']['labels']),
            datasets: [{
                label: 'Percentage',
                data: @json($reportData['chartData']['data']),
                backgroundColor: 'rgba(54, 162, 235, 0.5)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            }
        }
    });
    @endif
</script>
@endpush