@extends('adminlte::page')

@section('title', 'Asset · ' . $asset->asset_tag)

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'assets'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
@endif

@php $cur = school_currency_symbol(); @endphp

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-cube mr-1"></i> {{ $asset->name }}
                    <span class="badge {{ $asset->is_locked ? 'badge-secondary' : 'badge-info' }} ml-2">{{ $asset->status_label }}</span>
                </h3>
                <div>
                    <a href="{{ route('school.assets.assets.tag', $asset) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fas fa-qrcode mr-1"></i> Tag</a>
                    <a href="{{ route('school.assets.assets.edit', $asset) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit mr-1"></i> Edit</a>
                    @can('asset.disposal.manage')
                        @unless($asset->is_locked)
                            <a href="{{ route('school.assets.disposals.index', ['asset' => $asset->id]) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-recycle mr-1"></i> Dispose</a>
                        @endunless
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @if($asset->image_url)
                        <div class="col-md-3 text-center mb-3">
                            <img src="{{ $asset->image_url }}" alt="asset" class="img-fluid rounded" style="max-height:140px;">
                        </div>
                    @endif
                    <div class="col-md-{{ $asset->image_url ? 9 : 12 }}">
                        <table class="table table-sm mb-0">
                            <tr><th width="35%">Asset Tag</th><td><code>{{ $asset->asset_tag }}</code></td></tr>
                            <tr><th>Category</th><td>{{ $asset->category->name ?? '—' }}</td></tr>
                            <tr><th>Brand / Model</th><td>{{ trim(($asset->brand ?? '') . ' ' . ($asset->model_number ?? '')) ?: '—' }}</td></tr>
                            <tr><th>Serial Number</th><td>{{ $asset->serial_number ?? '—' }}</td></tr>
                            <tr><th>Quantity</th><td>{{ $asset->quantity }}</td></tr>
                            <tr><th>Condition</th><td>{{ $asset->condition_label }}</td></tr>
                            <tr><th>Location</th><td>{{ $asset->location ?? '—' }}</td></tr>
                        </table>
                    </div>
                </div>
                @if($asset->description)<p class="mt-3 mb-0 text-muted">{{ $asset->description }}</p>@endif
            </div>
        </div>

        {{-- Lifecycle timeline --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-1"></i> Lifecycle Timeline</h3></div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse($asset->movements as $m)
                        <li class="list-group-item">
                            <strong>{{ $m->type_label }}</strong>
                            @if($m->to_location) <span class="text-muted">→ {{ $m->to_location }}</span>@endif
                            @if($m->remarks) <span class="text-muted">· {{ $m->remarks }}</span>@endif
                            <span class="float-right text-muted small">
                                {{ $m->moved_at?->format('d M Y, H:i') }}
                                @if($m->mover)· {{ $m->mover->name }}@endif
                            </span>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-3">No movement history.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Custody --}}
        @can('asset.assignments.manage')
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-people-carry mr-1"></i> Custody</h3></div>
            <div class="card-body">
                @if($asset->currentAssignment)
                    <p class="mb-1">
                        Held by <strong>{{ $asset->currentAssignment->assignee_name }}</strong>
                        <span class="badge badge-light">{{ $asset->currentAssignment->assignable_type_label }}</span>
                    </p>
                    <p class="text-muted small mb-2">
                        Since {{ optional($asset->currentAssignment->assigned_date)->format('d M Y') }}
                        @if($asset->currentAssignment->expected_return_date)
                            · due {{ $asset->currentAssignment->expected_return_date->format('d M Y') }}
                        @endif
                    </p>
                    <a href="{{ route('school.assets.assignments.index') }}" class="btn btn-sm btn-outline-primary btn-block">
                        Manage in Allocations
                    </a>
                @elseif($asset->is_locked)
                    <p class="text-muted mb-0">This asset is {{ $asset->status_label }} and cannot be allocated.</p>
                @else
                    <p class="text-muted mb-2">Currently in store — not allocated.</p>
                    <a href="{{ route('school.assets.assignments.index', ['asset' => $asset->id]) }}" class="btn btn-sm btn-ast-primary btn-block">
                        <i class="fas fa-plus mr-1"></i> Allocate this Asset
                    </a>
                @endif
            </div>
        </div>
        @endcan

        {{-- Financial --}}
        <div class="card card-outline card-teal">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-coins mr-1"></i> Financial</h3>
                @can('asset.depreciation.manage')
                    @if($asset->depreciation_method !== 'none')
                        <a href="{{ route('school.assets.assets.depreciation', $asset) }}" class="btn btn-xs btn-outline-teal">Depreciation schedule</a>
                    @endif
                @endcan
            </div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th>Purchase Cost</th><td class="text-right">{{ $cur }}{{ number_format($asset->purchase_cost, 2) }}</td></tr>
                    <tr><th>Accumulated Dep.</th><td class="text-right">{{ $cur }}{{ number_format($asset->accumulated_depreciation, 2) }}</td></tr>
                    <tr class="font-weight-bold"><th>Book Value</th><td class="text-right">{{ $cur }}{{ number_format($asset->book_value, 2) }}</td></tr>
                    <tr><th>Method</th><td class="text-right">{{ config('asset.depreciation_methods.' . $asset->depreciation_method) }}</td></tr>
                    <tr><th>Purchase Date</th><td class="text-right">{{ optional($asset->purchase_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th>Supplier</th><td class="text-right">{{ $asset->supplier->name ?? '—' }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Maintenance --}}
        @can('asset.maintenance.manage')
        <div class="card card-outline card-warning">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-tools mr-1"></i> Maintenance</h3>
                @unless($asset->is_locked)
                    <a href="{{ route('school.assets.maintenance.index', ['asset' => $asset->id]) }}" class="btn btn-xs btn-outline-warning">Log</a>
                @endunless
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse($asset->maintenances as $m)
                        <li class="list-group-item py-2 small">
                            <span class="badge {{ ['scheduled' => 'badge-secondary', 'in_progress' => 'badge-warning', 'completed' => 'badge-success', 'cancelled' => 'badge-dark'][$m->status] ?? 'badge-light' }}">{{ $m->status_label }}</span>
                            {{ ucfirst($m->maintenance_type) }}
                            <span class="float-right text-muted">{{ optional($m->reported_date)->format('d M Y') }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-3 small">No maintenance recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        @endcan

        {{-- Warranty / insurance --}}
        <div class="card card-outline card-warning">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-shield-alt mr-1"></i> Warranty & Insurance</h3></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th>Warranty</th><td class="text-right">{{ $asset->warranty_provider ?? '—' }}</td></tr>
                    <tr>
                        <th>Expires</th>
                        <td class="text-right">
                            {{ optional($asset->warranty_expiry_date)->format('d M Y') ?? '—' }}
                            @if($asset->is_warranty_expiring)<span class="badge badge-warning ml-1">soon</span>@endif
                        </td>
                    </tr>
                    <tr><th>Insured</th><td class="text-right">{{ $asset->is_insured ? 'Yes' : 'No' }}</td></tr>
                    @if($asset->is_insured)
                        <tr><th>Insurer</th><td class="text-right">{{ $asset->insurance_provider ?? '—' }}</td></tr>
                        <tr><th>Policy Expiry</th><td class="text-right">{{ optional($asset->insurance_expiry_date)->format('d M Y') ?? '—' }}</td></tr>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@stop
