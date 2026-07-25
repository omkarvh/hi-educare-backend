@extends('adminlte::page')

@section('title', 'Expense Heads')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'expense-heads'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.accounts.expense-heads.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Head
    </a>
</div>

<table id="expense-heads-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Description</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($expenseHeads as $head)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="acc-name">{{ $head->name }}</td>
            <td>{{ $head->description ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.accounts.expense-heads.edit', $head) }}" class="tpl-icon-btn" title="Edit head">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.accounts.expense-heads.destroy', $head) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this expense head?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete head">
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
    .acc-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#expense-heads-table', {
        tplTitle: '<i class="fas fa-tags"></i> All Expense Heads',
        tplView: { key: 'school-accounts-expense-heads' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search heads…' }
    });
});
</script>
@stop
