@extends('adminlte::page')

@section('title', 'Edit Compliance Fields')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-user-check mr-2"></i>{{ $recordLabel }}</h3>
            <small class="text-muted">{{ ucfirst($ownerType) }} compliance fields</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.records.index', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    @if($grouped->isEmpty())
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-sliders-h"></i></div>
            <div class="tpl-empty-title">No active compliance fields for {{ $ownerType }}</div>
            <div class="tpl-empty-sub"><a href="{{ route('school.compliance.fields.index', ['applies_to' => $ownerType]) }}">Enable some in Field Settings</a>.</div>
        </div></div>
    @else
        <form method="POST" action="{{ route('school.compliance.records.update', [$ownerType, $record->id]) }}" class="tpl-form">
            @csrf
            @method('PUT')
            @foreach($grouped as $group => $rows)
                <div class="tpl-card no-hover mb-3">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> {{ $group }}</h5></div>
                    <div class="tpl-card-body">
                        <div class="row">
                            @foreach($rows as $f)
                                @include('school.compliance.records._field', ['f' => $f, 'value' => $values[$f['key']] ?? null])
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
            <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
        </form>
    @endif

    {{-- Staff service book --}}
    @if($ownerType === 'staff')
        <div class="tpl-card no-hover mt-4">
            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-briefcase"></i> Service Book</h5></div>
            <div class="tpl-card-body">
                <form method="POST" action="{{ route('school.compliance.records.events.store', $record->id) }}" class="tpl-form mb-3">
                    @csrf
                    <div class="row align-items-end">
                        <div class="col-md-2 form-group mb-2">
                            <label>Type</label>
                            <select name="event_type" class="form-control form-control-sm" required>
                                @foreach($eventTypes as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <label>Date</label>
                            <input type="date" name="effective_date" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label>Title</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label>Details</label>
                            <input type="text" name="details" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <button class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-plus mr-1"></i>Add</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Title</th><th>Details</th><th class="text-right"></th></tr></thead>
                        <tbody>
                            @forelse($events as $ev)
                                <tr>
                                    <td>{{ optional($ev->effective_date)->format('d M Y') ?: '—' }}</td>
                                    <td><span class="tpl-chip is-blue">{{ $eventTypes[$ev->event_type] ?? $ev->event_type }}</span></td>
                                    <td>{{ $ev->title }}</td>
                                    <td class="text-muted small">{{ $ev->details }}</td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('school.compliance.records.events.destroy', [$record->id, $ev->id]) }}" class="d-inline" onsubmit="return confirm('Remove this event?');">
                                            @csrf @method('DELETE')
                                            <button class="tpl-icon-btn is-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No service events recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@stop
