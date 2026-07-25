@extends('adminlte::page')

@section('title', 'Income Records')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'income'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.accounts.incomes.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Income
    </a>
</div>

<table id="incomes-table" class="table tpl-table" style="width:100%">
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
    @foreach($incomes as $income)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="acc-name">{{ $income->name }}</td>
            <td>
                @if($income->incomeHead)
                    <span class="tpl-chip is-indigo">{{ $income->incomeHead->name }}</span>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td class="text-nowrap text-muted" data-order="{{ \Carbon\Carbon::parse($income->date)->timestamp }}">
                {{ \Carbon\Carbon::parse($income->date)->format('d M, Y') }}
            </td>
            <td class="text-right text-nowrap acc-amount">
                {{ Auth::user()->school->currency_symbol }} {{ number_format($income->amount, 2) }}
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.accounts.incomes.edit', $income) }}" class="tpl-icon-btn" title="Edit income">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.accounts.incomes.destroy', $income) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this income record?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete income">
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
    tplDataTable('#incomes-table', {
        tplTitle: '<i class="fas fa-arrow-down"></i> All Income Records',
        tplView: { key: 'school-accounts-incomes' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[3, 'desc']],
        language: { searchPlaceholder: 'Search income…' }
    });
});
</script>
@stop
