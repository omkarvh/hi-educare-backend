@extends('adminlte::page')

@section('title', 'Asset Maintenance')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'maintenance'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

@php $cur = school_currency_symbol(); @endphp

<div class="mb-3">
    <button class="btn btn-ast-primary" data-toggle="modal" data-target="#logModal"><i class="fas fa-wrench mr-1"></i> Log Maintenance</button>
    <button class="btn btn-outline-secondary" data-toggle="modal" data-target="#scheduleModal"><i class="fas fa-calendar-plus mr-1"></i> Add Schedule</button>
</div>

{{-- Preventive schedules --}}
<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-check mr-1"></i> Preventive Schedules</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Asset</th><th>Title</th><th>Type</th><th>Frequency</th><th>Next Due</th><th>Assigned</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse($schedules as $s)
                    <tr class="{{ $s->is_overdue ? 'table-danger' : ($s->is_due ? 'table-warning' : '') }}">
                        <td>@if($s->asset)<a href="{{ route('school.assets.assets.show', $s->asset) }}">{{ $s->asset->name }}</a><br><code class="small">{{ $s->asset->asset_tag }}</code>@else — @endif</td>
                        <td>{{ $s->title }}</td>
                        <td>{{ ucfirst($s->maintenance_type) }}</td>
                        <td>{{ $frequencies[$s->frequency] ?? ucfirst($s->frequency) }}@if($s->frequency === 'custom' && $s->interval_days) ({{ $s->interval_days }}d)@endif</td>
                        <td>
                            {{ optional($s->next_due_date)->format('d M Y') }}
                            @if($s->is_overdue)<span class="badge badge-danger ml-1">overdue</span>
                            @elseif($s->is_due)<span class="badge badge-warning ml-1">due soon</span>@endif
                            @unless($s->is_active)<span class="badge badge-secondary ml-1">inactive</span>@endunless
                        </td>
                        <td>{{ $s->assignedTo->name ?? ($s->vendor->name ?? '—') }}</td>
                        <td class="text-right text-nowrap">
                            <button class="btn btn-xs btn-outline-success log-from-schedule"
                                data-asset="{{ $s->asset_id }}" data-schedule="{{ $s->id }}" data-type="{{ $s->maintenance_type }}" data-title="{{ $s->title }}">
                                <i class="fas fa-wrench"></i> Log
                            </button>
                            <button class="btn btn-xs btn-outline-primary edit-schedule"
                                data-id="{{ $s->id }}" data-title="{{ $s->title }}" data-type="{{ $s->maintenance_type }}"
                                data-frequency="{{ $s->frequency }}" data-interval="{{ $s->interval_days }}"
                                data-next="{{ optional($s->next_due_date)->format('Y-m-d') }}" data-assigned="{{ $s->assigned_to }}"
                                data-vendor="{{ $s->vendor_id }}" data-cost="{{ $s->estimated_cost }}"
                                data-reminder="{{ $s->reminder_days_before }}" data-active="{{ $s->is_active ? 1 : 0 }}" data-notes="{{ $s->notes }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('school.assets.maintenance.schedules.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this schedule?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No preventive schedules yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Work logs --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><i class="fas fa-clipboard-list mr-1"></i> Work Logs</h3>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('school.assets.maintenance.index') }}" class="btn {{ request('logs') !== 'open' ? 'btn-ast-primary' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('school.assets.maintenance.index', ['logs' => 'open']) }}" class="btn {{ request('logs') === 'open' ? 'btn-ast-primary' : 'btn-outline-secondary' }}">Open</a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Asset</th><th>Type</th><th>Status</th><th>Reported</th><th>Completed</th><th class="text-right">Cost</th><th>By / Vendor</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse($logs as $m)
                    <tr>
                        <td>@if($m->asset)<a href="{{ route('school.assets.assets.show', $m->asset) }}">{{ $m->asset->name }}</a>@else — @endif</td>
                        <td>{{ ucfirst($m->maintenance_type) }}<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($m->problem_description, 40) }}</small></td>
                        <td>
                            <span class="badge {{ ['scheduled' => 'badge-secondary', 'in_progress' => 'badge-warning', 'completed' => 'badge-success', 'cancelled' => 'badge-dark'][$m->status] ?? 'badge-light' }}">{{ $m->status_label }}</span>
                        </td>
                        <td>{{ optional($m->reported_date)->format('d M Y') }}</td>
                        <td>{{ optional($m->completed_date)->format('d M Y') ?? '—' }}</td>
                        <td class="text-right">{{ (float) $m->cost > 0 ? $cur . number_format($m->cost, 2) : '—' }}</td>
                        <td>{{ $m->performedBy->name ?? ($m->vendor->name ?? $m->external_provider ?? '—') }}</td>
                        <td class="text-right text-nowrap">
                            @if(in_array($m->status, ['scheduled', 'in_progress']))
                                <button class="btn btn-xs btn-outline-success complete-log" data-id="{{ $m->id }}" data-cost="{{ $m->cost }}"><i class="fas fa-check"></i> Complete</button>
                                <form action="{{ route('school.assets.maintenance.logs.cancel', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Cancel this maintenance?');">
                                    @csrf @method('PUT')
                                    <button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button>
                                </form>
                            @else <span class="text-muted small">—</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No maintenance logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-2">{{ $logs->links() }}</div>
    </div>
