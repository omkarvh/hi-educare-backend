@extends('adminlte::page')

@section('title', 'Sale ' . $sale->invoice_number)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'sales'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

@php $cur = config('school.currency_symbol', '₹'); @endphp

<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Invoice {{ $sale->invoice_number }}
            <span class="badge badge-{{ $sale->status === 'completed' ? 'success' : ($sale->status === 'refunded' ? 'danger' : 'warning') }} ml-2">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</span>
        </h3>
        <div>
            <a href="{{ route('school.inventory.sales.invoice', $sale) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-print mr-1"></i> Print Invoice</a>
            @if($sale->status === 'completed')
            <form action="{{ route('school.inventory.sales.refund', $sale) }}" method="POST" class="d-inline">
                @csrf @method('PUT')
                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Refund this sale? Stock will be restored.')"><i class="fas fa-undo mr-1"></i> Refund</button>
            </form>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <p class="mb-1"><strong>Buyer:</strong> {{ $sale->buyer_label }} <span class="badge badge-light">{{ ucfirst($sale->buyer_type) }}</span></p>
                <p class="mb-1"><strong>Date:</strong> {{ $sale->created_at->format('d M, Y h:i A') }}</p>
                <p class="mb-1"><strong>Recorded by:</strong> {{ $sale->createdBy->name ?? '—' }}</p>
            </div>
            <div class="col-md-6 text-md-right">
                <p class="mb-1"><strong>Billing:</strong>
                    @if($sale->isVendorOnBehalf())
                        On behalf of <strong>{{ $sale->vendor->name ?? '—' }}</strong>
                    @else School @endif
                </p>
                <p class="mb-1"><strong>Payment:</strong> {{ strtoupper($sale->payment_mode) }} {{ $sale->payment_reference ? '('.$sale->payment_reference.')' : '' }}</p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="bg-light">
                <tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Disc.</th><th class="text-right">{{ auth()->user()->school->inventory_tax_name ?? 'GST' }} %</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
                @foreach($sale->items as $line)
                <tr>
                    <td>{{ $line->item_name }}</td>
                    <td class="text-right">{{ $line->quantity }}</td>
                    <td class="text-right">{{ $cur }}{{ number_format((float) $line->unit_price, 2) }}</td>
                    <td class="text-right">{{ $cur }}{{ number_format((float) $line->discount, 2) }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format((float) $line->tax_rate, 2), '0'), '.') }}%</td>
                    <td class="text-right">{{ $cur }}{{ number_format((float) $line->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="text-right">Subtotal</td><td class="text-right">{{ $cur }}{{ number_format((float) $sale->total_amount, 2) }}</td></tr>
                <tr><td colspan="5" class="text-right">Discount</td><td class="text-right text-danger">−{{ $cur }}{{ number_format((float) $sale->discount_amount, 2) }}</td></tr>
                <tr><td colspan="5" class="text-right">Tax</td><td class="text-right">{{ $cur }}{{ number_format((float) $sale->tax_amount, 2) }}</td></tr>
                <tr class="font-weight-bold"><td colspan="5" class="text-right">Net Amount</td><td class="text-right text-success">{{ $cur }}{{ number_format((float) $sale->net_amount, 2) }}</td></tr>
            </tfoot>
        </table>

        @if($sale->notes)
        <p class="text-muted mb-0"><strong>Notes:</strong> {{ $sale->notes }}</p>
        @endif
    </div>
</div>
@stop
