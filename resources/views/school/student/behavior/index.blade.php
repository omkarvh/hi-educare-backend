@extends('adminlte::page')

@section('title', 'Student Behavior Records')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Student Behavior Records</h3>
        <small class="text-muted">Log positive &amp; negative behavior notes for students</small>
    </div>
    <a href="{{ route('school.student-behavior.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Record
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<table id="records-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Student</th>
            <th>@term('class')</th>
            <th>Title</th>
            <th>Type</th>
            <th>Date</th>
            <th>Reported By</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($records as $record)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="bh-name">{{ $record->student->full_name }}</td>
            <td>{{ $record->student->currentSession->schoolClass->name ?? 'N/A' }} ({{ $record->student->currentSession->section->name ?? 'N/A' }})</td>
            <td>{{ $record->title }}</td>
            <td>
                @if($record->type == 'positive')
                    <span class="tpl-chip is-green">Positive</span>
                @else
                    <span class="tpl-chip is-red">Negative</span>
                @endif
            </td>
            <td data-order="{{ $record->record_date->timestamp }}">{{ $record->record_date->format('d M, Y') }}</td>
            <td>{{ $record->staff->user->name }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.student-behavior.edit', $record) }}" class="tpl-icon-btn" title="Edit record">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.student-behavior.destroy', $record) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this record?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete record">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@stop

@section('css')
<style>
    .bh-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#records-table', {
        tplTitle: '<i class="fas fa-clipboard-list"></i> All Behavior Records',
        tplView: { key: 'school-behavior-records' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[5, 'desc']],
        language: { searchPlaceholder: 'Search records…' }
    });
});
</script>
@stop