</div>

{{-- ============ MODALS ============ --}}

{{-- Add schedule --}}
<div class="modal fade" id="scheduleModal" tabindex="-1"><div class="modal-dialog modal-lg">
    <form action="{{ route('school.assets.maintenance.schedules.store') }}" method="POST"><div class="modal-content">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Add Maintenance Schedule</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-group">
                <label>Asset <span class="text-danger">*</span></label>
                <select name="asset_id" class="form-control" required>
                    <option value="">— Select asset —</option>
                    @foreach($assets as $a)<option value="{{ $a->id }}" {{ optional($preselectAsset)->id === $a->id ? 'selected' : '' }}>{{ $a->asset_tag }} · {{ $a->name }}</option>@endforeach
                </select>
            </div>
            @include('school.asset.maintenance._schedule_fields', ['activeId' => 'sched_active_add'])
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-ast-primary">Save Schedule</button></div>
    </div></form>
</div></div>

{{-- Edit schedule --}}
<div class="modal fade" id="editScheduleModal" tabindex="-1"><div class="modal-dialog modal-lg">
    <form id="editScheduleForm" method="POST"><div class="modal-content">
        @csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title">Edit Schedule</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            @include('school.asset.maintenance._schedule_fields', ['activeId' => 'sched_active_edit'])
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-ast-primary">Update Schedule</button></div>
    </div></form>
</div></div>

