@extends('adminlte::page')

@section('title', 'Onboarding Templates')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Onboarding Templates</h3>
        <small class="text-muted">Region-aware presets for seeding new schools</small>
    </div>
    <a href="{{ route('superadmin.onboarding-templates.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus-circle mr-1"></i> New Template
    </a>
</div>
@stop

@section('content')

@if(session('success'))
    <div class="tpl-banner is-success mb-3"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="tpl-banner is-danger mb-3"><i class="fas fa-ban"></i> {{ session('error') }}</div>
@endif

<div class="tpl-banner mb-3">
    <i class="fas fa-info-circle"></i>
    Region-aware presets used to seed a school's classes, subjects, grades and fee heads during onboarding.
    A blank region means the template is offered to every school (global).
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h3 class="tpl-card-title"><i class="fas fa-layer-group"></i> All Templates</h3>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0 w-100">
            <thead>
                <tr>
                    <th>Template</th>
                    <th>Region</th>
                    <th>Board</th>
                    <th>Items</th>
                    <th>Status</th>
                    <th class="text-right" style="width:150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($templates as $template)
                    <tr>
                        <td>
                            <span class="ot-name">{{ $template->name }}</span>
                            @if($template->is_default)<span class="tpl-chip is-amber ml-1"><i class="fas fa-star mr-1"></i>Default</span>@endif
                            @if($template->description)<small class="text-muted d-block mt-1">{{ Str::limit($template->description, 80) }}</small>@endif
                        </td>
                        <td>
                            @if($template->country_code)
                                <span class="tpl-chip is-blue">{{ $template->country_code }}</span>
                            @else
                                <span class="tpl-chip is-muted">Global</span>
                            @endif
                        </td>
                        <td>{{ $template->board ?: '—' }}</td>
                        <td><span class="tpl-chip is-indigo">{{ $template->items_count }} item(s)</span></td>
                        <td>
                            <span class="tpl-chip {{ $template->is_active ? 'is-green' : 'is-muted' }}">{{ $template->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td class="text-right text-nowrap">
                            <a href="{{ route('superadmin.onboarding-templates.edit', $template) }}" class="btn tpl-btn-ghost btn-sm">
                                <i class="fas fa-pen mr-1"></i> Edit
                            </a>
                            @if(config('app.demo_mode'))
                                <button type="button" class="tpl-icon-btn" disabled title="Deleting is disabled in demo mode for security"><i class="fas fa-lock"></i></button>
                            @else
                                <form action="{{ route('superadmin.onboarding-templates.destroy', $template) }}" method="POST" class="d-inline m-0"
                                      onsubmit="return confirm('Delete template \'{{ $template->name }}\'? This cannot be undone.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-layer-group"></i></div>
                                <div class="tpl-empty-title">No templates yet</div>
                                <div class="tpl-empty-sub">Create one to get started.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($templates->hasPages())
    <div class="tpl-card-foot" style="justify-content: center;">{{ $templates->links() }}</div>
    @endif
</div>
@stop

@section('css')
<style>
    .ot-name { font-weight: 700; color: var(--tpl-text); }
</style>
@stop
