@extends('adminlte::page')
@section('title', 'Sales Register')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Sales Register &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-2"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-2"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-2">
                <label>Payment</label>
                <select name="payment_mode" class="form-control">
                    <option value="">All</option>
                    @foreach(['cash','card','upi','credit'] as $pm)<option value="{{ $pm }}" @selected(request('payment_mode') == $pm)>{{ ucfirst($pm) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2">
                <label>Buyer</label>
                <select name="buyer_type" class="form-control">
                    <option value="">All</option>
                    @foreach(['student','staff','walk_in'] as $bt)<option value="{{ $bt }}" @selected(request('buyer_type') == $bt)>{{ ucwords(str_replace('_',' ',$bt)) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    @foreach(['completed','refunded'] as $st)<option value="{{ $st }}" @selected(request('status') == $st)>{{ ucfirst($st) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} sale(s) &mdash; Net ₹{{ number_format($data['totalNet'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.sales-register.pdf', 'excel' => 'school.inventory.reports.sales-register.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Invoice</th><th>Date</th><th>Buyer</th><th>Payment</th><th class="text-right">Gross</th><th class="text-right">Disc</th><th class="text-right">Tax</th><th class="text-right">Net</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ $r->invoice_number }}</td>
                        <td>{{ optional($r->created_at)->format('d M Y') }}</td>
                        <td>{{ $r->buyer_label }}</td>
                        <td>{{ ucfirst($r->payment_mode) }}</td>
                        <td class="text-right">₹{{ number_format($r->total_amount, 2) }}</td>
                        <td class="text-right">₹{{ number_format($r->discount_amount, 2) }}</td>
                        <td class="text-right">₹{{ number_format($r->tax_amount, 2) }}</td>
                        <td class="text-right">₹{{ number_format($r->net_amount, 2) }}</td>
                        <td>@if($r->status === 'refunded')<span class="badge badge-danger">Refunded</span>@else<span class="badge badge-success">Completed</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No sales in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="4" class="text-right">Total</td><td class="text-right">₹{{ number_format($data['totalGross'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalDisc'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalTax'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalNet'], 2) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
