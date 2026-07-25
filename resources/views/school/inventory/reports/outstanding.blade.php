@extends('adminlte::page')
@section('title', 'Supplier Outstanding')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Supplier Outstanding / Payables &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-4">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <div class="custom-control custom-checkbox mt-4">
                    <input type="checkbox" class="custom-control-input" id="with_balance" name="with_balance" value="1" @checked(request('with_balance'))>
                    <label class="custom-control-label" for="with_balance">Only with balance due</label>
                </div>
            </div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Balance Due: <strong class="text-danger">₹{{ number_format($data['totalBalance'], 2) }}</strong> (Billed ₹{{ number_format($data['totalValue'], 2) }} / Paid ₹{{ number_format($data['totalPaid'], 2) }})</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.outstanding.pdf', 'excel' => 'school.inventory.reports.outstanding.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Supplier / PO</th><th class="text-right">PO Total</th><th class="text-right">Paid</th><th class="text-right">Balance Due</th></tr></thead>
            <tbody>
                @forelse($data['bySupplier'] as $supplier => $g)
                    <tr class="bg-light"><td><strong>{{ $supplier }}</strong></td><td class="text-right"><strong>₹{{ number_format($g['total'], 2) }}</strong></td><td class="text-right"><strong>₹{{ number_format($g['paid'], 2) }}</strong></td><td class="text-right"><strong>₹{{ number_format($g['balance'], 2) }}</strong></td></tr>
                    @foreach($g['rows'] as $r)
                        <tr>
                            <td class="pl-4 text-muted">{{ $r['po']->po_number }}</td>
                            <td class="text-right">₹{{ number_format($r['total'], 2) }}</td>
                            <td class="text-right">₹{{ number_format($r['paid'], 2) }}</td>
                            <td class="text-right {{ $r['balance'] > 0 ? 'text-danger' : '' }}">₹{{ number_format($r['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No outstanding purchase orders.</td></tr>
                @endforelse
            </tbody>
            @if($data['bySupplier']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td class="text-right">Grand Total</td><td class="text-right">₹{{ number_format($data['totalValue'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalPaid'], 2) }}</td><td class="text-right text-danger">₹{{ number_format($data['totalBalance'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
