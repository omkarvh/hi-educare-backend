@extends('adminlte::page')

@section('title', 'Expense Records')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'expense'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.accounts.expenses.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Expense
    </a>
</div>

<table id="expenses-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Head</th>
            <th>Date</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($expenses as $expense)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="acc-name">{{ $expense->name }}</td>
            <td>
                @if($expense->expenseHead)
                    <span class="tpl-chip is-amber">{{ $expense->expenseHead->name }}</span>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td class="text-nowrap text-muted" data-order="{{ \Carbon\Carbon::parse($expense->date)->timestamp }}">
                {{ \Carbon\Carbon::parse($expense->date)->format('d M, Y') }}
            </td>
            <td class="text-right text-nowrap acc-amount">
                {{ Auth::user()->school->currency_symbol }} {{ number_format($expense->amount, 2) }}
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.accounts.expenses.edit', $expense) }}" class="tpl-icon-btn" title="Edit expense">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.accounts.expenses.destroy', $expense) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this expense record?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete expense">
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
    .acc-amount { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#expenses-table', {
        tplTitle: '<i class="fas fa-arrow-up"></i> All Expense Records',
        tplView: { key: 'school-accounts-expenses' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[3, 'desc']],
        language: { searchPlaceholder: 'Search expense…' }
    });
});
</script>
@stop
