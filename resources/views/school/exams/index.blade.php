@extends('adminlte::page')

@section('title', 'Manage Exams')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@push('css')
<style>
    /* Shrink the Actions column to its buttons so the leftover table width
       goes to the data columns instead of leaving a gap after the buttons. */
    #exams-table th:last-child,
    #exams-table td:last-child { width: 1%; white-space: nowrap; }
</style>
@endpush

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <h3 class="mb-0">Manage Exams</h3>
    {{-- Action buttons stay colour-coded on purpose (yellow = admit cards,
         green = analytics) so the toolbar reads at a glance; only the primary
         "Add New Exam" CTA uses the tpl brand colour. --}}
    <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
        @if($showAll)
            <a href="{{ route('school.exams.index') }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.exams.index', ['session' => 'all']) }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
        <a href="{{ route('school.admit-cards.index') }}" class="btn btn-sm btn-warning"><i class="fas fa-id-card mr-1"></i> Print Admit Cards</a>
        @can('exam.marksheet.generate')
        <a href="{{ route('school.exam-analytics.index') }}" class="btn btn-sm btn-success"><i class="fas fa-chart-pie mr-1"></i> Result Analytics</a>
        @endcan
        <a href="{{ route('school.exams.create') }}" class="btn btn-sm tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add New Exam</a>
    </div>
</div>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('error') }}
        </div>
    @endif

    {{-- tplDataTable() wraps this table in a .tpl-dt-card and applies the
         .tpl-table skin (indigo header) — no manual card/teal header needed. --}}
    <table id="exams-table" class="table w-100">
        <thead>
            <tr>
                <th>Exam Name</th>
                <th>Session</th>
                <th>Applies To</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        @foreach($exams as $exam)
            <tr>
                <td>{{ $exam->name }}</td>
                <td>{{ $exam->academicSession->name }}</td>
                {{-- No scope rows = every class. Spell that out rather than showing
                     "0 classes", which would read as "nobody sits this exam". --}}
                <td>
                    @if($exam->appliesToAllClasses())
                        <span class="badge badge-secondary">All @terms('class', lower: true)</span>
                    @else
                        <span class="badge badge-info" title="{{ $exam->classes->pluck('name')->implode(', ') }}">
                            {{ $exam->classes->count() }} {{ $exam->classes->count() === 1 ? term('class', lower: true) : terms('class', lower: true) }}
                        </span>
                    @endif
                </td>
                <td>{{ \Carbon\Carbon::parse($exam->start_date)->format('d M, Y') }}</td>
                <td>{{ \Carbon\Carbon::parse($exam->end_date)->format('d M, Y') }}</td>
                <td class="text-nowrap">
                    @can('exam.datesheet.manage')
                    <a href="{{ route('school.datesheets.show', $exam->id) }}" class="btn btn-xs btn-primary" title="Build & publish the datesheet"><i class="fas fa-calendar-alt"></i> Datesheet</a>
                    @endcan
                    <a href="{{ route('school.admit-cards.index', ['exam_id' => $exam->id]) }}" class="btn btn-xs btn-warning" title="Print Admit Cards"><i class="fas fa-id-card"></i> Admit Cards</a>
                    @can('exam.admit_card.manage')
                    <a href="{{ route('school.exams.admit-card-settings.edit', $exam->id) }}" class="btn btn-xs btn-secondary" title="Admit Card Release & Lock Settings"><i class="fas fa-cog"></i> Card Settings</a>
                    @endcan
                    @can('exam.result.publish')
                    <a href="{{ route('school.exams.result-settings.edit', $exam->id) }}" class="btn btn-xs btn-success" title="Result Release & Restriction Settings"><i class="fas fa-poll"></i> Result Settings</a>
                    @endcan
                    <a href="{{ route('school.exams.edit', $exam->id) }}" class="btn btn-xs btn-info"><i class="fas fa-edit"></i> Edit</a>
                    <form action="{{ route('school.exams.destroy', $exam->id) }}" method="POST" class="d-inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Shared TPL DataTables initializer (tpl-datatable.js): tpl-card wrapper,
    // indigo table skin, standard toolbar/export chrome and mobile card view.
    tplDataTable('#exams-table', {
        tplTitle: '<i class="fas fa-list-alt"></i> {{ $showAll ? "Exams — all sessions" : "Exams — this session" }}',
        order: [[0, 'asc']]
    });
});
</script>
@stop
