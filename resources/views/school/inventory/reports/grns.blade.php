@extends('adminlte::page')
@section('title', 'Goods Received Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Goods Received (GRN) &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-3"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} GRN(s)</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.grns.pdf', 'excel' => 'school.inventory.reports.grns.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>GRN Number</th><th>PO Number</th><th>Supplier</th><th>Received Date</th><th class="text-right">Received</th><th class="text-right">Rejected</th><th>Received By</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ $r->grn_number }}</td>
                        <td>{{ $r->purchaseOrder->po_number ?? '—' }}</td>
                        <td>{{ $r->purchaseOrder->supplier->name ?? '—' }}</td>
                        <td>{{ optional($r->received_date)->format('d M Y') }}</td>
                        <td class="text-right">{{ $r->items->sum('quantity_received') }}</td>
                        <td class="text-right">{{ $r->items->sum('quantity_rejected') }}</td>
                        <td>{{ $r->receivedBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No goods receipts in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@stop
