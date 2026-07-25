@extends('adminlte::page')

@section('title', 'Manage Grades')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.exams.partials.header', ['activeTab' => 'grades'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.grades.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Grade
    </a>
</div>

<table id="grades-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Grade Name</th>
            <th>Percentage Range</th>
            <th>Description</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($grades as $grade)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td><span class="tpl-chip is-indigo gr-name">{{ $grade->name }}</span></td>
            {{-- data-order keeps sorting numeric on the lower bound, not on the formatted string. --}}
            <td data-order="{{ $grade->min_percentage }}" class="text-nowrap">
                <span class="gr-range">{{ rtrim(rtrim(number_format($grade->min_percentage, 2), '0'), '.') }}%</span>
                <i class="fas fa-arrow-right gr-arrow"></i>
                <span class="gr-range">{{ rtrim(rtrim(number_format($grade->max_percentage, 2), '0'), '.') }}%</span>
            </td>
            <td>{{ $grade->description ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.grades.edit', $grade) }}" class="tpl-icon-btn" title="Edit grade">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.grades.destroy', $grade) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this grade?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete grade">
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
    .gr-name { font-weight: 700; }
    .gr-range { font-weight: 600; color: var(--tpl-text); }
    .gr-arrow { font-size: 0.7rem; color: var(--tpl-text-muted); margin: 0 4px; }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#grades-table', {
        tplTitle: '<i class="fas fa-award"></i> All Grades',
        tplView: { key: 'school-exam-grades' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[2, 'desc']],
        language: { searchPlaceholder: 'Search grades…' }
    });
});
</script>
@stop
