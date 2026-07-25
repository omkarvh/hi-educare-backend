@extends('adminlte::page')

@section('title', 'Payment History')

@section('content_header')
<div class="d-flex align-items-center tpl-page-head">
    <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
        <i class="fas fa-chevron-left fa-lg"></i>
    </a>
    <h1 class="m-0">Payment History for {{ $student->full_name }}</h1>
</div>
@stop

@section('css')
<style>
    /* ── Payment history (ph-*) ── */
    .ph-receipt { font-weight: 700; color: var(--tpl-primary); }
    .ph-amount { font-weight: 700; color: var(--tpl-text); white-space: nowrap; }
    .ph-note { font-size: 12px; color: var(--tpl-text-muted); font-style: italic; }
</style>
@stop

@section('content')
<table class="table" id="payments-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>ID / Receipt No</th>
            <th>Date</th>
            <th>Fee Group</th>
            <th>Payment Mode</th>
            <th class="text-right">Amount Paid</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($allTransactions as $tx)
            @php
                [$statusLabel, $statusTone, $statusHint] = match ($tx->status) {
                    'successful' => ['Successful', 'is-green', null],
                    'Verification Pending', 'pending_verification' => ['Verification Pending', 'is-amber', null],
                    'pending' => ['Incomplete', 'is-muted', 'This payment was started but never completed.'],
                    'failed' => ['Failed', 'is-red', null],
                    'reverted' => ['Reverted', 'is-muted', 'This payment was reversed by the school. The amount has been added back to your dues (or refunded).'],
                    default => [$tx->status, 'is-muted', null],
                };

                $modeTone = $tx->is_online ? 'is-green' : ($tx->mode === 'Cash' ? 'is-blue' : 'is-muted');
            @endphp
            <tr>
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td><span class="ph-receipt">{{ $tx->receipt_no }}</span></td>
                {{-- data-order keeps DataTables sorting on the real date, not the formatted string. --}}
                <td class="text-nowrap" data-order="{{ $tx->date->timestamp }}">{{ $tx->date->format('d M, Y') }}</td>
                <td>{{ $tx->group }}</td>
                <td><span class="tpl-chip {{ $modeTone }}">{{ $tx->is_online ? 'Online' : $tx->mode }}</span></td>
                <td class="text-right" data-order="{{ $tx->amount }}">
                    <span class="ph-amount">{{ $student->school->currency_symbol }} {{ number_format($tx->amount, 2) }}</span>
                </td>
                <td>
                    <span class="tpl-chip {{ $statusTone }}" @if($statusHint) title="{{ $statusHint }}" @endif>{{ $statusLabel }}</span>
                </td>
                <td>
                    @if(!$tx->is_online && $tx->status == 'successful')
                        <a href="{{ route('school.fees.receipt', $tx->id) }}" target="_blank" rel="noopener" class="btn tpl-btn-ghost">
                            <i class="fas fa-print mr-1"></i> Receipt
                        </a>
                    @elseif($tx->status == 'reverted')
                        <span class="ph-note">Reversed by school &mdash; contact the office</span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@stop

@push('js')
<script>
    $(function () {
        tplDataTable('#payments-table', {
            order: [[2, 'desc']],
            columnDefs: [{ targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }],
            language: {
                searchPlaceholder: 'Search transactions…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-receipt"></i></div>' +
                    '<div class="tpl-empty-title">No transactions yet</div>' +
                    '<div class="tpl-empty-sub">Online and offline fee payments will be listed here.</div>' +
                    '</div>'
            },
            tplTitle: '<i class="fas fa-receipt"></i> All Transactions <span class="text-muted font-weight-normal" style="font-size:.85rem;">(Online &amp; Offline)</span>',
            tplView: { key: 'parent-fee-history' }
        });
    });
</script>
@endpush
