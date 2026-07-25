@extends('adminlte::page')

@section('title', 'Manage Online Exams')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Manage Online Exams <small class="text-muted">{{ $showAll ? '— all sessions' : '— this session' }}</small></h3>
    </div>
    <div class="tpl-head-actions">
        @if($showAll)
            <a href="{{ route('school.online-exam.manage-exams.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.online-exam.manage-exams.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
        <a href="{{ route('school.online-exam.manage-exams.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Create New Exam</a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<table class="table tpl-table" id="exams-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Title</th>
            <th>@term('class') & @term('section')</th>
            <th>@term('subject')</th>
            <th>Start Time</th>
            <th>Duration</th>
            <th class="text-center">Status</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($exams as $exam)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="acc-name">{{ $exam->title }}</td>
            <td>{{ $exam->section->schoolClass->name }} ({{ $exam->section->name }})</td>
            <td>{{ $exam->subject->name }}</td>
            <td class="text-nowrap" data-order="{{ $exam->start_time->timestamp }}">{{ $exam->start_time->format('d M, Y h:i A') }}</td>
            <td class="text-nowrap">{{ $exam->duration_minutes }} mins</td>
            <td class="text-center">
                @php
                    $status = $exam->status; // Uses the accessor from the model
                    $chipClass = [
                        'upcoming' => 'is-amber',
                        'active' => 'is-blue',
                        'completed' => 'is-green',
                    ][$status] ?? 'is-muted';
                @endphp
                <span class="tpl-chip {{ $chipClass }}">{{ ucfirst($status) }}</span>
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.online-exam.manage-exams.results', $exam) }}" class="tpl-icon-btn" title="View Results">
                    <i class="fas fa-poll"></i>
                </a>
                <form action="{{ route('school.online-exam.manage-exams.destroy', $exam) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this exam? This action cannot be undone.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete Exam">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-laptop-code"></i></div>
                    <div class="tpl-empty-title">No online exams yet</div>
                    <div class="tpl-empty-sub">Create one to get started.</div>
                </div>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>
@stop

@section('css')
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    tplDataTable('#exams-table', {
        tplTitle: '<i class="fas fa-laptop-code"></i> Online Exams',
        tplView: { key: 'school-online-exams' },
        responsive: true,
        autoWidth: false,
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[4, 'desc']],
        language: { searchPlaceholder: 'Search exams…' }
    });
});
</script>
@endpush
