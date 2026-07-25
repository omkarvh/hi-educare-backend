@extends('adminlte::page')

@section('title', 'Student Categories')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Student Categories</h3>
        <small class="text-muted">Tag students by category (e.g. General, OBC, SC/ST)</small>
    </div>
    <a href="{{ route('school.student-categories.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Category
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<table id="categories-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($categories as $category)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="cat-name">{{ $category->name }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.student-categories.edit', $category->id) }}" class="tpl-icon-btn" title="Edit category">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.student-categories.destroy', $category->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this category?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete category">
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
    .cat-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#categories-table', {
        tplTitle: '<i class="fas fa-tags"></i> All Categories',
        tplView: { key: 'school-student-categories' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search categories…' }
    });
});
</script>
@stop
