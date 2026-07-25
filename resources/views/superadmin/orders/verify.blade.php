@extends('adminlte::page')
@section('title', 'Verify Payment')
@section('content_header')
<h1>Verify Payment</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-6">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Order Details</h3>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th>Order ID</th>
                        <td>{{ $order->id }}</td>
                    </tr>
                    <tr>
                        <th>School</th>
                        <td>{{ $order->school->name }}</td>
                    </tr>
                    <tr>
                        <th>Plan</th>
                        <td>{{ $order->plan->name }}</td>
                    </tr>
                    <tr>
                        <th>Amount</th>
                        <td>{{ number_format($order->amount, 2) }} {{ $order->currency }}</td>
                    </tr>
                    <tr>
                        <th>Date</th>
                        <td>{{ $order->created_at->format('d M, Y h:i A') }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><span class="badge bg-warning">{{ $order->status }}</span></td>
                    </tr>
                    <tr>
                        <th>Gateway</th>
                        <td>{{ $order->gateway_name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Transaction Ref</th>
                        <td>{{ $order->provider_payment_id ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">Payment Proof</h3>
            </div>
            <div class="card-body text-center">
                @if(isset($order->payload['proof_file']))
                <a href="{{ \App\Support\Media::url($order->payload['proof_file']) }}" target="_blank">
                    <img src="{{ \App\Support\Media::url($order->payload['proof_file']) }}" class="img-fluid" style="max-height: 400px; border: 1px solid #ddd;">
                </a>
                <p class="mt-2 text-muted">Click image to view full size</p>
                @else
                <div class="alert alert-warning">No proof file uploaded.</div>
                @endif
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between">
                    <form action="{{ route('superadmin.orders.reject', $order->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to REJECT this payment?');">
                        @csrf
                        <button type="submit" class="btn btn-danger">Reject Payment</button>
                    </form>

                    <form action="{{ route('superadmin.orders.approve', $order->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to APPROVE and ACTIVATE subscription?');">
                        @csrf
                        <button type="submit" class="btn btn-success">Approve & Activate</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@stop