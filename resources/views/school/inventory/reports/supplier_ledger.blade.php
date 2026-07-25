@extends('adminlte::page')
@section('title', 'Supplier Ledger')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Supplier Ledger &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="form-group col-md-4">
                <label>Supplier <span class="text-danger">*</span></label>
                <select name="supplier_id" class="form-control" required>
                    <option value="">Select supplier…</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-3"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-2"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['supplier']->name }} &mdash; Closing Payable: <strong class="text-danger">₹{{ number_format($data['closing'], 2) }}</strong></h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.supplier-ledger.pdf', 'excel' => 'school.inventory.reports.supplier-ledger.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Date</th><th>Particulars</th><th>Reference</th><th class="text-right">Debit (Paid)</th><th class="text-right">Credit (Billed)</th><th class="text-right">Balance</th></tr></thead>
            <tbody>
                @forelse($data['entries'] as $e)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($e['at'])->format('d M Y') }}</td>
                        <td>{{ $e['type'] }}</td>
                        <td>{{ $e['ref'] ?: '—' }}</td>
                        <td class="text-right">{{ $e['debit'] ? '₹' . number_format($e['debit'], 2) : '' }}</td>
                        <td class="text-right">{{ $e['credit'] ? '₹' . number_format($e['credit'], 2) : '' }}</td>
                        <td class="text-right font-weight-bold">₹{{ number_format($e['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No ledger entries in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['entries']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="3" class="text-right">Totals</td><td class="text-right">₹{{ number_format($data['totalDebit'], 2) }}</td><td class="text-right">₹{{ number_format($data['totalCredit'], 2) }}</td><td class="text-right text-danger">₹{{ number_format($data['closing'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
