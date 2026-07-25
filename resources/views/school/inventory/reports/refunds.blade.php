@extends('adminlte::page')
@section('title', 'Refunds Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Refunds &mdash; Filters</h3></div>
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
        <h3 class="card-title">{{ $data['rows']->count() }} refund(s) &mdash; Total ₹{{ number_format($data['total'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.refunds.pdf', 'excel' => 'school.inventory.reports.refunds.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Invoice</th><th>Refunded On</th><th>Buyer</th><th class="text-right">Amount</th><th>Notes</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ $r->invoice_number }}</td>
                        <td>{{ optional($r->updated_at)->format('d M Y') }}</td>
                        <td>{{ $r->buyer_label }}</td>
                        <td class="text-right text-danger">₹{{ number_format($r->net_amount, 2) }}</td>
                        <td>{{ $r->notes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No refunds in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="3" class="text-right">Total</td><td class="text-right text-danger">₹{{ number_format($data['total'], 2) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
