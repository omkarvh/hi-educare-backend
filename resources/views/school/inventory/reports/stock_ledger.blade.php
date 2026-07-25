@extends('adminlte::page')
@section('title', 'Stock Ledger')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Stock Ledger &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="form-group col-md-4">
                <label>Item <span class="text-danger">*</span></label>
                <select name="item_id" class="form-control" required>
                    <option value="">Select item…</option>
                    @foreach($items as $i)
                        <option value="{{ $i->id }}" @selected(request('item_id') == $i->id)>{{ $i->name }}{{ $i->sku ? ' (' . $i->sku . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>From</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>
            <div class="form-group col-md-3">
                <label>To</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>
            <div class="form-group col-md-2">
                <button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
            </div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['item']->name }} &mdash; current stock: {{ $data['item']->stock_quantity }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.stock-ledger.pdf', 'excel' => 'school.inventory.reports.stock-ledger.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-right">In</th><th class="text-right">Out</th><th class="text-right">Balance</th></tr>
            </thead>
            <tbody>
                @forelse($data['movements'] as $m)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($m['at'])->format('d M Y') }}</td>
                        <td>{{ $m['type'] }}</td>
                        <td>{{ $m['ref'] ?: '—' }}</td>
                        <td class="text-right text-success">{{ $m['in'] ?: '' }}</td>
                        <td class="text-right text-danger">{{ $m['out'] ?: '' }}</td>
                        <td class="text-right font-weight-bold">{{ $m['balance'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No movements in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['movements']->isNotEmpty())
            <tfoot class="font-weight-bold">
                <tr><td colspan="3" class="text-right">Totals</td><td class="text-right text-success">{{ $data['totalIn'] }}</td><td class="text-right text-danger">{{ $data['totalOut'] }}</td><td></td></tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
