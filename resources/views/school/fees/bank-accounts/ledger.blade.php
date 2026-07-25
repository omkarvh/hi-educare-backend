@extends('adminlte::page')

@section('title', 'Bank Account Ledger')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Ledger: {{ $account->display_name }}</h3>
        <small class="text-muted">Every credit and debit for this account</small>
    </div>
    <a href="{{ route('school.bank-accounts.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Accounts
    </a>
</div>
@stop

@section('css')
<style>
    .ba-stat { display: flex; align-items: center; gap: 14px; }
    .ba-stat-ico { width: 46px; height: 46px; font-size: 1.2rem; flex-shrink: 0; }

    /* Full-color summary cards */
    .ba-stat-card { border: none !important; color: #fff; box-shadow: 0 6px 16px rgba(17, 24, 39, .12); }
    .ba-stat-card:hover { box-shadow: 0 10px 22px rgba(17, 24, 39, .18); }
    .ba-stat-card .ba-stat-label { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: rgba(255, 255, 255, .88); }
    .ba-stat-card .ba-stat-value { font-size: 1.4rem; font-weight: 800; color: #fff; line-height: 1.15; margin-top: 2px; word-break: break-word; }
    .ba-stat-card .ba-stat-sub { font-size: .72rem; color: rgba(255, 255, 255, .82); margin-top: 2px; }
    .ba-stat-card .ba-stat-ico { background: rgba(255, 255, 255, .22); color: #fff; }
    .ba-c-blue   { background: linear-gradient(135deg, #3b82f6, #2563eb); }
    .ba-c-green  { background: linear-gradient(135deg, #10b981, #059669); }
    .ba-c-red    { background: linear-gradient(135deg, #f43f5e, #e11d48); }
    .ba-c-indigo { background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)); }

    .ba-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .ba-filters .form-group { margin-bottom: 0; }
    .ba-filter-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .ba-stat-value { word-break: normal; overflow-wrap: normal; }

    /* Tablet: 2-up cards, slightly smaller values */
    @media (max-width: 991.98px) {
        .ba-stat-card .ba-stat-value { font-size: 1.25rem; }
    }

    /* Phone: stack filter controls full width, one card per row */
    @media (max-width: 575.98px) {
        .ba-filters { gap: 10px; }
        .ba-filters .form-group { width: 100%; margin-left: 0 !important; }
        .ba-filters .form-control { width: 100%; }
        .ba-filter-actions .btn { flex: 1 1 auto; text-align: center; }
        .ba-stat-card .ba-stat-value { font-size: 1.5rem; }
    }
</style>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Filter --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-body">
        <form id="filterForm" class="ba-filters">
            <div class="form-group">
                <label for="start_date">From</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}">
            </div>
            <div class="form-group">
                <label for="end_date">To</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}">
            </div>
            <div class="form-group ml-auto ba-filter-actions">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <a href="{{ route('school.bank-accounts.ledger', $account->id) }}" class="btn tpl-btn-ghost">Clear</a>
                <button type="button" id="exportBtn" class="btn tpl-btn-ghost"><i class="fas fa-file-csv mr-1"></i> Export CSV</button>
            </div>
        </form>
    </div>
</div>

{{-- Summary --}}
<div class="row">
    <div class="col-12 col-sm-6 col-lg-3 mb-3">
        <div class="tpl-card ba-stat-card ba-c-blue h-100">
            <div class="tpl-card-body ba-stat">
                <div class="tpl-ico ba-stat-ico"><i class="fas fa-university"></i></div>
                <div>
                    <div class="ba-stat-label">Opening Balance</div>
                    <div class="ba-stat-value">{{ config('school.currency_symbol') }} {{ number_format($account->opening_balance, 2) }}</div>
                    <div class="ba-stat-sub">Fixed amount</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3 mb-3">
        <div class="tpl-card ba-stat-card ba-c-green h-100">
            <div class="tpl-card-body ba-stat">
                <div class="tpl-ico ba-stat-ico"><i class="fas fa-arrow-down"></i></div>
                <div>
                    <div class="ba-stat-label">Total Credit (In)</div>
                    <div class="ba-stat-value">+{{ config('school.currency_symbol') }} {{ number_format($totalCredit, 2) }}</div>
                    <div class="ba-stat-sub">Selected period</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3 mb-3">
        <div class="tpl-card ba-stat-card ba-c-red h-100">
            <div class="tpl-card-body ba-stat">
                <div class="tpl-ico ba-stat-ico"><i class="fas fa-arrow-up"></i></div>
                <div>
                    <div class="ba-stat-label">Total Debit (Out)</div>
                    <div class="ba-stat-value">-{{ config('school.currency_symbol') }} {{ number_format($totalDebit, 2) }}</div>
                    <div class="ba-stat-sub">Selected period</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3 mb-3">
        <div class="tpl-card ba-stat-card ba-c-indigo h-100">
            <div class="tpl-card-body ba-stat">
                <div class="tpl-ico ba-stat-ico"><i class="fas fa-wallet"></i></div>
                <div>
                    <div class="ba-stat-label">Current Net Balance</div>
                    <div class="ba-stat-value">{{ config('school.currency_symbol') }} {{ number_format($currentBalance, 2) }}</div>
                    <div class="ba-stat-sub">All time</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Transaction history --}}
<table class="table tpl-table" id="ledgerTable" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Date</th>
            <th>Type</th>
            <th>Description</th>
            <th class="text-right">Credit (In)</th>
            <th class="text-right">Debit (Out)</th>
        </tr>
    </thead>
</table>
@stop

@section('js')
<script>
    $(function() {
        var table = tplDataTable('#ledgerTable', {
            tplTitle: '<i class="fas fa-history"></i> Transaction History',
            tplView: { key: 'school-bank-account-ledger' },
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.bank-accounts.ledger-data', $account->id) }}",
                data: function(d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                }
            },
            columns: [
                { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
                { data: 'date', name: 'date' },
                { data: 'type_badge', name: 'type', orderable: false },
                { data: 'description', name: 'description' },
                { data: 'credit', name: 'credit', className: 'text-right text-success font-weight-bold' },
                { data: 'debit', name: 'debit', className: 'text-right text-danger font-weight-bold' }
            ],
            order: [[1, 'desc']],
            pageLength: 50,
            buttons: [],
            language: { searchPlaceholder: 'Search transactions…' }
        });

        $('#exportBtn').on('click', function() {
            var start = $('#start_date').val();
            var end = $('#end_date').val();
            window.location.href = "{{ route('school.bank-accounts.ledger', $account->id) }}?export=1&start_date=" + start + "&end_date=" + end;
        });
    });
</script>
@stop
