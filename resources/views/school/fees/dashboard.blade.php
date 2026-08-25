@extends('adminlte::page')

@section('title', 'Fees Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .ff-card {
        font-family: 'Inter', sans-serif;
        background: #fcfbf9;
        border-radius: 12px;
        border: 1px solid #eae7e1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .ff-stat-card {
        display: flex; align-items: center;
        padding: 15px 12px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .ff-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); border-color: #d6d2c4; }
    .ff-stat-icon {
        width: 38px; height: 38px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem; margin-right: 10px; flex-shrink: 0;
    }
    .ff-bg-sky { background-color: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .ff-bg-teal { background-color: #ccfbf1; color: #0d9488; }
    .ff-bg-rose { background-color: var(--tpl-red-soft); color: var(--tpl-red); }
    .ff-bg-amber { background-color: var(--tpl-amber-soft); color: var(--tpl-amber); }
    .ff-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .ff-bg-emerald { background-color: var(--tpl-green-soft); color: var(--tpl-green-2); }
    .ff-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .ff-stat-value { font-size: 1.35rem; font-weight: 800; color: #0f172a; line-height: 1.1; margin-top: 3px; word-wrap: break-word; word-break: break-word; }
    .ff-stat-label { font-size: 0.65rem; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .ff-stat-sub { font-size: 0.65rem; margin-top: 2px; word-wrap: break-word; word-break: break-word; }
    @media (max-width: 767px) {
        .ff-stat-card { padding: 12px 10px; flex-direction: column; align-items: flex-start; }
        .ff-stat-icon { width: 32px; height: 32px; font-size: 1rem; margin-right: 0; margin-bottom: 6px; }
        .ff-stat-value { font-size: 1.15rem; }
        .ff-stat-label { font-size: 0.6rem; }
        .ff-stat-sub { font-size: 0.6rem; }
    }
    .ff-section-title {
        font-size: 1.1rem; font-weight: 700; color: #0f172a;
        padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
    }
    .ff-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .ff-section-title a:hover { color: #0f172a; }
    .ff-activity-icon { width: 30px; height: 30px; border-radius: 7px; display:flex; align-items:center; justify-content:center; background:#f1f5f9; flex-shrink:0; }
    .ff-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .ff-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
    .ff-op-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
    .ff-op-row:last-child { border-bottom: none; }
    .ff-op-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
    .ff-op-value { font-size: 1.1rem; font-weight: 800; color: #0f172a; }

    /* Collapsed "why don't these match?" explainer inside the scope banner */
    .ff-why { margin-top: 6px; }
    .ff-why > summary {
        cursor: pointer; font-weight: 600; font-size: 12.5px;
        display: inline-block; text-decoration: underline dotted;
    }
    .ff-why > summary::marker { font-size: .8em; }
    .ff-why[open] > summary { margin-bottom: 6px; }
    .ff-why-body {
        color: var(--tpl-text-2);
        border-top: 1px solid var(--tpl-primary-border);
        padding-top: 8px;
    }
    .ff-why-body p { font-size: 13px; }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button><i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}</div>
@endif

<div class="pb-4">
    {{-- Primary stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100">
                <div class="ff-stat-icon ff-bg-sky"><i class="fas fa-file-invoice-dollar"></i></div>
                <div>
                    <div class="ff-stat-label">Total Assigned</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($totalAssigned) }}</div>
                    <div class="ff-stat-sub text-muted">{{ number_format($newAssignmentsThisMonth) }} items this month</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100" style="border-right: 4px solid var(--tpl-green-2);">
                <div class="ff-stat-icon ff-bg-emerald"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="ff-stat-label">Total Collected</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($totalCollected) }}</div>
                    <div class="ff-stat-sub text-success">{{ config('school.currency_symbol') }}{{ number_format($collectedThisMonth) }} this month</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100" style="border-right: 4px solid var(--tpl-amber);">
                <div class="ff-stat-icon ff-bg-amber"><i class="fas fa-percentage"></i></div>
                <div>
                    <div class="ff-stat-label">Concession</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($totalDiscount) }}</div>
                    <div class="ff-stat-sub text-muted">Total discounts granted</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100" style="border-right: 4px solid #ea580c;">
                <div class="ff-stat-icon" style="background: #ffedd5; color: #ea580c;"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <div class="ff-stat-label">Total Fine</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($totalFine) }}</div>
                    <div class="ff-stat-sub text-muted">Total fines accrued</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100">
                <div class="ff-stat-icon ff-bg-rose"><i class="fas fa-exclamation-circle"></i></div>
                <div>
                    <div class="ff-stat-label">Total Due (All Years)</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($totalDue) }}</div>
                    <div class="ff-stat-sub text-danger">
                        <a href="{{ route('school.due-fees.index') }}" class="text-danger">{{ number_format($overdueStudents) }} students with dues</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="ff-card ff-stat-card h-100">
                <div class="ff-stat-icon ff-bg-indigo"><i class="fas fa-coins"></i></div>
                <div>
                    <div class="ff-stat-label">Collected Today</div>
                    <div class="ff-stat-value">{{ config('school.currency_symbol') }}{{ number_format($collectedToday) }}</div>
                    <div class="ff-stat-sub text-muted">{{ now()->format('d M, Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Scope caption. Mirrors the one on Search Due Fees so staff comparing the
         two pages get the same explanation from whichever side they start. --}}
    <div class="tpl-banner mb-3">
        <i class="fas fa-info-circle"></i>
        <strong>These cards cover the whole school, across all academic years</strong> — every fee
        ever assigned, including students who have already paid in full.
        <details class="ff-why">
            <summary>Why does Search Due Fees show smaller figures?</summary>
            <div class="ff-why-body">
                <p class="mb-2">Because that page is a defaulter list, not a ledger. It counts only students who still owe:</p>
                <ul class="tpl-tips mb-2">
                    <li><strong>Total Assigned</strong> here includes fee groups that are fully settled. Search Due Fees drops them, so its <strong>Demand From Them</strong> is lower.</li>
                    <li><strong>Total Collected</strong> here includes money paid by students who cleared their dues. Those students are not on the defaulter list, so that money cannot show up there — which is why its <strong>Paid So Far</strong> percentage looks far lower than the collection progress below.</li>
                    <li><strong>Total Due</strong> is the one figure that should match its <strong>Still Outstanding</strong>, as long as no @term('class'), @term('section') or demand-date filter is applied there.</li>
                </ul>
                <p class="mb-0">Chasing a specific balance? Open <a href="{{ route('school.due-fees.index') }}">Search Due Fees</a> — it lists the students behind this number.</p>
            </div>
        </details>
    </div>

    {{-- Monthly Target vs Achievement --}}
    <div class="ff-card mb-4 p-4">
        @php
            // Progress vs NET payable (collected + still due) — concessions are
            // waived, not "uncollected", so they must not drag the percentage.
            $netPayable = $totalCollected + $totalDue;
            $targetPercentage = $netPayable > 0 ? min(100, round(($totalCollected / $netPayable) * 100, 1)) : 0;
            $barColor = $targetPercentage >= 80 ? 'bg-success' : ($targetPercentage >= 50 ? 'bg-info' : 'bg-warning');
        @endphp
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <h6 class="mb-0 font-weight-bold"><i class="fas fa-bullseye text-primary mr-2"></i>Overall Collection Progress</h6>
                <small class="text-muted">Percentage of net payable fees (after concessions) successfully collected.</small>
            </div>
            <div class="text-right">
                <h4 class="mb-0 font-weight-bold {{ str_replace('bg-', 'text-', $barColor) }}">{{ $targetPercentage }}%</h4>
            </div>
        </div>
        <div class="progress" style="height: 12px; border-radius: 6px;">
            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $targetPercentage }}%" aria-valuenow="{{ $targetPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </div>

    {{-- Middle row: trend chart + recent payments + fee type chart --}}
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-chart-line mr-2"></i> Collection Trend (Last 15 Days)</span></div>
                <div class="p-4">
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-layer-group mr-2" style="color:var(--tpl-amber);"></i> By Fee Type (Month)</span></div>
                <div class="p-4">
                    @if($feeTypeCollection->isEmpty())
                        <div class="ff-empty"><i class="fas fa-chart-pie"></i> No data yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="feeTypeChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-chart-pie mr-2" style="color:var(--tpl-primary-2);"></i> By Payment Mode</span></div>
                <div class="p-4">
                    @if($paymentModeBreakdown->isEmpty())
                        <div class="ff-empty"><i class="fas fa-credit-card"></i> No collection data yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="paymentModeChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: Top Defaulters + Class Due Chart --}}
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span class="text-danger"><i class="fas fa-exclamation-triangle mr-2"></i> Top Defaulters</span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Student Name</th>
                                <th>Adm. No</th>
                                <th>@term('class')</th>
                                <th class="text-right">Total Due</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topDefaulters as $defaulter)
                            <tr>
                                <td class="font-weight-bold">{{ $defaulter->first_name }} {{ $defaulter->last_name }}</td>
                                <td>{{ $defaulter->admission_no }}</td>
                                <td>{{ $defaulter->class_name }} - {{ $defaulter->section_name }}</td>
                                <td class="text-right font-weight-bold text-danger">{{ config('school.currency_symbol') }}{{ number_format((float)$defaulter->total_due, 2) }}</td>
                                <td class="text-center">
                                    <a href="{{ route('school.collect-fees.index', ['admission_no' => $defaulter->admission_no]) }}" class="btn btn-xs btn-outline-primary" title="Collect Fees"><i class="fas fa-hand-holding-usd"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No defaulters found. Great job!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-chart-bar mr-2" style="color:var(--tpl-blue);"></i> Due vs Paid by @term('class')</span></div>
                <div class="p-4">
                    @if($classDueBreakdown->isEmpty())
                        <div class="ff-empty"><i class="fas fa-chalkboard"></i> No class-wise data yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%;">
                            <canvas id="classChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom row: Recent Payments, Upcoming Dues, Cashier Summary, Operations --}}
    <div class="row">
        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-history mr-2 text-secondary"></i> Recent</span></div>
                <div style="max-height: 280px; overflow-y:auto;">
                    @forelse($recentPayments as $p)
                    <div class="d-flex align-items-center" style="gap:12px; padding:11px 15px; border-bottom:1px solid #f1f5f9;">
                        <div class="ff-activity-icon"><i class="{{ $p['icon'] }}"></i></div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600; color:#0f172a; font-size:0.85rem;">{{ $p['name'] }}</div>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $p['meta'] }}</div>
                        </div>
                    </div>
                    @empty
                    <div class="ff-empty"><i class="fas fa-hand-holding-usd"></i> No payments yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-calendar-alt mr-2" style="color:var(--tpl-green-2);"></i> Upcoming</span></div>
                <div>
                    @forelse($upcomingDues as $due)
                    <div class="ff-op-row flex-column align-items-start">
                        <div class="w-100 d-flex justify-content-between">
                            <span class="ff-op-label font-weight-bold text-dark">{{ $due->fee_name }}</span>
                            <span class="badge badge-warning text-dark"><i class="far fa-clock"></i> {{ \Carbon\Carbon::parse($due->due_date)->format('M d') }}</span>
                        </div>
                        <div class="w-100 d-flex justify-content-between mt-1 text-sm text-muted">
                            <span>{{ $due->student_count }} Students</span>
                            <span class="font-weight-bold text-danger">{{ config('school.currency_symbol') }}{{ number_format((float)$due->total_expected, 2) }}</span>
                        </div>
                    </div>
                    @empty
                    <div class="ff-empty"><i class="fas fa-calendar-check"></i> No upcoming dues in the next 14 days.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-user-tie mr-2 text-primary"></i> Today's Cashier</span></div>
                <div>
                    @forelse($cashierSummary as $cashier)
                    <div class="ff-op-row flex-column align-items-start">
                        <div class="w-100 d-flex justify-content-between">
                            <span class="ff-op-label font-weight-bold text-dark">{{ $cashier->cashier_name }}</span>
                            <span class="font-weight-bold text-success">{{ config('school.currency_symbol') }}{{ number_format((float)$cashier->total_collected, 2) }}</span>
                        </div>
                        <div class="w-100 mt-1 text-sm text-muted">
                            <i class="fas fa-receipt mr-1"></i> {{ $cashier->receipt_count }} Receipts Processed
                        </div>
                    </div>
                    @empty
                    <div class="ff-empty"><i class="fas fa-cash-register"></i> No collections recorded today yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ff-card h-100">
                <div class="ff-section-title"><span><i class="fas fa-tasks mr-2"></i> Operations</span></div>
                <div>
                    <div class="ff-op-row">
                        <span class="ff-op-label"><i class="fas fa-layer-group mr-2" style="color:var(--tpl-primary);"></i> Fee Groups</span>
                        <a href="{{ route('school.fee-groups.index') }}" class="ff-op-value text-dark text-decoration-none">{{ number_format($feeGroupsCount) }}</a>
                    </div>
                    <div class="ff-op-row">
                        <span class="ff-op-label"><i class="fas fa-tags mr-2" style="color:var(--tpl-amber);"></i> Fee Types</span>
                        <a href="{{ route('school.fee-types.index') }}" class="ff-op-value text-dark text-decoration-none">{{ number_format($feeTypesCount) }}</a>
                    </div>
                    <div class="ff-op-row">
                        <span class="ff-op-label"><i class="fas fa-percent text-success mr-2"></i> Discounts</span>
                        <a href="{{ route('school.fee-discounts.index') }}" class="ff-op-value text-dark text-decoration-none">{{ number_format($discountsCount) }}</a>
                    </div>
                    <div class="ff-op-row">
                        <span class="ff-op-label"><i class="fas fa-globe text-warning mr-2"></i> Pending Online</span>
                        <a href="{{ route('school.online-payments.index') }}" class="ff-op-value text-dark text-decoration-none">{{ number_format($pendingOnlinePayments) }}</a>
                    </div>
                </div>
                <div class="p-3">
                    <a href="{{ route('school.collect-fees.index') }}" class="btn btn-sm btn-block" style="background:#0f172a; color:#fff;"><i class="fas fa-hand-holding-usd mr-1"></i> Collect Fees</a>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function () {
    // Pull brand/semantic colors from the tpl design tokens so charts follow
    // the panel theme (re-themeable, no hardcoded accent hexes).
    var tpl = getComputedStyle(document.documentElement);
    var tplPrimary     = (tpl.getPropertyValue('--tpl-primary') || '').trim() || '#4f46e5';
    var tplPrimarySoft = (tpl.getPropertyValue('--tpl-primary-soft') || '').trim() || '#eef2ff';
    var tplGreen       = (tpl.getPropertyValue('--tpl-green-2') || '').trim() || '#059669';
    var tplRed         = (tpl.getPropertyValue('--tpl-red') || '').trim() || '#dc2626';

    // --- Collection trend line chart ---
    var trendEl = document.getElementById('trendChart');
    if (trendEl) {
        var trendLabels = @json($trendLabels);
        var trendData = @json($trendAmounts);
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    label: 'Collection',
                    data: trendData,
                    borderColor: tplPrimary,
                    backgroundColor: tplPrimarySoft,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: tplPrimary,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return '{{ config("school.currency_symbol") }}' + ctx.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: 10 }, callback: function(v) { return '{{ config("school.currency_symbol") }}' + v.toLocaleString(); } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }

    // --- Fee Type doughnut chart ---
    var ftEl = document.getElementById('feeTypeChart');
    if (ftEl) {
        var ftLabels = @json($feeTypeCollection->pluck('label'));
        var ftData = @json($feeTypeCollection->pluck('total'));
        new Chart(ftEl, {
            type: 'doughnut',
            data: {
                labels: ftLabels,
                datasets: [{ data: ftData, backgroundColor: ['#0ea5e9','#f59e0b','#8b5cf6','#10b981','#f43f5e','#64748b','#06b6d4','#d946ef'] }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }

    // --- Payment mode doughnut chart ---
    var pmEl = document.getElementById('paymentModeChart');
    if (pmEl) {
        var pmLabels = @json($paymentModeBreakdown->pluck('label'));
        var pmData = @json($paymentModeBreakdown->pluck('total'));
        new Chart(pmEl, {
            type: 'doughnut',
            data: {
                labels: pmLabels,
                datasets: [{ data: pmData, backgroundColor: ['#059669','#0284c7','#d97706','#e11d48','#4f46e5','#14b8a6','#f97316','#6366f1'] }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
            }
        });
    }

    // --- Class-wise due vs paid bar chart ---
    var classEl = document.getElementById('classChart');
    if (classEl) {
        var classLabels = @json($classDueBreakdown->pluck('label'));
        var classPaid = @json($classDueBreakdown->pluck('paid'));
        var classDue = @json($classDueBreakdown->pluck('due'));
        new Chart(classEl, {
            type: 'bar',
            data: {
                labels: classLabels,
                datasets: [
                    { label: 'Paid', data: classPaid, backgroundColor: tplGreen, borderRadius: 4, barPercentage: 0.6 },
                    { label: 'Due', data: classDue, backgroundColor: tplRed, borderRadius: 4, barPercentage: 0.6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    x: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                    y: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }
});
</script>
@stop
