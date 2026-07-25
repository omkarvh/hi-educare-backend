@extends('adminlte::page')

@section('title', 'HR Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .hr-card {
        font-family: 'Inter', sans-serif;
        background: #fff;
        border-radius: 12px;
        border: 1px solid var(--tpl-border);
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .hr-stat-card {
        display: flex; align-items: center;
        padding: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .hr-stat-card:hover { box-shadow: var(--tpl-shadow); border-color: var(--tpl-primary-border); }
    .hr-stat-icon {
        width: 48px; height: 48px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-right: 15px; flex-shrink: 0;
    }
    .hr-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .hr-bg-amber { background-color: #fef3c7; color: #d97706; }
    .hr-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    .hr-bg-emerald { background-color: #d1fae5; color: #059669; }
    .hr-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .hr-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .text-indigo { color: var(--tpl-primary); }
    .hr-stat-value { font-size: 1.7rem; font-weight: 800; color: var(--tpl-text); line-height: 1; margin-top: 5px; }
    .hr-stat-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .hr-stat-sub { font-size: 0.75rem; margin-top: 4px; }
    .hr-section-title {
        font-size: 1.1rem; font-weight: 700; color: var(--tpl-text);
        padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
    }
    .hr-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .hr-section-title a:hover { color: var(--tpl-text); }
    .hr-table { width: 100%; margin-bottom: 0; }
    .hr-table th { background-color: var(--tpl-text); color: #fff; font-weight: 600; font-size: 0.72rem; text-transform: uppercase; padding: 10px 16px; border: none; letter-spacing: 0.5px; }
    .hr-table td { padding: 11px 16px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: #334155; font-size: 0.9rem; }
    .hr-table tr:last-child td { border-bottom: none; }
    .hr-table tr:hover td { background-color: #f8fafc; }
    .hr-badge { padding: 3px 9px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
    .hr-badge-warn { background-color: #fef3c7; color: #854d0e; }
    .hr-badge-ok { background-color: #dcfce7; color: #166534; }
    .hr-op-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
    .hr-op-row:last-child { border-bottom: none; }
    .hr-op-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
    .hr-op-value { font-size: 1.1rem; font-weight: 800; color: var(--tpl-text); }
    .hr-activity-icon { width: 30px; height: 30px; border-radius: 7px; display:flex; align-items:center; justify-content:center; background:#f1f5f9; flex-shrink:0; }
    .hr-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .hr-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
</style>
@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

@php $cur = config('school.currency_symbol', '₹'); @endphp

<div class="pb-4">
    {{-- Primary stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.staff.index') }}" class="text-decoration-none">
                <div class="hr-card hr-stat-card h-100">
                    <div class="hr-stat-icon hr-bg-sky"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="hr-stat-label">Total Staff</div>
                        <div class="hr-stat-value">{{ number_format($totalStaff) }}</div>
                        <div class="hr-stat-sub text-muted">{{ $departmentsCount }} depts · {{ $designationCount }} roles</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.approve-leave.index') }}" class="text-decoration-none">
                <div class="hr-card hr-stat-card h-100" style="border-right: 4px solid var(--tpl-amber);">
                    <div class="hr-stat-icon hr-bg-amber"><i class="fas fa-hourglass-half"></i></div>
                    <div>
                        <div class="hr-stat-label">Pending Leaves</div>
                        <div class="hr-stat-value">{{ number_format($pendingLeaves) }}</div>
                        <div class="hr-stat-sub {{ $pendingLeaves ? 'text-warning' : 'text-success' }}">{{ $pendingLeaves ? 'Awaiting approval' : 'All cleared' }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <div class="hr-card hr-stat-card h-100">
                <div class="hr-stat-icon hr-bg-rose"><i class="fas fa-user-clock"></i></div>
                <div>
                    <div class="hr-stat-label">On Leave Today</div>
                    <div class="hr-stat-value">{{ number_format($onLeaveToday) }}</div>
                    <div class="hr-stat-sub text-muted">{{ $presentToday }} present · {{ $absentToday }} absent</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.loans.index') }}" class="text-decoration-none">
                <div class="hr-card hr-stat-card h-100">
                    <div class="hr-stat-icon hr-bg-emerald"><i class="fas fa-hand-holding-usd"></i></div>
                    <div>
                        <div class="hr-stat-label">Active Loans</div>
                        <div class="hr-stat-value">{{ number_format($activeLoans) }}</div>
                        <div class="hr-stat-sub text-muted">{{ $cur }}{{ number_format($loanOutstanding, 0) }} outstanding</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Middle row: department chart + recent activity --}}
    <div class="row">
        <div class="col-lg-5">
            <div class="hr-card">
                <div class="hr-section-title"><span><i class="fas fa-chart-pie mr-2"></i> Staff by Department</span></div>
                <div class="p-4">
                    @if($departmentBreakdown->isEmpty())
                        <div class="hr-empty"><i class="fas fa-users"></i> No staff yet.</div>
                    @else
                        <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="departmentChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="hr-card">
                <div class="hr-section-title"><span><i class="fas fa-history mr-2"></i> Recent Activity</span></div>
                <div style="max-height: 305px; overflow-y:auto;">
                    @forelse($recentActivity as $a)
                    <div class="d-flex align-items-center" style="gap:12px; padding:11px 20px; border-bottom:1px solid #f1f5f9;">
                        <div class="hr-activity-icon"><i class="{{ $a['icon'] }}"></i></div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600; color: var(--tpl-text); font-size:0.9rem;">{{ $a['name'] }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">{{ $a['label'] }} · {{ $a['meta'] }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-muted" style="font-size:0.72rem;">{{ optional($a['at'])->diffForHumans(null, true) }} ago</div>
                        </div>
                    </div>
                    @empty
                    <div class="hr-empty"><i class="fas fa-stream"></i> No recent activity.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom row: pending leaves, upcoming events, operations --}}
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="hr-card h-100" style="border-top: 3px solid {{ $pendingLeaveRequests->count() ? 'var(--tpl-amber)' : 'var(--tpl-green)' }};">
                <div class="hr-section-title">
                    <span><i class="fas fa-hourglass-half mr-2 {{ $pendingLeaveRequests->count() ? 'text-warning' : 'text-success' }}"></i> Pending Leave Requests</span>
                    <a href="{{ route('school.approve-leave.index') }}">View all</a>
                </div>
                <div style="max-height:300px; overflow-y:auto;">
                    @if($pendingLeaveRequests->isEmpty())
                        <div class="hr-empty"><i class="fas fa-check-circle text-success"></i> No pending requests.</div>
                    @else
                    <table class="hr-table">
                        <thead><tr><th>Staff</th><th>Type</th><th class="text-right">Days</th></tr></thead>
                        <tbody>
                            @foreach($pendingLeaveRequests as $req)
                            <tr>
                                <td>{{ $req->staff->user->name ?? 'Unknown' }}
                                    <div class="text-muted" style="font-size:0.75rem;">{{ optional($req->start_date)->format('d M') }} – {{ optional($req->end_date)->format('d M') }}</div>
                                </td>
                                <td>{{ $req->leaveType->name ?? '—' }}</td>
                                <td class="text-right"><span class="hr-badge hr-badge-warn">{{ rtrim(rtrim(number_format((float) $req->requested_days, 1), '0'), '.') }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="hr-card h-100">
                <div class="hr-section-title"><span><i class="fas fa-birthday-cake mr-2 text-rose" style="color:#e11d48;"></i> Upcoming ({{ $windowDays }} days)</span></div>
                <div style="max-height:300px; overflow-y:auto;">
                    @if($upcomingBirthdays->isEmpty() && $upcomingAnniversaries->isEmpty())
                        <div class="hr-empty"><i class="fas fa-calendar-day"></i> Nothing in the next {{ $windowDays }} days.</div>
                    @else
                        @foreach($upcomingBirthdays as $b)
                        <div class="hr-op-row">
                            <span class="hr-op-label"><i class="fas fa-birthday-cake mr-2" style="color:#e11d48;"></i> {{ $b['name'] }}
                                <div class="text-muted" style="font-size:0.72rem; font-weight:400; margin-left:24px;">Birthday</div>
                            </span>
                            <span class="text-muted" style="font-size:0.8rem;">{{ $b['date']->format('d M') }}</span>
                        </div>
                        @endforeach
                        @foreach($upcomingAnniversaries as $a)
                        <div class="hr-op-row">
                            <span class="hr-op-label"><i class="fas fa-award mr-2 text-indigo"></i> {{ $a['name'] }}
                                <div class="text-muted" style="font-size:0.72rem; font-weight:400; margin-left:24px;">Work anniversary · {{ $a['meta'] }}</div>
                            </span>
                            <span class="text-muted" style="font-size:0.8rem;">{{ $a['date']->format('d M') }}</span>
                        </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="hr-card h-100">
                <div class="hr-section-title"><span><i class="fas fa-tasks mr-2"></i> Operations</span></div>
                <div>
                    <div class="hr-op-row">
                        <span class="hr-op-label"><i class="fas fa-money-check-alt text-indigo mr-2"></i> Unpaid Payslips</span>
                        <a href="{{ route('school.payroll.index') }}" class="hr-op-value text-dark text-decoration-none">{{ number_format($unpaidPayslips) }}</a>
                    </div>
                    <div class="hr-op-row">
                        <span class="hr-op-label"><i class="fas fa-coins text-warning mr-2"></i> Unpaid Payroll Value</span>
                        <span class="hr-op-value">{{ $cur }}{{ number_format($unpaidPayrollAmount, 0) }}</span>
                    </div>
                    <div class="hr-op-row">
                        <span class="hr-op-label"><i class="fas fa-clipboard-check text-success mr-2"></i> Attendance Marked Today</span>
                        <a href="{{ route('school.staff-attendance.index') }}" class="hr-op-value text-dark text-decoration-none">{{ number_format($markedToday) }}</a>
                    </div>
                    <div class="hr-op-row">
                        <span class="hr-op-label"><i class="fas fa-sitemap text-secondary mr-2"></i> Departments / Roles</span>
                        <a href="{{ route('school.departments.index') }}" class="hr-op-value text-dark text-decoration-none">{{ number_format($departmentsCount) }} / {{ number_format($designationCount) }}</a>
                    </div>
                </div>
                <div class="p-3">
                    <a href="{{ route('school.payroll.index') }}" class="btn btn-sm btn-block" style="background: var(--tpl-grad); color:#fff;"><i class="fas fa-file-invoice-dollar mr-1"></i> Run / View Payroll</a>
                    <a href="{{ route('school.staff-id-card.index') }}" class="btn btn-sm btn-block btn-outline-secondary mt-2"><i class="fas fa-id-card mr-1"></i> Generate ID Cards</a>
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
    const el = document.getElementById('departmentChart');
    if (!el) return;
    const labels = @json($departmentBreakdown->pluck('label'));
    const data = @json($departmentBreakdown->pluck('total'));
    new Chart(el, {
        type: 'doughnut',
        data: { labels: labels, datasets: [{ data: data, backgroundColor: ['#0284c7','#d97706','#059669','#e11d48','#4f46e5','#14b8a6','#f97316','#6366f1','#ec4899','#64748b','#84cc16','#06b6d4'] }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
    });
});
</script>
@stop
