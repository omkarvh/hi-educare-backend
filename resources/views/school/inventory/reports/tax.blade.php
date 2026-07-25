@extends('adminlte::page')
@section('title', 'Tax (GST) Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Tax (GST) Report &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-3"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Tax collected: <strong>₹{{ number_format($data['totalTax'], 2) }}</strong> on ₹{{ number_format($data['taxableBase'], 2) }} taxable value</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.tax.pdf', 'excel' => 'school.inventory.reports.tax.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Invoice</th><th>Date</th><th>Buyer</th><th class="text-right">Taxable Value</th><th class="text-right">Tax</th><th class="text-right">Net</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ $r->invoice_number }}</td>
                        <td>{{ optional($r->created_at)->format('d M Y') }}</td>
                        <td>{{ $r->buyer_label }}</td>
                        <td class="text-right">₹{{ number_format($r->net_amount - $r->tax_amount, 2) }}</td>
                        <td class="text-right">₹{{ number_format($r->tax_amount, 2) }}</td>
                        <td class="text-right">₹{{ number_format($r->net_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No taxed sales in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="3" class="text-right">Total</td><td class="text-right">₹{{ number_format($data['taxableBase'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalTax'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalNet'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
