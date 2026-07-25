@extends('adminlte::page')

@section('title', 'Manage Team')

@section('content_header')
@stop

@php
    $tabs = [
        ['label' => 'All',        'value' => 'all',        'count' => $counts['all']],
        ['label' => 'Root',       'value' => 'root',       'count' => $counts['root']],
        ['label' => 'Group Admin', 'value' => 'restricted', 'count' => $counts['restricted']],
    ];

    $filters = [
        [
            'name'     => 'sort',
            'label'    => 'Sort',
            'options'  => ['name_asc' => 'Name A–Z', 'name_desc' => 'Name Z–A', 'newest' => 'Newest first', 'oldest' => 'Oldest first'],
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
                    title="Superadmin Team"
                    :count="$counts['all']"
                    :add-url="route('superadmin.team.create')"
                    add-label="Add Team Member"
                    :tabs="$tabs"
                    :active-tab="$role"
                    tab-param="role"
                    :filters="$filters"
                    :search-value="request('search')"
                    search-placeholder="Search name or email…"
                    :paginator="$admins"
                >
                    <x-slot:actions>
                        <button type="button" class="btn btn-sm btn-outline-info shadow-sm" data-toggle="modal" data-target="#rolesGuideModal">
                            <i class="fas fa-question-circle mr-1"></i> Quick Guide
                        </button>
                    </x-slot:actions>

                    {{-- ===== DESKTOP TABLE ===== --}}
                    <x-slot:desktop>
                        <div class="table-responsive-md">
                            <table class="table table-hover table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Schools</th>
                                        <th>Created</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($admins as $admin)
                                        <tr>
                                            <td class="text-muted font-weight-bold">#{{ $admin->id }}</td>
                                            <td>
                                                <strong>{{ $admin->name }}</strong>
                                                @if($admin->id === auth()->id())<span class="badge badge-info ml-1">You</span>@endif
                                            </td>
                                            <td>{{ $admin->email }}</td>
                                            <td>
                                                @if($admin->is_restricted_admin)
                                                    <span class="badge badge-warning shadow-none">Group Admin</span>
                                                @else
                                                    <span class="badge badge-success shadow-none">Root</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($admin->is_restricted_admin)
                                                    <span class="badge badge-primary shadow-none">{{ $admin->managed_schools_count }} {{ Str::plural('branch', $admin->managed_schools_count) }}</span>
                                                @else
                                                    <span class="text-muted small">Global Access</span>
                                                @endif
                                            </td>
                                            <td class="text-muted">{{ optional($admin->created_at)->format('d M Y') ?? 'N/A' }}</td>
                                            <td class="text-right">
                                                @include('superadmin.team.partials.manage-menu', ['admin' => $admin, 'block' => false])
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="ls-empty">No team members found matching your filters.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-slot:desktop>

                    {{-- ===== MOBILE CARDS ===== --}}
                    <x-slot:mobile>
                        @forelse($admins as $admin)
                            <div class="ls-card">
                                <div class="ls-card-head">
                                    <div class="ls-card-titlewrap">
                                        <span class="ls-card-title">
                                            {{ $admin->name }}
                                            @if($admin->id === auth()->id())<span class="badge badge-info ml-1">You</span>@endif
                                        </span>
                                        <span class="ls-card-sub"><i class="far fa-envelope mr-1"></i>{{ $admin->email }}</span>
                                    </div>
                                    @if($admin->is_restricted_admin)
                                        <span class="badge badge-warning">Group Admin</span>
                                    @else
                                        <span class="badge badge-success">Root</span>
                                    @endif
                                </div>
                                <div class="ls-card-meta">
                                    <div>
                                        <span class="ls-card-label">ID</span>
                                        <span class="ls-card-value">#{{ $admin->id }}</span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Schools</span>
                                        <span class="ls-card-value">
                                            @if($admin->is_restricted_admin)
                                                {{ $admin->managed_schools_count }} {{ Str::plural('branch', $admin->managed_schools_count) }}
                                            @else
                                                Global access
                                            @endif
                                        </span>
                                    </div>
                                    <div>
                                        <span class="ls-card-label">Created</span>
                                        <span class="ls-card-value">{{ optional($admin->created_at)->format('d M Y') ?? 'N/A' }}</span>
                                    </div>
                                </div>
                                <div class="ls-card-actions">
                                    @include('superadmin.team.partials.manage-menu', ['admin' => $admin, 'block' => true])
                                </div>
                            </div>
                        @empty
                            <div class="ls-empty">No team members found matching your filters.</div>
                        @endforelse
                    </x-slot:mobile>
                </x-list.shell>
            </div>
        </div>
    </div>
</div>

{{-- Roles Guide Modal --}}
<div class="modal fade" id="rolesGuideModal" tabindex="-1" role="dialog" aria-labelledby="rolesGuideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="rolesGuideModalLabel">
                    <i class="fas fa-shield-alt mr-2 text-info"></i> Security Roles Reference
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-6 mb-4 mb-md-0">
                        <div class="p-3 bg-light rounded-lg border-left border-success" style="border-left-width: 4px !important;">
                            <span class="badge badge-success mb-2 px-3 py-2">Root Superadmin</span>
                            <p class="text-dark font-weight-bold mb-1">Full System Access</p>
                            <p class="text-muted small mb-0">Unrestricted control over billing, server configurations, and oversight of all school instances across the entire platform.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-lg border-left border-warning" style="border-left-width: 4px !important;">
                            <span class="badge badge-warning mb-2 px-3 py-2">Group Admin</span>
                            <p class="text-dark font-weight-bold mb-1">Scoped to assigned branches</p>
                            <p class="text-muted small mb-0">Sees and manages only the schools assigned to them, across all modules. Cannot reach platform settings, billing configuration, the server tools, or create new schools.</p>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="font-weight-bold text-dark mb-3">
                    <i class="fas fa-sitemap text-primary mr-2"></i>Using Group Admin for multi-branch schools
                </h6>
                <p class="text-muted small">
                    A Group Admin assigned to several schools behaves like the head-office
                    account of a multi-branch institution: one login, one
                    <strong>Branch Overview</strong> dashboard comparing every branch, and full
                    day-to-day control inside each one. Typical setups:
                </p>
                <ul class="text-muted small mb-0 pl-3">
                    <li class="mb-2"><strong>Chain / trust owner</strong> — one account over all campuses of the same institution.</li>
                    <li class="mb-2"><strong>Regional manager</strong> — one account per region, each holding that region's branches.</li>
                    <li class="mb-2"><strong>Franchise operator</strong> — a partner running their own branches without seeing other franchisees.</li>
                    <li class="mb-2"><strong>Reseller / channel partner</strong> — sees only the schools they onboarded.</li>
                    <li><strong>Internal support staff</strong> — scoped to the accounts they are assigned to support.</li>
                </ul>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">Close Guide</button>
            </div>
        </div>
    </div>
</div>
@stop
