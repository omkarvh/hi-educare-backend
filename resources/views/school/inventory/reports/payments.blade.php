@extends('adminlte::page')
@section('title', 'Supplier Payment Register')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Supplier Payments &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-2"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-2"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Mode</label>
                <select name="payment_mode" class="form-control">
                    <option value="">All</option>
                    @foreach($modes as $m)<option value="{{ $m }}" @selected(request('payment_mode') == $m)>{{ ucwords(str_replace('_',' ',$m)) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} payment(s) &mdash; Total ₹{{ number_format($data['total'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.payments.pdf', 'excel' => 'school.inventory.reports.payments.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Date</th><th>Supplier</th><th>PO Number</th><th class="text-right">Amount</th><th>Mode</th><th>Reference</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ optional($r->payment_date)->format('d M Y') }}</td>
                        <td>{{ $r->supplier->name ?? '—' }}</td>
                        <td>{{ $r->purchaseOrder->po_number ?? '—' }}</td>
                        <td class="text-right">₹{{ number_format($r->amount, 2) }}</td>
                        <td>{{ ucwords(str_replace('_',' ',$r->payment_mode)) }}</td>
                        <td>{{ $r->reference_number ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No payments in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="3" class="text-right">Total</td><td class="text-right">₹{{ number_format($data['total'], 2) }}</td><td colspan="2"></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
