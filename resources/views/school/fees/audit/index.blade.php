@extends('adminlte::page')

@section('title', 'Fee Data Audit')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0"><i class="fas fa-user-shield mr-2"></i>Fee Data Integrity Audit</h3>
    <small class="text-muted">Compares the tamper-proof audit trail against the live receipts table</small>
</div>
@stop

@section('css')
<style>
    .fa-stat {
        border-radius: var(--tpl-radius); padding: 18px 20px; color: #fff;
        display: flex; align-items: center; justify-content: space-between;
        box-shadow: 0 4px 12px rgba(17, 24, 39, .12); overflow: hidden;
    }
    .fa-stat-num { font-size: 2rem; font-weight: 800; line-height: 1; }
    .fa-stat-label { font-size: .8rem; margin-top: 6px; opacity: .92; }
    .fa-stat-ico { font-size: 3rem; opacity: .25; flex-shrink: 0; }
    .fa-ok   { background: linear-gradient(135deg, #2fbd52, #28a745); }
    .fa-warn { background: linear-gradient(135deg, #f0b429, #e0a800); }
    .fa-bad  { background: linear-gradient(135deg, #e5495a, #dc3545); }
    .audit-ok-banner { background: var(--tpl-green-soft); border: 1px solid #a7f3d0; color: var(--tpl-green); border-radius: var(--tpl-radius); padding: 12px 16px; font-size: 13.5px; }
    .audit-reentered td { background: var(--tpl-green-soft) !important; }
</style>
@stop

@section('content')
@include('school.partials._alerts')

{{-- ══ Status Cards ══ --}}
<div class="row">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fa-stat {{ $fkProtected ? 'fa-ok' : 'fa-bad' }}">
            <div>
                <div class="fa-stat-num">{{ $fkProtected ? 'ON' : 'OFF' }}</div>
                <div class="fa-stat-label">Database Delete Protection</div>
            </div>
            <i class="fas {{ $fkProtected ? 'fa-shield-alt' : 'fa-exclamation-triangle' }} fa-stat-ico"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fa-stat {{ $summary['lost_count'] > 0 ? 'fa-warn' : 'fa-ok' }}">
            <div>
                <div class="fa-stat-num">{{ $summary['lost_count'] }}</div>
                <div class="fa-stat-label">Lost Receipts (total {{ config('school.currency_symbol') }}{{ number_format($summary['lost_total'], 2) }})</div>
            </div>
            <i class="fas fa-file-invoice-dollar fa-stat-ico"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fa-stat {{ $summary['pending_count'] > 0 ? 'fa-bad' : 'fa-ok' }}">
            <div>
                <div class="fa-stat-num">{{ $summary['pending_count'] }}</div>
                <div class="fa-stat-label">Pending Re-entry ({{ config('school.currency_symbol') }}{{ number_format($summary['pending_total'], 2) }})</div>
            </div>
            <i class="fas fa-hourglass-half fa-stat-ico"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fa-stat {{ $summary['orphan_count'] > 0 ? 'fa-bad' : 'fa-ok' }}">
            <div>
                <div class="fa-stat-num">{{ $summary['orphan_count'] }}</div>
                <div class="fa-stat-label">Orphan Journal Vouchers ({{ config('school.currency_symbol') }}{{ number_format($summary['orphan_total'], 2) }})</div>
            </div>
            <i class="fas fa-book-dead fa-stat-ico"></i>
        </div>
    </div>
</div>

@if(!$fkProtected)
    <div class="tpl-banner is-warning mb-3">
        <strong><i class="fas fa-exclamation-triangle"></i> Database protection is NOT active!</strong><br>
        Receipts can still be silently destroyed when fee assignments are deleted.
        Ask your developer to run the migration
        <code>2026_07_16_000001_protect_fee_payment_records_from_cascade_delete</code>
        (<code>php artisan migrate</code>) immediately.
    </div>
@endif

{{-- ══ Orphan Journal Vouchers (accounting cleanup) ══ --}}
@if($summary['orphan_count'] > 0)
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-book-dead"></i> Step 1 — Accounting Vouchers Needing Reversal</h5>
        </div>
        <div class="tpl-card-body">
            <p class="text-muted mb-3">
                These accounting vouchers belong to receipts that no longer exist. They must be
                <strong>reversed before re-entering any lost payment</strong>, otherwise the accounts
                will count the money twice. Reversing adds compensating vouchers — nothing is deleted.
            </p>
            <div class="table-responsive">
                <table class="table tpl-table mb-3">
                    <thead>
                        <tr>
                            <th>Voucher No</th>
                            <th>Date</th>
                            <th>Narration</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orphanJournals as $je)
                            <tr>
                                <td class="text-nowrap">{{ $je->voucher_number }}</td>
                                <td class="text-nowrap">{{ $je->voucher_date->format('d M, Y') }}</td>
                                <td>{{ $je->narration }}</td>
                                <td class="text-right text-nowrap">{{ config('school.currency_symbol') }}{{ number_format($je->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @hasrole('school_admin')
                <form method="POST" action="{{ route('school.fee-audit.reverse-journals') }}"
                      onsubmit="return confirm('Post reversal vouchers for all {{ $summary['orphan_count'] }} orphaned entries? This corrects the ledger balances and cannot double-run.');">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-undo mr-1"></i> Reverse All {{ $summary['orphan_count'] }} Vouchers Now
                    </button>
                </form>
            @else
                <p class="text-danger mb-0"><i class="fas fa-lock"></i> Only the school administrator can apply the reversal.</p>
            @endhasrole
        </div>
    </div>
@endif

{{-- ══ Lost Receipts Worksheet ══ --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <i class="fas fa-file-invoice-dollar"></i>
            {{ $summary['orphan_count'] > 0 ? 'Step 2 — ' : '' }}Lost Receipts Worksheet
        </h5>
        <a href="{{ route('school.fee-audit.export') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
    </div>
    <div class="tpl-card-body">
        @if($lostReceipts->isEmpty())
            <div class="audit-ok-banner">
                <i class="fas fa-check-circle"></i> No lost receipts detected. All receipts recorded in the audit trail still exist.
            </div>
        @else
            <div class="tpl-banner mb-3">
                <strong>How to re-enter a lost payment:</strong>
                open <a href="{{ route('school.collect-fees.index') }}">Collect Fees</a>, search the student,
                tick the same fee items, set <strong>Payment Date = original date</strong> shown below,
                apply the same discount (check the paper receipt), and type the
                <strong>old receipt number into the "School Receipt No" field</strong> — the row below then
                turns green (Re-entered) automatically.
                For students shown as <em>Unknown</em>, match the receipt number and amount against the
                paper receipt book (office copies).
            </div>
            <div class="table-responsive">
                <table class="table tpl-table" id="lostReceiptsTable">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Receipt No</th>
                            <th>Payment Date</th>
                            <th class="text-right">Amount</th>
                            <th>Mode</th>
                            <th>Bank Account</th>
                            <th>Collected By</th>
                            <th>Student</th>
                            <th>Identified Via</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lostReceipts as $r)
                            <tr class="{{ $r->reentered ? 'audit-reentered' : '' }}">
                                <td>
                                    @if($r->reentered)
                                        <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i>Re-entered</span>
                                    @else
                                        <span class="tpl-chip is-red">Pending re-entry</span>
                                    @endif
                                </td>
                                <td><strong>{{ $r->receipt_no }}</strong></td>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->payment_date)->format('d M, Y') }}</td>
                                <td class="text-right text-nowrap font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format((float) $r->amount, 2) }}</td>
                                <td>{{ $r->mode }}</td>
                                <td>{{ $r->bank_account ?? '-' }}</td>
                                <td>{{ $r->collected_by ?? '-' }}</td>
                                <td>
                                    @if($r->student_name)
                                        {{ $r->student_name }}
                                    @else
                                        <span class="text-danger">Unknown</span>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $r->identified_via }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<p class="text-muted mt-3">
    <i class="fas fa-info-circle"></i>
    This audit compares the tamper-proof audit trail against the live receipts table, so it also
    detects any <em>future</em> incident automatically — a healthy system shows all cards green.
    Full technical background: <code>FEE_RECEIPT_DATA_LOSS_REPORT.md</code>.
</p>
@stop
