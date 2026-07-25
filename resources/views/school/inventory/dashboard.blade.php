@extends('adminlte::page')

@section('title', 'Inventory Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .inv-card {
        font-family: 'Inter', sans-serif;
        background: #fcfbf9;
        border-radius: 12px;
        border: 1px solid #eae7e1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .inv-stat-card {
        display: flex; align-items: center;
        padding: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .inv-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); border-color: #d6d2c4; }
    .inv-stat-icon {
        width: 48px; height: 48px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-right: 15px; flex-shrink: 0;
    }
    .inv-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .inv-bg-amber { background-color: #fef3c7; color: #d97706; }
    .inv-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    .inv-bg-emerald { background-color: #d1fae5; color: #059669; }
    .inv-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .inv-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .inv-stat-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1; margin-top: 5px; }
    .inv-stat-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .inv-stat-sub { font-size: 0.75rem; margin-top: 4px; }
    .inv-section-title {
        font-size: 1.1rem; font-weight: 700; color: #0f172a;
        padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
    }
    .inv-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .inv-section-title a:hover { color: #0f172a; }
    .inv-table { width: 100%; margin-bottom: 0; }
    .inv-table th { background-color: #0f172a; color: #fff; font-weight: 600; font-size: 0.72rem; text-transform: uppercase; padding: 10px 16px; border: none; letter-spacing: 0.5px; }
    .inv-table td { padding: 11px 16px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: #334155; font-size: 0.9rem; }
    .inv-table tr:last-child td { border-bottom: none; }
    .inv-table tr:hover td { background-color: #f8fafc; }
    .inv-badge { padding: 3px 9px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
    .inv-badge-warn { background-color: #fef3c7; color: #854d0e; }
    .inv-badge-danger { background-color: #fee2e2; color: #991b1b; }
    .inv-badge-ok { background-color: #dcfce7; color: #166534; }
    .inv-op-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
    .inv-op-row:last-child { border-bottom: none; }
    .inv-op-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
    .inv-op-value { font-size: 1.1rem; font-weight: 800; color: #0f172a; }
    .inv-activity-icon { width: 30px; height: 30px; border-radius: 7px; display:flex; align-items:center; justify-content:center; background:#f1f5f9; flex-shrink:0; }
    .inv-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .inv-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
</style>
@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

@php $cur = config('school.currency_symbol', '₹'); @endphp

<div class="pt-2 pb-4">
    {{-- Primary stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.inventory.items.index') }}" class="text-decoration-none">
                <div class="inv-card inv-stat-card h-100">
                    <div class="inv-stat-icon inv-bg-sky"><i class="fas fa-boxes"></i></div>
                    <div>
                        <div class="inv-stat-label">Total Items</div>
                        <div class="inv-stat-value">{{ number_format($totalItems) }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.inventory.items.index', ['stock_status' => 'low']) }}" class="text-decoration-none">
                <div class="inv-card inv-stat-card h-100" style="border-right: 4px solid #f59e0b;">
                    <div class="inv-stat-icon inv-bg-amber"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="inv-stat-label">Low Stock</div>
                        <div class="inv-stat-value">{{ number_format($lowStockCount) }}</div>
                        <div class="inv-stat-sub {{ $lowStockCount ? 'text-warning' : 'text-success' }}">{{ $lowStockCount ? 'Needs reorder' : 'All healthy' }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.inventory.items.index', ['stock_status' => 'expired']) }}" class="text-decoration-none">
                <div class="inv-card inv-stat-card h-100" style="border-right: 4px solid #e11d48;">
                    <div class="inv-stat-icon inv-bg-rose"><i class="fas fa-calendar-times"></i></div>
                    <div>
                        <div class="inv-stat-label">Expired Items</div>
                        <div class="inv-stat-value">{{ number_format($expiredCount) }}</div>
                        <div class="inv-stat-sub {{ $expiredCount ? 'text-danger' : 'text-success' }}">{{ $expiredCount ? 'Remove / write-off' : 'None expired' }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <div class="inv-card inv-stat-card h-100">
                <div class="inv-stat-icon inv-bg-emerald"><i class="fas fa-coins"></i></div>
                <div>
                    <div class="inv-stat-label">Stock Value</div>
                    <div class="inv-stat-value">{{ $cur }}{{ number_format($totalStockValue, 0) }}</div>
                    <div class="inv-stat-sub text-muted">Purchase value on hand</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Middle row: category chart + recent activity --}}
    <div class="row">
        <div class="col-lg-5">
            <div class="inv-card">
                <div class="inv-section-title"><span><i class="fas fa-chart-pie mr-2"></i> Items by Category</span></div>
                <div class="p-4">
                    @if($categoryBreakdown->isEmpty() && $uncategorisedCount == 0)
                        <div class="inv-empty"><i class="fas fa-box-open"></i> No items yet.</div>
                    @else
                        <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="inv-card">
                <div class="inv-section-title"><span><i class="fas fa-history mr-2"></i> Recent Activity</span></div>
                <div style="max-height: 305px; overflow-y:auto;">
                    @forelse($recentActivity as $a)
                    <div class="d-flex align-items-center" style="gap:12px; padding:11px 20px; border-bottom:1px solid #f1f5f9;">
                        <div class="inv-activity-icon"><i class="{{ $a['icon'] }}"></i></div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600; color:#0f172a; font-size:0.9rem;">{{ $a['item'] }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">{{ $a['label'] }}</div>
                        </div>
                        <div class="text-right">
                            <div style="font-weight:700;">{{ $a['qty'] }}</div>
                            <div class="text-muted" style="font-size:0.72rem;">{{ optional($a['at'])->diffForHumans(null, true) }} ago</div>
                        </div>
                    </div>
                    @empty
                    <div class="inv-empty"><i class="fas fa-stream"></i> No recent activity.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom row: low stock, expiring, operations --}}
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="inv-card h-100" style="border-top: 3px solid {{ $lowStockItems->count() ? '#f59e0b' : '#059669' }};">
                <div class="inv-section-title"><span><i class="fas fa-exclamation-triangle mr-2 {{ $lowStockItems->count() ? 'text-warning' : 'text-success' }}"></i> Low-Stock Items</span></div>
                <div style="max-height:300px; overflow-y:auto;">
                    @if($lowStockItems->isEmpty())
                        <div class="inv-empty"><i class="fas fa-check-circle text-success"></i> No low-stock items.</div>
                    @else
                    <table class="inv-table">
                        <thead><tr><th>Item</th><th class="text-right">Stock</th><th class="text-right">Min</th></tr></thead>
                        <tbody>
                            @foreach($lowStockItems as $item)
                            <tr>
                                <td>{{ $item->name }}<div class="text-muted" style="font-size:0.75rem;">{{ $item->category->name ?? '—' }}</div></td>
                                <td class="text-right"><span class="inv-badge inv-badge-warn">{{ $item->stock_quantity }} {{ $item->unit }}</span></td>
                                <td class="text-right">{{ $item->minimum_stock_level }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="inv-card h-100" style="border-top: 3px solid {{ $expiringSoon->count() ? '#e11d48' : '#059669' }};">
                <div class="inv-section-title"><span><i class="fas fa-calendar-alt mr-2 {{ $expiringSoon->count() ? 'text-danger' : 'text-success' }}"></i> Expiring in {{ $expiryWindow }} Days</span></div>
                <div style="max-height:300px; overflow-y:auto;">
                    @if($expiringSoon->isEmpty())
                        <div class="inv-empty"><i class="fas fa-calendar-check text-success"></i> Nothing expiring soon.</div>
                    @else
                    <table class="inv-table">
                        <thead><tr><th>Item</th><th class="text-right">Expiry</th></tr></thead>
                        <tbody>
                            @foreach($expiringSoon as $item)
                            <tr>
                                <td>{{ $item->name }}<div class="text-muted" style="font-size:0.75rem;">{{ $item->category->name ?? '—' }}</div></td>
                                <td class="text-right"><span class="inv-badge inv-badge-danger">{{ $item->expiry_date->format('d M, Y') }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="inv-card h-100">
                <div class="inv-section-title"><span><i class="fas fa-store mr-2"></i> Operations</span></div>
                <div>
                    <div class="inv-op-row">
                        <span class="inv-op-label"><i class="fas fa-file-invoice text-indigo mr-2"></i> Open Purchase Orders</span>
                        <a href="{{ route('school.inventory.purchase-orders.index') }}" class="inv-op-value text-dark text-decoration-none">{{ number_format($openPosCount) }}</a>
                    </div>
                    <div class="inv-op-row">
                        <span class="inv-op-label"><i class="fas fa-receipt text-success mr-2"></i> Sales this month</span>
                        <a href="{{ route('school.inventory.sales.index') }}" class="inv-op-value text-dark text-decoration-none">{{ $cur }}{{ number_format($salesThisMonth, 0) }}</a>
                    </div>
                    <div class="inv-op-row">
                        <span class="inv-op-label"><i class="fas fa-truck text-secondary mr-2"></i> Suppliers</span>
                        <a href="{{ route('school.inventory.suppliers.index') }}" class="inv-op-value text-dark text-decoration-none">{{ number_format($suppliersCount) }}</a>
                    </div>
                </div>
                <div class="p-3">
                    <a href="{{ route('school.inventory.sales.create') }}" class="btn btn-sm btn-block" style="background:#0f172a; color:#fff;"><i class="fas fa-cash-register mr-1"></i> Open Point of Sale</a>
                    <a href="{{ route('school.inventory.guide') }}" class="btn btn-sm btn-block btn-outline-secondary mt-2"><i class="fas fa-book-open mr-1"></i> How this module works</a>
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
    const el = document.getElementById('categoryChart');
    if (!el) return;
    const labels = @json($categoryBreakdown->pluck('name'));
    const data = @json($categoryBreakdown->pluck('items_count'));
    @if($uncategorisedCount > 0)
        labels.push('Uncategorised'); data.push({{ $uncategorisedCount }});
    @endif
    new Chart(el, {
        type: 'doughnut',
        data: { labels: labels, datasets: [{ data: data, backgroundColor: ['#0284c7','#d97706','#059669','#e11d48','#4f46e5','#14b8a6','#f97316','#6366f1','#ec4899','#64748b','#84cc16','#06b6d4'] }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
    });
});
</script>
@stop