{{-- Log maintenance --}}
<div class="modal fade" id="logModal" tabindex="-1"><div class="modal-dialog modal-lg">
    <form action="{{ route('school.assets.maintenance.logs.store') }}" method="POST" enctype="multipart/form-data"><div class="modal-content">
        @csrf
        <input type="hidden" name="asset_maintenance_schedule_id" id="log_schedule_id">
        <div class="modal-header"><h5 class="modal-title">Log Maintenance</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group col-md-7">
                    <label>Asset <span class="text-danger">*</span></label>
                    <select name="asset_id" id="log_asset_id" class="form-control" required>
                        <option value="">— Select asset —</option>
                        @foreach($assets as $a)<option value="{{ $a->id }}" {{ optional($preselectAsset)->id === $a->id ? 'selected' : '' }}>{{ $a->asset_tag }} · {{ $a->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-5">
                    <label>Type <span class="text-danger">*</span></label>
                    <select name="maintenance_type" id="log_type" class="form-control" required>
                        @foreach($types as $k => $label)<option value="{{ $k }}" {{ $k === 'servicing' ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Record as <span class="text-danger">*</span></label>
                <select name="status" id="log_status" class="form-control" required>
                    <option value="in_progress">In progress — take asset out of service</option>
                    <option value="completed">Completed — historical record</option>
                    <option value="scheduled">Scheduled — planned work order</option>
                </select>
            </div>
            <div class="form-group">
                <label>Problem / Description <span class="text-danger">*</span></label>
                <textarea name="problem_description" class="form-control" rows="2" required maxlength="2000"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4"><label>Reported Date</label><input type="date" name="reported_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                <div class="form-group col-md-4 log-completed-wrap" style="display:none;"><label>Completed Date</label><input type="date" name="completed_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                <div class="form-group col-md-4"><label>Cost</label><input type="number" step="0.01" min="0" name="cost" class="form-control"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Performed By (staff)</label>
                    <select name="performed_by" class="form-control"><option value="">— None —</option>@foreach($responsibles as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                <div class="form-group col-md-6"><label>Vendor</label>
                    <select name="vendor_id" class="form-control"><option value="">— None —</option>@foreach($vendors as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
            </div>
            <div class="form-group log-completed-wrap" style="display:none;">
                <label>Action Taken</label><textarea name="action_taken" class="form-control" rows="2" maxlength="2000"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>External Provider</label><input type="text" name="external_provider" class="form-control"></div>
                <div class="form-group col-md-6"><label>Document</label><input type="file" name="document" class="form-control-file"></div>
            </div>
            <div class="form-group"><label>Remarks</label><textarea name="remarks" class="form-control" rows="1" maxlength="1000"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-ast-primary">Save</button></div>
    </div></form>
</div></div>

{{-- Complete maintenance --}}
<div class="modal fade" id="completeModal" tabindex="-1"><div class="modal-dialog">
    <form id="completeForm" method="POST"><div class="modal-content">
        @csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title">Complete Maintenance</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group col-md-6"><label>Completed Date</label><input type="date" name="completed_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                <div class="form-group col-md-6"><label>Cost</label><input type="number" step="0.01" min="0" name="cost" class="form-control" id="complete_cost"></div>
            </div>
            <div class="form-group"><label>Action Taken</label><textarea name="action_taken" class="form-control" rows="2" maxlength="2000"></textarea></div>
            <div class="form-group"><label>Remarks</label><textarea name="remarks" class="form-control" rows="1" maxlength="1000"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-success">Mark Completed</button></div>
    </div></form>
</div></div>
@stop

@section('js')
<script>
// Frequency → interval toggle (works in both schedule modals)
function wireFreq(scope) {
    scope.querySelectorAll('.freq-select').forEach(function (sel) {
        var wrap = sel.closest('.modal-body').querySelector('.interval-wrap');
        function t() { if (wrap) wrap.style.display = (sel.value === 'custom') ? '' : 'none'; }
        sel.addEventListener('change', t); t();
    });
}
wireFreq(document);

// Log status → show completed fields
(function () {
    var st = document.getElementById('log_status');
    function t() {
        document.querySelectorAll('#logModal .log-completed-wrap').forEach(function (el) {
            el.style.display = (st.value === 'completed') ? '' : 'none';
        });
    }
    if (st) { st.addEventListener('change', t); t(); }
})();

// Log from a schedule row
document.querySelectorAll('.log-from-schedule').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('log_asset_id').value = btn.dataset.asset || '';
        document.getElementById('log_schedule_id').value = btn.dataset.schedule || '';
        document.getElementById('log_type').value = btn.dataset.type || 'servicing';
        $('#logModal').modal('show');
    });
});

// Edit schedule populate
document.querySelectorAll('.edit-schedule').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var d = btn.dataset, f = document.getElementById('editScheduleForm');
        f.action = '{{ url('school/assets/maintenance/schedules') }}/' + d.id;
        f.querySelector('[name=title]').value = d.title || '';
        f.querySelector('[name=maintenance_type]').value = d.type || 'preventive';
        var freq = f.querySelector('[name=frequency]'); freq.value = d.frequency || 'monthly';
        f.querySelector('[name=interval_days]').value = d.interval || '';
        f.querySelector('[name=next_due_date]').value = d.next || '';
        f.querySelector('[name=assigned_to]').value = d.assigned || '';
        f.querySelector('[name=vendor_id]').value = d.vendor || '';
        f.querySelector('[name=estimated_cost]').value = d.cost || '';
        f.querySelector('[name=reminder_days_before]').value = d.reminder || '7';
        f.querySelector('[name=notes]').value = d.notes || '';
        f.querySelector('.is-active-cb').checked = d.active === '1';
        freq.dispatchEvent(new Event('change'));
        $('#editScheduleModal').modal('show');
    });
});

// Complete log populate
document.querySelectorAll('.complete-log').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var f = document.getElementById('completeForm');
        f.action = '{{ url('school/assets/maintenance/logs') }}/' + btn.dataset.id + '/complete';
        document.getElementById('complete_cost').value = btn.dataset.cost && btn.dataset.cost !== '0.00' ? btn.dataset.cost : '';
        $('#completeModal').modal('show');
    });
});

@if($preselectAsset)$(function () { $('#logModal').modal('show'); });@endif
</script>
@stop
