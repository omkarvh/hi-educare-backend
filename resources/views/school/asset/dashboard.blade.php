@extends('adminlte::page')

@section('title', 'Asset Dashboard')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'dashboard'])

@php $cur = school_currency_symbol(); @endphp

{{-- Stat cards --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-indigo">
            <div class="inner">
                <h3>{{ number_format($totalAssets) }}</h3>
                <p>Total Assets</p>
            </div>
            <div class="icon"><i class="fas fa-cubes"></i></div>
            <a href="{{ route('school.assets.assets.index') }}" class="small-box-footer">View register <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3 style="font-size:1.8rem;">{{ $cur }}{{ number_format($totalCost, 0) }}</h3>
                <p>Acquisition Value</p>
            </div>
            <div class="icon"><i class="fas fa-rupee-sign"></i></div>
            <span class="small-box-footer">&nbsp;</span>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-teal">
            <div class="inner">
                <h3 style="font-size:1.8rem;">{{ $cur }}{{ number_format($bookValue, 0) }}</h3>
                <p>Current Book Value</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
            <span class="small-box-footer">After depreciation</span>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ number_format($underMaintenance) }}</h3>
                <p>Under Maintenance</p>
            </div>
            <div class="icon"><i class="fas fa-tools"></i></div>
            @can('asset.maintenance.manage')
                <a href="{{ route('school.assets.maintenance.index') }}" class="small-box-footer">
                    {{ $openWorkOrders }} open · {{ $maintenanceOverdue }} overdue <i class="fas fa-arrow-circle-right"></i>
                </a>
            @else
                <span class="small-box-footer">&nbsp;</span>
            @endcan
        </div>
    </div>
</div>

{{-- Maintenance due / overdue --}}
@can('asset.maintenance.manage')
@if($dueSchedules->count())
<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-tools mr-1 text-warning"></i> Maintenance Due &amp; Overdue</h3>
        <div class="card-tools"><a href="{{ route('school.assets.maintenance.index') }}" class="btn btn-tool"><i class="fas fa-arrow-right"></i></a></div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height:260px;">
        <table class="table table-sm mb-0">
            <thead><tr><th>Asset</th><th>Task</th><th>Type</th><th class="text-right">Due</th></tr></thead>
            <tbody>
                @foreach($dueSchedules as $s)
                    <tr class="{{ $s->is_overdue ? 'table-danger' : 'table-warning' }}">
                        <td>{{ $s->asset->name ?? '—' }}</td>
                        <td>{{ $s->title }}</td>
                        <td>{{ ucfirst($s->maintenance_type) }}</td>
                        <td class="text-right">
                            {{ optional($s->next_due_date)->format('d M Y') }}
                            @if($s->is_overdue)<span class="badge badge-danger ml-1">overdue</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endcan

{{-- Status breakdown chips --}}
<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-layer-group mr-1"></i> By Status</h3></div>
    <div class="card-body">
        <div class="d-flex flex-wrap" style="gap:10px;">
            @foreach(config('asset.statuses') as $key => $label)
                <span class="badge badge-pill px-3 py-2 {{ $key === 'disposed' || $key === 'lost' ? 'badge-secondary' : ($key === 'under_maintenance' ? 'badge-warning' : ($key === 'in_use' ? 'badge-primary' : 'badge-light')) }}"
                      style="font-size:0.85rem;">
                    {{ $label }}: <strong>{{ number_format($statusCounts[$key] ?? 0) }}</strong>
                </span>
            @endforeach
        </div>
    </div>
</div>

<div class="row">
    {{-- Category breakdown --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-tags mr-1"></i> Assets by Category</h3></div>
            <div class="card-body table-responsive p-0" style="max-height:340px;">
                <table class="table table-sm table-striped mb-0">
                    <thead><tr><th>Category</th><th class="text-right">Assets</th></tr></thead>
                    <tbody>
                        @forelse($categoryBreakdown as $cat)
                            <tr>
                                <td>{{ $cat->name }}</td>
                                <td class="text-right">{{ number_format($cat->assets_count) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">No categories yet.</td></tr>
                        @endforelse
                        @if($uncategorised > 0)
                            <tr class="text-muted"><td><em>Uncategorised</em></td><td class="text-right">{{ number_format($uncategorised) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Warranty expiring soon --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-shield-alt mr-1 text-warning"></i> Warranty Expiring (next {{ $warrantyWindow }} days)</h3>
            </div>
            <div class="card-body table-responsive p-0" style="max-height:340px;">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Asset</th><th>Tag</th><th class="text-right">Expires</th></tr></thead>
                    <tbody>
                        @forelse($warrantyExpiring as $a)
                            <tr>
                                <td><a href="{{ route('school.assets.assets.show', $a) }}">{{ $a->name }}</a></td>
                                <td><code>{{ $a->asset_tag }}</code></td>
                                <td class="text-right text-danger">{{ optional($a->warranty_expiry_date)->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No warranties expiring soon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Recently registered --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-plus-circle mr-1"></i> Recently Registered</h3></div>
            <div class="card-body table-responsive p-0" style="max-height:360px;">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Tag</th><th>Asset</th><th>Category</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentAssets as $a)
                            <tr>
                                <td><code>{{ $a->asset_tag }}</code></td>
                                <td><a href="{{ route('school.assets.assets.show', $a) }}">{{ $a->name }}</a></td>
                                <td>{{ $a->category->name ?? '—' }}</td>
                                <td><span class="badge badge-light">{{ $a->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">
                                No assets yet. <a href="{{ route('school.assets.assets.create') }}">Register your first asset</a>.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Activity timeline --}}
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-1"></i> Recent Activity</h3></div>
            <div class="card-body p-0" style="max-height:360px; overflow-y:auto;">
                <ul class="list-group list-group-flush">
                    @forelse($recentActivity as $m)
                        <li class="list-group-item py-2">
                            <i class="fas fa-circle-notch text-muted mr-1" style="font-size:0.6rem;"></i>
                            <strong>{{ $m->type_label }}</strong>
                            — {{ $m->asset->name ?? 'Deleted asset' }}
                            <span class="float-right text-muted small">{{ $m->moved_at?->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-4">No activity yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
