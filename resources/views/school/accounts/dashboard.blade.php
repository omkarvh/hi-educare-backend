@extends('adminlte::page')

@section('title', 'Accounts Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .acc-card { font-family: 'Inter', sans-serif; background: #fcfbf9; border-radius: 12px; border: 1px solid #eae7e1; box-shadow: 0 2px 5px rgba(0,0,0,0.04); margin-bottom: 20px; }
    .acc-stat-card { display: flex; align-items: center; padding: 20px; transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease; }
    .acc-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); border-color: #d6d2c4; }
    .acc-stat-icon { width: 48px; height: 48px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-right: 15px; flex-shrink: 0; }
    .acc-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .acc-bg-amber { background-color: #fef3c7; color: #d97706; }
    .acc-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    .acc-bg-emerald { background-color: #d1fae5; color: #059669; }
    .acc-stat-value { font-size: 1.6rem; font-weight: 800; color: #0f172a; line-height: 1.1; margin-top: 5px; word-wrap: break-word; word-break: break-word; }
    .acc-stat-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .acc-stat-sub { font-size: 0.75rem; margin-top: 4px; word-wrap: break-word; word-break: break-word; }
    @media (max-width: 767px) {
        .acc-stat-card { padding: 15px 10px; flex-direction: column; align-items: flex-start; }
        .acc-stat-icon { width: 36px; height: 36px; font-size: 1.1rem; margin-right: 0; margin-bottom: 8px; }
        .acc-stat-value { font-size: 1.25rem; }
        .acc-stat-label { font-size: 0.7rem; }
        .acc-stat-sub { font-size: 0.65rem; }
    }
    .acc-section-title { font-size: 1.1rem; font-weight: 700; color: #0f172a; padding: 18px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .acc-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .acc-section-title a:hover { color: #0f172a; }
    .acc-table { width: 100%; margin-bottom: 0; }
    .acc-table th { background-color: #0f172a; color: #fff; font-weight: 600; font-size: 0.72rem; text-transform: uppercase; padding: 10px 16px; border: none; letter-spacing: 0.5px; }
    .acc-table td { padding: 11px 16px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: #334155; font-size: 0.88rem; }
    .acc-table tr:last-child td { border-bottom: none; }
    .acc-table tr:hover td { background-color: #f8fafc; }
    .acc-badge { padding: 3px 9px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; text-transform: capitalize; }
    .acc-badge-receipt { background-color: #dcfce7; color: #166534; }
    .acc-badge-payment { background-color: #fee2e2; color: #991b1b; }
    .acc-badge-journal { background-color: #e0e7ff; color: #3730a3; }
    .acc-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .acc-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
</style>
@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="pb-4">
    {{-- Stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <div class="acc-card acc-stat-card h-100" style="border-right: 4px solid #0284c7;">
                <div class="acc-stat-icon acc-bg-sky"><i class="fas fa-cash-register"></i></div>
                <div>
                    <div class="acc-stat-label">Today's Collection</div>
                    <div class="acc-stat-value">{{ $currency }}{{ number_format($todayCollection, 2) }}</div>
                    <div class="acc-stat-sub text-muted">Fee receipts today</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="acc-card acc-stat-card h-100">
                <div class="acc-stat-icon acc-bg-emerald"><i class="fas fa-arrow-down"></i></div>
                <div>
                    <div class="acc-stat-label">This Month Income</div>
                    <div class="acc-stat-value">{{ $currency }}{{ number_format($monthFee + $monthIncome, 2) }}</div>
                    <div class="acc-stat-sub text-muted">Fees + other income</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="acc-card acc-stat-card h-100">
                <div class="acc-stat-icon acc-bg-rose"><i class="fas fa-arrow-up"></i></div>
                <div>
                    <div class="acc-stat-label">This Month Expense</div>
                    <div class="acc-stat-value">{{ $currency }}{{ number_format($monthExpense, 2) }}</div>
                    <div class="acc-stat-sub text-muted">Recorded payments</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="acc-card acc-stat-card h-100" style="border-right: 4px solid #059669;">
                <div class="acc-stat-icon acc-bg-amber"><i class="fas fa-wallet"></i></div>
                <div>
                    <div class="acc-stat-label">Cash &amp; Bank</div>
                    <div class="acc-stat-value">{{ $currency }}{{ number_format($cashBankBalance, 2) }}</div>
                    <div class="acc-stat-sub text-muted">Live ledger balance</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Chart --}}
        <div class="col-lg-7">
            <div class="acc-card">
                <div class="acc-section-title">Income vs Expense <span class="text-muted" style="font-size:0.8rem;font-weight:500;">last 12 months</span></div>
                <div class="p-3"><canvas id="accFlowChart" style="min-height:300px;height:300px;max-height:300px;max-width:100%;"></canvas></div>
            </div>
        </div>

        {{-- Recent vouchers --}}
        <div class="col-lg-5">
            <div class="acc-card">
                <div class="acc-section-title">Recent Vouchers <a href="{{ route('school.accounting.day-book.index') }}">Day Book →</a></div>
                <div class="table-responsive">
                    <table class="acc-table">
                        <thead><tr><th>Voucher</th><th>Date</th><th class="text-right">Amount</th></tr></thead>
                        <tbody>
                        @forelse($recentVouchers as $v)
                            <tr>
                                <td>
                                    <span class="acc-badge acc-badge-{{ $v->voucher_type }}">{{ $v->voucher_type }}</span>
                                    <div class="text-muted" style="font-size:0.75rem;">{{ $v->voucher_number }}</div>
                                </td>
                                <td>{{ optional($v->voucher_date)->format('d M Y') }}</td>
                                <td class="text-right font-weight-bold">{{ $currency }}{{ number_format($v->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="acc-empty"><i class="fas fa-receipt"></i>No vouchers yet</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
<script>
    $(function () {
        var el = document.getElementById('accFlowChart');
        if (!el || typeof Chart === 'undefined') return;
        new Chart(el.getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($chartLabels) !!},
                datasets: [
                    { label: 'Income', backgroundColor: '#059669', data: {!! json_encode($chartRevenue) !!} },
                    { label: 'Expense', backgroundColor: '#e11d48', data: {!! json_encode($chartExpense) !!} }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { 
                    y: { 
                        beginAtZero: true,
                        ticks: { font: { size: 10 } }
                    },
                    x: {
                        ticks: { font: { size: 10 } },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@stop
