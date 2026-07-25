@extends('adminlte::page')

@section('title', 'Manage Schools')

@section('content_header')
@stop

@php
    // Shared row-level helpers so the desktop table and mobile cards never drift.
    $statusClass = fn($s) => match($s) {
        'inactive'  => 'warning',
        'suspended' => 'danger',
        default     => 'success',
    };

    $tabs = [
        ['label' => 'All',        'value' => 'all',       'count' => $counts['all']],
        ['label' => 'Active',     'value' => 'active',    'count' => $counts['active']],
        ['label' => 'Inactive',   'value' => 'inactive',  'count' => $counts['inactive']],
        ['label' => 'Suspended',  'value' => 'suspended', 'count' => $counts['suspended']],
        ['label' => 'Expiring',   'value' => 'expiring',  'count' => $counts['expiring']],
    ];

    $filters = [
        [
            'name'     => 'plan',
            'label'    => 'Plan',
            'options'  => $plans->pluck('name', 'id')->toArray(),
            'selected' => request('plan'),
        ],
        [
            'name'     => 'registered',
            'label'    => 'Registered',
            'options'  => ['7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', 'year' => 'Last year'],
            'selected' => request('registered'),
        ],
        [
            'name'     => 'sort',
            'label'    => 'Sort',
            'options'  => ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'name_asc' => 'Name A–Z', 'name_desc' => 'Name Z–A', 'expiry' => 'Expiry soonest'],
            'selected' => request('sort'),
        ],
    ];
@endphp

@section('content')
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h5><i class="icon fas fa-check"></i> Success!</h5>
                {!! session('success') !!}
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <x-list.shell
                    title="Manage Schools"
                    :count="$counts['all']"
                    :add-url="auth()->user()->is_restricted_admin ? null : route('superadmin.schools.create')"
                    add-label="Add New School"
                    :tabs="$tabs"
                    :active-tab="$status"
                    :filters="$filters"
                    :search-value="request('search')"
                    search-placeholder="Search name or email…"
                    :paginator="$schools"
                >
                    {{-- ===== DESKTOP TABLE ===== --}}
                    <x-slot:desktop>
                        <div class="table-responsive-md">
                            <table class="table table-hover table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>School Details</th>
                                        <th>Plan</th>
                                        <th>Status</th>
                                        <th data-toggle="tooltip" data-placement="top" title="Total rows across all direct school tables (with school_id). Linked tables via FK chain are not included — check Data Explorer for the complete count.">DB Rows <i class="fas fa-info-circle text-muted" style="font-size:.75rem"></i></th>
                                        <th>Registered</th>
                                        <th>Subscription</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($schools as $school)
                                        <tr>
                                            <td class="text-muted font-weight-bold">#{{ $school->id }}</td>
                                            <td>
                                                <span class="font-weight-bold d-block">{{ $school->name }}</span>
                                                <small class="text-muted"><i class="far fa-envelope mr-1"></i>{{ $school->email }}</small>
                                            </td>
                                            <td>
                                                @if($school->plan)
                                                    <span class="badge badge-info">{{ $school->plan->name }}</span>
                                                @else
                                                    <span class="badge badge-secondary">N/A</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-{{ $statusClass($school->status) }}">{{ ucfirst($school->status) }}</span></td>
                                            <td class="font-weight-bold">{{ number_format($school->total_rows) }}</td>
                                            <td class="text-muted">{{ $school->created_at?->format('d M, Y') ?? 'N/A' }}</td>
                                            <td class="text-muted">{{ $school->subscription_ends_at ? \Carbon\Carbon::parse($school->subscription_ends_at)->format('d M, Y') : 'N/A' }}</td>
                                            <td class="text-right">
                                                @include('superadmin.schools.partials.manage-menu', ['school' => $school, 'block' => false])
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="ls-empty">No schools found matching your filters.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-slot:desktop>

                    {{-- ===== MOBILE CARDS ===== --}}
                    <x-slot:mobile>
                        @forelse ($schools as $school)
                            <div class="ls-card">
                                <div class="ls-card-head">
                                    <div class="ls-card-titlewrap">
                                        <span class="ls-card-title">{{ $school->name }}</span>
                                        <span class="ls-card-sub"><i class="far fa-envelope mr-1"></i>{{ $school->email }}</span>
                                    </div>
                                    <span class="badge badge-{{ $statusClass($school->status) }}">{{ ucfirst($school->status) }}</span>
                                </div>
                                <div class="ls-card-meta">
                                    <div>
                                        <span class="ls-card-label">Plan</span>
                                        <span class="ls-card-value">
                                            @if($school->plan)
                                                <span class="badge badge-info">{{ $school->plan->name }}</span>
                                            @else
                                                <span class="badge badge-secondary">N/A</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">ID</span>
                                        <span class="ls-card-value">#{{ $school->id }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label" data-toggle="tooltip" title="Total rows across all direct school tables. Check Data Explorer for complete count including linked tables.">DB Rows <i class="fas fa-info-circle text-muted" style="font-size:.65rem"></i></span>
                                        <span class="ls-card-value font-weight-bold">{{ number_format($school->total_rows) }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Registered</span>
                                        <span class="ls-card-value">{{ $school->created_at?->format('d M, Y') ?? 'N/A' }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Subscription</span>
                                        <span class="ls-card-value">{{ $school->subscription_ends_at ? \Carbon\Carbon::parse($school->subscription_ends_at)->format('d M, Y') : 'N/A' }}</span>
                                    </div>
                                </div>
                                <div class="ls-card-actions">
                                    @include('superadmin.schools.partials.manage-menu', ['school' => $school, 'block' => true])
                                </div>
                            </div>
                        @empty
                            <div class="ls-empty">No schools found matching your filters.</div>
                        @endforelse
                    </x-slot:mobile>
                </x-list.shell>
            </div>
        </div>
    </div>
</div>
@stop
