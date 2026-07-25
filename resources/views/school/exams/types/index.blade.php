@extends('adminlte::page')

@section('title', 'Manage Exam Types')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.exams.partials.header', ['activeTab' => 'exam-types'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.exam-types.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Exam Type
    </a>
</div>

<table id="exam-types-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Abbreviation</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($examTypes as $type)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="et-name">{{ $type->name }}</td>
            <td>
                @if($type->abbreviation)
                    <span class="tpl-chip is-indigo">{{ $type->abbreviation }}</span>
                @else
                    &mdash;
                @endif
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.exam-types.edit', $type) }}" class="tpl-icon-btn" title="Edit exam type">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.exam-types.destroy', $type) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this exam type?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete exam type">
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
    .et-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#exam-types-table', {
        tplTitle: '<i class="fas fa-tags"></i> All Exam Types',
        tplView: { key: 'school-exam-types' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search exam types…' }
    });
});
</script>
@stop
