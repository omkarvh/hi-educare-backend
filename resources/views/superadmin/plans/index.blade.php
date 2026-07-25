@extends('adminlte::page')

@section('title', 'Manage Subscription Plans')

@section('content_header')
@stop

@php
    $tabs = [
        ['label' => 'All',     'value' => 'all',     'count' => $counts['all']],
        ['label' => 'Paid',    'value' => 'paid',    'count' => $counts['paid']],
        ['label' => 'Trial',   'value' => 'trial',   'count' => $counts['trial']],
        ['label' => 'Popular', 'value' => 'popular', 'count' => $counts['popular']],
    ];

    $filters = [
        [
            'name'     => 'sort',
            'label'    => 'Sort',
            'options'  => ['name_asc' => 'Name A–Z', 'name_desc' => 'Name Z–A', 'price_low' => 'Price low–high', 'price_high' => 'Price high–low'],
            'selected' => request('sort'),
        ],
    ];

    $storage = fn($mb) => $mb >= 1024 ? round($mb / 1024, 1) . ' GB' : $mb . ' MB';
@endphp

@section('content')
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h5><i class="icon fas fa-check"></i> Success!</h5>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                {{ session('error') }}
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <x-list.shell
                    title="Subscription Plans"
                    :count="$counts['all']"
                    :add-url="route('superadmin.plans.create')"
                    add-label="Add New Plan"
                    :tabs="$tabs"
                    :active-tab="$type"
                    tab-param="type"
                    :filters="$filters"
                    :search-value="request('search')"
                    search-placeholder="Search plans…"
                    :paginator="$plans"
                >
                    {{-- ===== DESKTOP TABLE ===== --}}
                    <x-slot:desktop>
                        <div class="table-responsive-md">
                            <table class="table table-hover table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Plan Name</th>
                                        <th>Type</th>
                                        <th>Max Students</th>
                                        <th>Storage</th>
                                        <th>Monthly Price</th>
                                        <th>Yearly Price</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($plans as $plan)
                                        <tr>
                                            <td class="text-muted font-weight-bold">#{{ $plan->id }}</td>
                                            <td>
                                                <span class="font-weight-bold d-block text-dark">{{ $plan->name }}</span>
                                                @if($plan->is_popular)<span class="badge badge-warning"><i class="fas fa-star mr-1"></i>Popular</span>@endif
                                            </td>
                                            <td>
                                                @if($plan->is_trial)
                                                    <span class="badge badge-primary"><i class="fas fa-magic mr-1"></i>Trial · {{ $plan->trial_days }} days</span>
                                                @else
                                                    <span class="badge badge-success">Paid</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-info shadow-none">{{ number_format($plan->max_students) }} Students</span></td>
                                            <td><span class="text-muted small">{{ $storage($plan->storage_limit_mb) }}</span></td>
                                            <td><span class="text-success font-weight-bold">{{ platform_currency_symbol() }}{{ number_format($plan->price_monthly, 2) }}</span></td>
                                            <td><span class="text-success font-weight-bold">{{ platform_currency_symbol() }}{{ number_format($plan->price_yearly, 2) }}</span></td>
                                            <td class="text-right">
                                                @include('superadmin.plans.partials.manage-menu', ['plan' => $plan, 'block' => false])
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="ls-empty">No subscription plans found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-slot:desktop>

                    {{-- ===== MOBILE CARDS ===== --}}
                    <x-slot:mobile>
                        @forelse ($plans as $plan)
                            <div class="ls-card">
                                <div class="ls-card-head">
                                    <div class="ls-card-titlewrap">
                                        <span class="ls-card-title">
                                            {{ $plan->name }}
                                            @if($plan->is_popular)<i class="fas fa-star text-warning ml-1" title="Popular"></i>@endif
                                        </span>
                                        <span class="ls-card-sub">Plan #{{ $plan->id }}</span>
                                    </div>
                                    @if($plan->is_trial)
                                        <span class="badge badge-primary"><i class="fas fa-magic mr-1"></i>Trial</span>
                                    @else
                                        <span class="badge badge-success">Paid</span>
                                    @endif
                                </div>
                                <div class="ls-card-meta">
                                    <div>
                                        <span class="ls-card-label">Max Students</span>
                                        <span class="ls-card-value">{{ number_format($plan->max_students) }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Storage</span>
                                        <span class="ls-card-value">{{ $storage($plan->storage_limit_mb) }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Monthly</span>
                                        <span class="ls-card-value text-success">{{ platform_currency_symbol() }}{{ number_format($plan->price_monthly, 2) }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Yearly</span>
                                        <span class="ls-card-value text-success">{{ platform_currency_symbol() }}{{ number_format($plan->price_yearly, 2) }}</span>
                                    </div>
                                </div>
                                <div class="ls-card-actions">
                                    @include('superadmin.plans.partials.manage-menu', ['plan' => $plan, 'block' => true])
                                </div>
                            </div>
                        @empty
                            <div class="ls-empty">No subscription plans found.</div>
                        @endforelse
                    </x-slot:mobile>
                </x-list.shell>
            </div>
        </div>
    </div>
</div>
@stop
