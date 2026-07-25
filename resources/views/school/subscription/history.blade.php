@extends('adminlte::page')

@section('title', 'Payment History')

@section('plugins.Datatables', true)

@section('content_header')
<h1>Payment History</h1>
@stop

@section('content')
<table id="paymentsTable" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Order ID</th>
            <th>Plan</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Transaction ID</th>
            <th>Proof</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($orders as $order)
        @php
        $currencySymbol = $currencyMap[$order->currency] ?? $order->currency;
        if (!$currencySymbol) {
        $currencySymbol = $platformCurrencySymbol;
        }
        @endphp
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>#{{ $order->provider_order_id ?? $order->id }}</td>
            <td>{{ $order->plan->name ?? 'N/A' }}</td>
            <td data-order="{{ $order->amount }}">{{ $currencySymbol }}{{ number_format($order->amount, 2) }}</td>
            <td>
                <span class="tpl-chip is-blue">{{ $order->gateway_name ?? 'Online' }}</span>
            </td>
            <td>{{ $order->provider_payment_id ?? $order->razorpay_payment_id ?? '-' }}</td>
            <td>
                @if(isset($order->payload['proof_file']))
                <a href="{{ \App\Support\Media::url($order->payload['proof_file']) }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-paperclip mr-1"></i> View
                </a>
                @else
                <span class="text-muted">-</span>
                @endif
            </td>
            <td>
                @if($order->status == 'paid')
                <span class="tpl-chip is-green">Paid</span>
                @elseif($order->status == 'pending')
                <span class="tpl-chip is-amber">Pending Payment</span>
                @elseif($order->status == 'pending_verification')
                <span class="tpl-chip is-blue">Verification Pending</span>
                @else
                <span class="tpl-chip is-red">Failed</span>
                @endif
            </td>
            <td data-order="{{ $order->created_at->timestamp }}">{{ $order->created_at->format('d M, Y h:i A') }}</td>
            <td class="text-nowrap">
                @if($order->status == 'paid')
                <a href="{{ route('school.subscription.invoice', $order->id) }}" class="btn btn-sm tpl-btn-ghost" target="_blank">
                    <i class="fas fa-file-invoice mr-1"></i> Invoice
                </a>
                @else
                @if($order->status == 'pending')
                <a href="{{ route('school.subscription.checkout.show', $order->id) }}" class="btn btn-sm tpl-btn-primary">
                    <i class="fas fa-credit-card mr-1"></i> Pay Now
                </a>
                @else
                <span class="text-muted">-</span>
                @endif
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#paymentsTable', {
            tplTitle: '<i class="fas fa-file-invoice-dollar"></i> Your Subscription Payments',
            order: [
                [8, "desc"]
            ], // Sort by Date descending
            responsive: true,
            autoWidth: false,
            columnDefs: [
                { targets: 0, className: 'tpl-td-num', orderable: false, searchable: false },
                { orderable: false, targets: [6, 9] } // Disable sorting on Proof and Action columns
            ],
            language: {
                emptyTable: "No payment history found.",
                searchPlaceholder: "Search payments…"
            }
        });
    });
</script>
@stop
