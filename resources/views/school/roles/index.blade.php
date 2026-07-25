@extends('adminlte::page')
@section('title', 'Roles & Permissions')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Roles &amp; Permissions</h1>
        <div>
            <button type="button" class="btn tpl-btn-ghost mr-2" data-toggle="modal" data-target="#howItWorksModal">
                <i class="fas fa-question-circle mr-1"></i> How it Works
            </button>
            <a href="{{ route('school.roles.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add New Role</a>
        </div>
    </div>
@stop

@push('css')
<style>
    .perm-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        margin: 0 6px 6px 0;
        font-size: 12.5px;
        color: var(--tpl-text-2);
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: 12px;
        white-space: nowrap;
        cursor: default;
    }
    .perm-chip-count {
        font-size: 11px;
        font-weight: 600;
        color: var(--tpl-text-3);
    }
    .perm-chip:hover { background: var(--tpl-primary-soft); border-color: var(--tpl-primary-border); color: var(--tpl-primary); }
</style>
@endpush

@section('content')

{{-- Success / Error Messages --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
    </div>
@endif

<div class="tpl-card">
    <div class="tpl-card-body p-0 table-responsive">
        <table class="table tpl-table mb-0" style="width:100%">
            <thead>
                <tr>
                    <th style="width: 200px;">Role Name</th>
                    <th>Permissions</th>
                    <th style="width: 130px;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                @php $isSystem = in_array($role->name, $protectedRoles); @endphp
                <tr>
                    <td>
                        <strong>{{ ucfirst($role->name) }}</strong>
                        @if($isSystem)
                            <span class="tpl-chip is-amber ml-1" title="This role is required by the system and cannot be deleted or renamed.">
                                <i class="fas fa-lock mr-1"></i>System
                            </span>
                        @endif
                    </td>
                    <td>
                        @php
                            $byModule = $role->permissions->groupBy(fn($p) => explode('.', $p->name)[0]);
                            $uiLabels = config('permissions_ui.labels', []);
                        @endphp
                        @forelse($byModule->sortKeys() as $mod => $perms)
                            <span class="perm-chip" title="{{ $perms->pluck('name')->implode(', ') }}">
                                {{ $uiLabels[$mod] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', $mod)) }}
                                <span class="perm-chip-count">{{ $perms->count() }}</span>
                            </span>
                        @empty
                            <small class="text-muted">No permissions assigned</small>
                        @endforelse
                    </td>
                    <td class="text-center text-nowrap">
                        <a href="{{ route('school.roles.edit', $role->id) }}" class="btn btn-sm tpl-btn-ghost" title="Edit Permissions">
                            <i class="fas fa-pen mr-1"></i> Edit
                        </a>
                        @unless($isSystem)
                            <form action="{{ route('school.roles.destroy', $role->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Are you sure you want to delete the role: {{ $role->name }}? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tpl-icon-btn is-danger" title="Delete Role">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endunless
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- How It Works Modal -->
<div class="modal fade" id="howItWorksModal" tabindex="-1" role="dialog" aria-labelledby="howItWorksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header tpl-modal-head">
                <h5 class="modal-title font-weight-bold" id="howItWorksModalLabel">
                    <i class="fas fa-user-shield mr-2"></i> Understanding Roles &amp; Permissions
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background: var(--tpl-bg-soft);">
                <div class="tpl-card mb-3">
                    <div class="tpl-card-body">
                         <h6 class="font-weight-bold pb-2" style="color: var(--tpl-text); border-bottom: 1px solid var(--tpl-border);"><i class="fas fa-lock mr-2" style="color: var(--tpl-amber);"></i> System Roles vs. Custom Roles</h6>
                         <p class="text-sm text-muted mb-2"><strong><span class="tpl-chip is-amber"><i class="fas fa-lock mr-1"></i>System</span></strong> roles (like <code>teacher</code>, <code>accountant</code>, etc.) are permanently tied to internal dashboard logic. You cannot delete their names, but you <strong>can edit</strong> which specific permissions they have access to.</p>
                         <p class="text-sm text-muted mb-0"><strong>Custom Roles</strong> are custom labels you create yourself (e.g., <code>Transport Manager</code>) and can be freely created or destroyed.</p>
                    </div>
                </div>

                <div class="tpl-card mb-0">
                    <div class="tpl-card-body">
                         <h6 class="font-weight-bold pb-2" style="color: var(--tpl-text); border-bottom: 1px solid var(--tpl-border);"><i class="fas fa-key mr-2" style="color: var(--tpl-green);"></i> How Permissions Hook</h6>
                         <ul class="text-sm text-muted pl-3 mb-0">
                             <li class="mb-1">When you assign a Role to a Staff member, they instantly inherit <strong>all</strong> permissions attached to that role.</li>
                             <li class="mb-1"><strong>The Admin Bypass:</strong> The <code>admin</code> role overrides this entire table and automatically receives access to <strong>everything</strong>, even if a specific permission box is left unchecked in the editor.</li>
                             <li><strong>Granular Control:</strong> For tight security, create custom roles with extremely limited permissions (e.g., only checking the "Library Manage" box) and assign it to specific staff.</li>
                         </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close Guide</button>
            </div>
        </div>
    </div>
</div>
@stop
