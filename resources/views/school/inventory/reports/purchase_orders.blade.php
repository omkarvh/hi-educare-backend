@extends('adminlte::page')
@section('title', 'Purchase Order Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Purchase Orders &mdash; Filters</h3></div>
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
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    @foreach($statuses as $st)<option value="{{ $st }}" @selected(request('status') == $st)>{{ ucwords(str_replace('_',' ',$st)) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} PO(s) &mdash; Total ₹{{ number_format($data['totalValue'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.purchase-orders.pdf', 'excel' => 'school.inventory.reports.purchase-orders.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>PO Number</th><th>Supplier</th><th>Order Date</th><th>Expected</th><th>Status</th><th class="text-right">Ordered</th><th class="text-right">Received</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ $r->po_number }}</td>
                        <td>{{ $r->supplier->name ?? '—' }}</td>
                        <td>{{ optional($r->order_date)->format('d M Y') }}</td>
                        <td>{{ optional($r->expected_delivery_date)->format('d M Y') ?? '—' }}</td>
                        <td><span class="badge badge-secondary">{{ ucwords(str_replace('_',' ',$r->status)) }}</span></td>
                        <td class="text-right">{{ $r->items->sum('quantity_ordered') }}</td>
                        <td class="text-right">{{ $r->items->sum('quantity_received') }}</td>
                        <td class="text-right">₹{{ number_format($r->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No purchase orders in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="7" class="text-right">Total</td><td class="text-right">₹{{ number_format($data['totalValue'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
