@extends('adminlte::page')
@section('title', 'Vendor Collections Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Vendor Collections &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-3"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Vendor</label>
                <select name="vendor_id" class="form-control">
                    <option value="">All Vendors</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('vendor_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Collected on vendors' behalf: <strong>₹{{ number_format($data['total'], 2) }}</strong></h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.vendor-collections.pdf', 'excel' => 'school.inventory.reports.vendor-collections.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Vendor</th><th class="text-right">Sales Count</th><th class="text-right">Amount Collected</th></tr></thead>
            <tbody>
                @forelse($data['byVendor'] as $vendor => $v)
                    <tr><td>{{ $vendor }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">₹{{ number_format($v['amount'], 2) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No vendor-on-behalf sales in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['byVendor']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td class="text-right">Total</td><td></td><td class="text-right">₹{{ number_format($data['total'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
