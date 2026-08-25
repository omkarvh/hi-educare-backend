@extends('adminlte::page')
@section('title', 'Grading Queue')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <h3 class="mb-0">Grading Queue — {{ $exam->title }}</h3>
    <a href="{{ route('school.online-exam.manage-exams.results', $exam) }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left mr-1"></i> Back to results
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">Attempts waiting on a human</h3>
    </div>
    <div class="card-body p-0">
        @if($pending->isEmpty())
            <div class="p-4 text-center text-muted">
                <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                <div>Nothing to grade — every subjective answer on this paper has been marked.</div>
            </div>
        @else
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Admission No</th>
                        <th class="text-center">Answers to grade</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pending as $row)
                        <tr>
                            <td>{{ $row['attempt']->student->full_name ?? '—' }}</td>
                            <td>{{ $row['attempt']->student->admission_no ?? '—' }}</td>
                            <td class="text-center"><span class="badge badge-warning">{{ $row['pending'] }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('school.online-exam.manage-exams.review-attempt', $row['attempt']) }}"
                                   class="btn btn-xs btn-primary">
                                    <i class="fas fa-pen mr-1"></i> Grade
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@stop
