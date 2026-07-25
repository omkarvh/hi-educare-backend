@extends('adminlte::page')

@section('title', 'Custom Fields')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Custom Fields</h3>
        <small class="text-muted">Extra fields for admission &amp; staff forms</small>
    </div>
    <a href="{{ route('school.custom-fields.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Field
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-stream"></i> All Custom Fields</h5>
        <span class="cf-count">{{ $customFields->count() }} {{ Str::plural('field', $customFields->count()) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Name</th>
                    <th>Belongs To</th>
                    <th>Type</th>
                    <th>Required</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($customFields as $field)
                <tr>
                    <td class="tpl-td-num">{{ $loop->iteration }}</td>
                    <td class="cf-name">{{ $field->name }}</td>
                    <td>
                        @if($field->belongs_to == 'student')
                            <span class="tpl-chip is-blue">Student Admission Form</span>
                        @elseif($field->belongs_to == 'staff')
                            <span class="tpl-chip is-green">Staff Form</span>
                        @else
                            <span class="tpl-chip is-muted">{{ ucfirst($field->belongs_to) }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="cf-type">{{ ucfirst($field->type) }}</span>
                        @if($field->type === 'dropdown' && is_array($field->options))
                            <div class="cf-options">Options: {{ implode(', ', $field->options) }}</div>
                        @endif
                    </td>
                    <td>
                        @if($field->is_required)
                            <span class="tpl-chip is-red">Required</span>
                        @else
                            <span class="tpl-chip is-muted">Optional</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('school.custom-fields.edit', $field->id) }}" class="tpl-icon-btn" title="Edit field">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('school.custom-fields.destroy', $field->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this field?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete field">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-stream"></i></div>
                            <div class="tpl-empty-title">No custom fields yet</div>
                            <div class="tpl-empty-sub">Add a field to collect extra information on admission or staff forms.</div>
                            <a href="{{ route('school.custom-fields.create') }}" class="btn tpl-btn-primary mt-3">
                                <i class="fas fa-plus mr-1"></i> Add New Field
                            </a>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    /* Layout only — colors come from the global tpl theme (css/tpl-theme.css). */
    .cf-count { font-size: 12px; font-weight: 500; color: var(--tpl-text-3); }
    .cf-name { font-weight: 600; color: var(--tpl-text); }
    .cf-type { font-weight: 600; color: var(--tpl-text-2); }
    .cf-options { font-size: 12px; color: var(--tpl-text-3); margin-top: 2px; }
</style>
@stop
