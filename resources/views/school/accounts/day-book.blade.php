@extends('adminlte::page')

@section('title', 'Day Book')

@section('content_header')@stop

@section('css')
<style>
    .db-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .db-foot td {
        font-weight: 700;
        background: var(--tpl-primary-soft);
        border-top: 2px solid var(--tpl-primary-border) !important;
        color: var(--tpl-text);
        padding: 12px 16px;
    }
    .db-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .db-filters .form-group { margin-bottom: 0; }
</style>
@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'day-book'])
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-body">
        <form method="GET" class="db-filters">
            <div class="form-group">
                <label for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $from }}" class="form-control">
            </div>
            <div class="form-group">
                <label for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $to }}" class="form-control">
            </div>
            <div class="form-group">
                <label for="ledger_id">Ledger</label>
                <select id="ledger_id" name="ledger_id" class="form-control">
                    <option value="">All ledgers</option>
                    @foreach($ledgers as $l)
                        <option value="{{ $l->id }}" {{ $ledgerId == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                <a href="{{ route('school.accounting.day-book.index') }}" class="btn tpl-btn-ghost">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-book"></i> Day Book</h5>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table" style="width:100%">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Voucher</th>
                    <th>Type</th>
                    <th>Ledger</th>
                    <th>Narration</th>
                    <th class="text-right">Debit</th>
                    <th class="text-right">Credit</th>
                </tr>
            </thead>
            <tbody>
            @forelse($lines as $line)
                @php
                    $vtype = $line->journalEntry->voucher_type;
                    $chip = $vtype === 'receipt' ? 'is-green' : ($vtype === 'payment' ? 'is-red' : 'is-indigo');
                @endphp
                <tr>
                    <td class="text-nowrap">{{ optional($line->journalEntry->voucher_date)->format('d M Y') }}</td>
                    <td class="text-nowrap">{{ $line->journalEntry->voucher_number }}</td>
                    <td><span class="tpl-chip {{ $chip }} text-capitalize">{{ $vtype }}</span></td>
                    <td>{{ $line->ledgerAccount->name ?? '—' }}</td>
                    <td class="text-muted">{{ $line->narration ?: $line->journalEntry->narration }}</td>
                    <td class="db-num">{{ $line->debit_amount > 0 ? $currency.number_format((float)$line->debit_amount, 2) : '' }}</td>
                    <td class="db-num">{{ $line->credit_amount > 0 ? $currency.number_format((float)$line->credit_amount, 2) : '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-book"></i></div>
                            <div class="tpl-empty-title">No entries for this period</div>
                            <div class="tpl-empty-sub">Try a different date range or ledger.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
            @if($lines->isNotEmpty())
            <tfoot>
                <tr class="db-foot">
                    <td colspan="5" class="text-right">Totals</td>
                    <td class="db-num">{{ $currency }}{{ number_format($totalDebit, 2) }}</td>
                    <td class="db-num">{{ $currency }}{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@stop
