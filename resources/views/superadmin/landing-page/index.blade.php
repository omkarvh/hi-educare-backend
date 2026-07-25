@extends('adminlte::page')
@section('title', 'Visual Builder')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Visual Builder</h3>
        <small class="text-muted">Your landing page, block by block — drag to reorder, changes go live immediately</small>
    </div>
    <div class="d-flex align-items-center">
        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn tpl-btn-ghost mr-2">
            <i class="fas fa-external-link-alt mr-1"></i> Preview Site
        </a>
        <form action="{{ route('superadmin.landingpage.toggle_visibility') }}" method="POST" class="d-inline mr-2">
            @csrf
            @if(isset($isDisabled) && $isDisabled)
                <button type="submit" class="btn tpl-btn-ghost" style="color: #16a34a !important; border-color: #bbf7d0;"><i class="fas fa-check-circle mr-1"></i> Enable Landing Page</button>
            @else
                <button type="submit" class="btn tpl-btn-ghost" style="color: #dc2626 !important; border-color: #fecaca;"><i class="fas fa-ban mr-1"></i> Disable Landing Page</button>
            @endif
        </form>
        <a href="{{ route('superadmin.landingpage.create') }}" class="btn tpl-btn-designer">
            <i class="fas fa-plus mr-1"></i> Add New Section
        </a>
    </div>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

@if(isset($isDisabled) && $isDisabled)
    <div class="alert alert-warning py-2"><i class="fas fa-eye-slash mr-1"></i> The landing page is currently <strong>disabled</strong> — visitors are redirected to the login page.</div>
@endif

<div class="lp-section-list" id="sortable-sections">
    @forelse($sections as $section)
    <div class="tpl-manage-card lp-section-row" data-id="{{ $section->id }}">
        <div class="lp-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
        <div class="lp-row-main">
            <div class="lp-row-title">{{ $section->title }}</div>
            <div class="mt-1">
                @php $typeClass = \App\Landing\SectionRegistry::find($section->section_type); @endphp
                <span class="tpl-type-chip is-cat">{{ $typeClass ? $typeClass::label() : ucfirst(str_replace('_', ' ', $section->section_type)) }}</span>
                @if($section->anchor)
                    <span class="tpl-type-chip is-muted" title="Menu links can point here">/#{{ $section->anchor }}</span>
                @endif
            </div>
        </div>
        <div class="lp-row-actions">
            <form action="{{ route('superadmin.landingpage.update', $section->id) }}" method="POST" class="m-0 d-inline-flex align-items-center" title="{{ $section->is_visible ? 'Visible on the site' : 'Hidden from the site' }}">
                @csrf @method('PUT')
                <input type="hidden" name="is_visible" value="{{ $section->is_visible ? 0 : 1 }}">
                <label class="tpl-switch m-0">
                    <input type="checkbox" {{ $section->is_visible ? 'checked' : '' }} onchange="this.closest('form').submit()">
                    <span class="slider"></span>
                </label>
            </form>
            <a href="{{ route('superadmin.landingpage.edit', $section->id) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
            <form action="{{ route('superadmin.landingpage.destroy', $section->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this section permanently?')">
                @csrf @method('DELETE')
                <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    @empty
    <div class="tpl-manage-card">
        <div class="text-center py-5 px-3">
            <i class="fas fa-layer-group fa-3x mb-3" style="color: #d1d5db;"></i>
            <h5 class="mb-2" style="color: #374151;">No sections yet</h5>
            <p class="text-muted mb-4">Your landing page is empty — add your first section to get started.</p>
            <a href="{{ route('superadmin.landingpage.create') }}" class="btn tpl-btn-designer"><i class="fas fa-plus mr-1"></i> Add New Section</a>
        </div>
    </div>
    @endforelse
</div>
@stop

@section('css')
@include('superadmin.partials._tpl-design-css')
<style>
    .lp-section-list { display: flex; flex-direction: column; gap: 8px; max-width: 900px; }
    .lp-section-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
    }
    .lp-drag-handle { color: #d1d5db; cursor: move; padding: 4px; }
    .lp-section-row:hover .lp-drag-handle { color: #9ca3af; }
    .lp-row-main { flex: 1; min-width: 0; }
    .lp-row-title { font-weight: 600; color: #111827; font-size: .92rem; }
    .lp-row-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .lp-section-row.ui-sortable-helper { box-shadow: 0 8px 24px rgba(17, 24, 39, .15); }
</style>
@append

@section('js')
{{-- jQuery UI for Sortable --}}
<script src="{{ asset('local-cdn-cache/code-jquery-com-jquery-ui.js') }}"></script>
<script>
    $(function() {
        $("#sortable-sections").sortable({
            handle: '.lp-drag-handle',
            update: function(event, ui) {
                var order = $(this).sortable('toArray', { attribute: 'data-id' });
                $.post("{{ route('superadmin.landingpage.reorder') }}", { _token: '{{ csrf_token() }}', order: order });
            }
        }).disableSelection();
    });
</script>
@stop
