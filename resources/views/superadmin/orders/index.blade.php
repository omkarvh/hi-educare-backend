@extends('adminlte::page')

@section('title', 'Payment History')

@section('content_header')
@stop

@php
    $tabs = [
        ['label' => 'All',     'value' => 'all',                  'count' => $counts['all']],
        ['label' => 'Paid',    'value' => 'paid',                 'count' => $counts['paid']],
        ['label' => 'Pending', 'value' => 'pending',              'count' => $counts['pending']],
        ['label' => 'Verify',  'value' => 'pending_verification', 'count' => $counts['pending_verification']],
        ['label' => 'Failed',  'value' => 'failed',               'count' => $counts['failed']],
    ];

    $filters = [
        [
            'name'     => 'sort',
            'label'    => 'Sort',
            'options'  => ['oldest' => 'Oldest first', 'amount_high' => 'Amount high–low', 'amount_low' => 'Amount low–high'],
            'selected' => request('sort'),
        ],
    ];

    // status => [badge class, label]
    $statusBadge = fn($s) => match($s) {
        'paid'                 => ['success', 'Paid'],
        'pending'              => ['warning', 'Pending'],
        'pending_verification' => ['info', 'Verify Pending'],
        default                => ['danger', ucfirst($s)],
    };
@endphp

@section('content')
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h5><i class="icon fas fa-check"></i> Success!</h5>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                {{ session('error') }}
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <x-list.shell
                    title="Payment History"
                    :count="$counts['all']"
                    :tabs="$tabs"
                    :active-tab="$status"
                    :filters="$filters"
                    :search-value="request('search')"
                    search-placeholder="Search school, txn or order #…"
                    :paginator="$orders"
                >
                    {{-- ===== DESKTOP TABLE ===== --}}
                    <x-slot:desktop>
                        <div class="table-responsive-md">
                            <table class="table table-hover table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>School Name</th>
                                        <th>Plan</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Trans. ID</th>
                                        <th>Proof</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($orders as $order)
                                        @php([$sClass, $sLabel] = $statusBadge($order->status))
                                        <tr>
                                            <td class="text-muted font-weight-bold">#{{ $order->id }}</td>
                                            <td>{{ $order->school->name ?? 'N/A' }}</td>
                                            <td>{{ $order->plan->name ?? 'N/A' }}</td>
                                            <td class="font-weight-bold">{{ platform_currency_symbol() }}{{ number_format($order->amount, 2) }}</td>
                                            <td><span class="badge badge-info">{{ $order->gateway_name ?? 'Online' }}</span></td>
                                            <td class="text-muted small">{{ $order->provider_payment_id ?? $order->razorpay_payment_id ?? '—' }}</td>
                                            <td>
                                                @if(isset($order->payload['proof_file']))
                                                    <a href="{{ \App\Support\Media::url($order->payload['proof_file']) }}" target="_blank" class="btn btn-xs btn-primary">
                                                        <i class="fas fa-paperclip"></i> View
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-{{ $sClass }}">{{ $sLabel }}</span></td>
                                            <td class="text-muted">{{ $order->created_at->format('d M, Y h:i A') }}</td>
                                            <td class="text-right">
                                                @include('superadmin.orders.partials.actions', ['order' => $order, 'block' => false])
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="10" class="ls-empty">No payment records found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-slot:desktop>

                    {{-- ===== MOBILE CARDS ===== --}}
                    <x-slot:mobile>
                        @forelse ($orders as $order)
                            @php([$sClass, $sLabel] = $statusBadge($order->status))
                            <div class="ls-card">
                                <div class="ls-card-head">
                                    <div class="ls-card-titlewrap">
                                        <span class="ls-card-title">{{ $order->school->name ?? 'N/A' }}</span>
                                        <span class="ls-card-sub">Order #{{ $order->id }} · {{ $order->created_at->format('d M, Y h:i A') }}</span>
                                    </div>
                                    <span class="badge badge-{{ $sClass }}">{{ $sLabel }}</span>
                                </div>
                                <div class="ls-card-meta">
                                    <div>
                                        <span class="ls-card-label">Plan</span>
                                        <span class="ls-card-value">{{ $order->plan->name ?? 'N/A' }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Amount</span>
                                        <span class="ls-card-value">{{ platform_currency_symbol() }}{{ number_format($order->amount, 2) }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Method</span>
                                        <span class="ls-card-value"><span class="badge badge-info">{{ $order->gateway_name ?? 'Online' }}</span></span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Trans. ID</span>
                                        <span class="ls-card-value">{{ $order->provider_payment_id ?? $order->razorpay_payment_id ?? '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Proof</span>
                                        <span class="ls-card-value">
                                            @if(isset($order->payload['proof_file']))
                                                <a href="{{ \App\Support\Media::url($order->payload['proof_file']) }}" target="_blank"><i class="fas fa-paperclip mr-1"></i>View</a>
                                            @else
                                                —
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="ls-card-actions">
                                    @include('superadmin.orders.partials.actions', ['order' => $order, 'block' => true])
                                </div>
                            </div>
                        @empty
                            <div class="ls-empty">No payment records found.</div>
                        @endforelse
                    </x-slot:mobile>
                </x-list.shell>
            </div>
        </div>
    </div>
</div>
@stop
