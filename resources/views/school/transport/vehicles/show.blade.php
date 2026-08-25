@extends('adminlte::page')

@section('title', $vehicle->vehicle_number)

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0">{{ $vehicle->vehicle_number }}</h3>
            <small class="text-muted">
                {{ $vehicle->model ?: 'Vehicle' }}
                @if($vehicle->driver_name) · {{ $vehicle->driver_name }} @endif
            </small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.transport.vehicles.edit', $vehicle) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-pen mr-1"></i> Edit
            </a>
            <a href="{{ route('school.transport.vehicles.index') }}" class="btn tpl-btn-primary">
                <i class="fas fa-arrow-left mr-1"></i> Back to vehicles
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes. --}}
<style>
    .veh-doc-row { display:flex; align-items:center; gap:12px; padding:12px 0;
                   border-bottom:1px solid var(--tpl-border); }
    .veh-doc-row:last-child { border-bottom:0; }
    .veh-doc-main { flex:1; min-width:0; }
    .veh-doc-name { font-weight:600; color:var(--tpl-text); }
    .veh-doc-meta { font-size:12px; color:var(--tpl-text-3); }
</style>

<div class="row">
    <div class="col-lg-4">
        <div class="tpl-card mb-3">
            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-bus"></i> Vehicle</h5></div>
            <div class="tpl-card-body">
                <dl class="mb-0">
                    <dt class="text-muted small">Number</dt>
                    <dd>{{ $vehicle->vehicle_number }}</dd>
                    <dt class="text-muted small">Model</dt>
                    <dd>{{ $vehicle->model ?: '—' }}</dd>
                    <dt class="text-muted small">Capacity</dt>
                    <dd>{{ $vehicle->capacity ?: '—' }}</dd>
                    <dt class="text-muted small">Tracking</dt>
                    <dd>
                        <span class="tpl-chip {{ $vehicle->tracking_enabled ? 'is-green' : 'is-muted' }}">
                            {{ $vehicle->tracking_enabled ? 'Enabled' : 'Off' }}
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="tpl-card">
            <div class="tpl-card-head d-flex justify-content-between align-items-center">
                <h5 class="tpl-card-title"><i class="fas fa-file-contract"></i> Documents</h5>
                <button class="btn btn-sm tpl-btn-primary" data-toggle="modal" data-target="#docModal"
                        onclick="vehDocNew()">
                    <i class="fas fa-plus mr-1"></i> Add
                </button>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted small">
                    Insurance, fitness, permit and PUC all expire on a fixed date. Add the expiry
                    here and the school is warned before it lapses, instead of finding out at a
                    checkpoint.
                </p>

                @forelse($vehicle->documents as $doc)
                    @php
                        $status = $doc->statusKey();
                        $days = $doc->daysToExpiry();
                        $chip = match($status) {
                            'expired'  => ['is-red',   'Expired ' . abs($days) . 'd ago'],
                            'expiring' => ['is-amber', 'Expires in ' . $days . 'd'],
                            'valid'    => ['is-green', 'Valid'],
                            default    => ['is-muted', 'No expiry'],
                        };
                    @endphp
                    <div class="veh-doc-row">
                        <div class="veh-doc-main">
                            <div class="veh-doc-name">{{ $doc->typeLabel() }}</div>
                            <div class="veh-doc-meta">
                                {{ $doc->number ?: 'No number recorded' }}
                                @if($doc->expires_on) · expires {{ $doc->expires_on->format('d M Y') }} @endif
                            </div>
                        </div>
                        <span class="tpl-chip {{ $chip[0] }}">{{ $chip[1] }}</span>
                        @if($doc->file_path)
                            <a href="{{ Storage::url($doc->file_path) }}" target="_blank"
                               class="btn btn-sm tpl-btn-ghost" title="Open file">
                                <i class="fas fa-paperclip"></i>
                            </a>
                        @endif
                        <button class="btn btn-sm tpl-btn-ghost" data-toggle="modal" data-target="#docModal"
                                onclick='vehDocEdit(@json([
                                    "id" => $doc->id,
                                    "type" => $doc->type,
                                    "number" => $doc->number,
                                    "issued_on" => optional($doc->issued_on)->toDateString(),
                                    "expires_on" => optional($doc->expires_on)->toDateString(),
                                    "reminder_days" => $doc->reminder_days,
                                    "notes" => $doc->notes,
                                ]))'>
                            <i class="fas fa-pen"></i>
                        </button>
                        <form method="POST" class="d-inline"
                              action="{{ route('school.transport.vehicle-documents.destroy', $doc) }}"
                              onsubmit="return confirm('Remove this document?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm tpl-btn-ghost text-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                @empty
                    <div class="text-muted text-center py-4">
                        No documents recorded for this bus yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- One modal for both add and edit: the form is identical, only the action
     differs, and two near-identical modals is how they drift apart. --}}
<div class="modal fade" id="docModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" id="docForm"
              action="{{ route('school.transport.vehicle-documents.store', $vehicle) }}">
            @csrf
            <div id="docMethod"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="docModalTitle">Add document</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" id="docType" class="form-control" required>
                            @foreach(\App\Models\VehicleDocument::TYPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Number</label>
                        <input type="text" name="number" id="docNumber" class="form-control"
                               placeholder="Policy / certificate number">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Issued on</label>
                            <input type="date" name="issued_on" id="docIssued" class="form-control">
                        </div>
                        <div class="form-group col-6">
                            <label>Expires on</label>
                            <input type="date" name="expires_on" id="docExpires" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Warn this many days ahead</label>
                        <input type="number" name="reminder_days" id="docReminder" class="form-control"
                               value="30" min="1" max="180">
                        <small class="text-muted">
                            Give yourself as long as the renewal actually takes — 45 days for a permit,
                            7 for something you can do online.
                        </small>
                    </div>
                    <div class="form-group">
                        <label>Scan or photo (optional)</label>
                        <input type="file" name="file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">PDF or image, up to 5 MB.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label>Notes</label>
                        <textarea name="notes" id="docNotes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
    const docStoreUrl = @json(route('school.transport.vehicle-documents.store', $vehicle));
    const docUpdateUrl = @json(route('school.transport.vehicle-documents.update', ['document' => '__ID__']));

    function vehDocNew() {
        document.getElementById('docModalTitle').textContent = 'Add document';
        document.getElementById('docForm').action = docStoreUrl;
        document.getElementById('docMethod').innerHTML = '';
        document.getElementById('docForm').reset();
        document.getElementById('docReminder').value = 30;
    }

    function vehDocEdit(doc) {
        document.getElementById('docModalTitle').textContent = 'Edit document';
        document.getElementById('docForm').action = docUpdateUrl.replace('__ID__', doc.id);
        // Spoofed method, because a file upload has to be a real POST.
        document.getElementById('docMethod').innerHTML =
            '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('docType').value = doc.type;
        document.getElementById('docNumber').value = doc.number || '';
        document.getElementById('docIssued').value = doc.issued_on || '';
        document.getElementById('docExpires').value = doc.expires_on || '';
        document.getElementById('docReminder').value = doc.reminder_days || 30;
        document.getElementById('docNotes').value = doc.notes || '';
    }
</script>
@stop
