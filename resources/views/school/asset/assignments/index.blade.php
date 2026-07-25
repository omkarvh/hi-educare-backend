@extends('adminlte::page')

@section('title', 'Asset Allocations')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'assignments'])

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

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div class="btn-group btn-group-sm" role="group">
            @foreach(['active' => 'Active', 'returned' => 'Returned', 'transferred' => 'Transferred', 'lost' => 'Lost'] as $k => $label)
                <a href="{{ route('school.assets.assignments.index', ['status' => $k]) }}"
                   class="btn {{ $status === $k ? 'btn-ast-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
            @endforeach
        </div>
        <button class="btn btn-sm btn-ast-primary" data-toggle="modal" data-target="#assignModal">
            <i class="fas fa-plus mr-1"></i> New Allocation
        </button>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Asset</th><th>Holder</th><th>Assigned</th><th>Expected Return</th>
                    <th>Status</th><th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments as $a)
                    <tr>
                        <td>
                            @if($a->asset)
                                <a href="{{ route('school.assets.assets.show', $a->asset) }}"><strong>{{ $a->asset->name }}</strong></a>
                                <br><code>{{ $a->asset->asset_tag }}</code>
                            @else <span class="text-muted">Deleted asset</span> @endif
                        </td>
                        <td>{{ $a->assignee_name }}<br><small class="text-muted">{{ $a->assignable_type_label }}</small></td>
                        <td>{{ optional($a->assigned_date)->format('d M Y') }}</td>
                        <td>
                            {{ optional($a->expected_return_date)->format('d M Y') ?? '—' }}
                            @if($a->is_overdue)<span class="badge badge-danger ml-1">overdue</span>@endif
                        </td>
                        <td>
                            <span class="badge {{ ['active' => 'badge-primary', 'returned' => 'badge-success', 'transferred' => 'badge-info', 'lost' => 'badge-danger'][$a->status] ?? 'badge-secondary' }}">
                                {{ ucfirst($a->status) }}
                            </span>
                        </td>
                        <td class="text-right text-nowrap">
                            @if($a->status === 'active')
                                <button class="btn btn-xs btn-outline-success btn-return"
                                        data-id="{{ $a->id }}" data-asset="{{ $a->asset->name ?? '' }}">
                                    <i class="fas fa-undo"></i> Return
                                </button>
                                <button class="btn btn-xs btn-outline-info btn-transfer"
                                        data-id="{{ $a->id }}" data-asset="{{ $a->asset->name ?? '' }}" data-holder="{{ $a->assignee_name }}">
                                    <i class="fas fa-exchange-alt"></i> Transfer
                                </button>
                            @else <span class="text-muted small">—</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No {{ $status }} allocations.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-2">{{ $assignments->links() }}</div>
    </div>
</div>

{{-- Assign modal --}}
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('school.assets.assignments.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Allocate Asset</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Asset <span class="text-danger">*</span></label>
                        <select name="asset_id" class="form-control" required>
                            <option value="">— Select an in-store asset —</option>
                            @foreach($availableAssets as $opt)
                                <option value="{{ $opt->id }}" {{ optional($preselectAsset)->id === $opt->id ? 'selected' : '' }}>
                                    {{ $opt->asset_tag }} · {{ $opt->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Only assets currently <strong>in store</strong> can be allocated.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label>Assign To <span class="text-danger">*</span></label>
                            <select name="assignable_type" class="form-control assignable-type" required>
                                @foreach(config('asset.assignable_types') as $k => $cfg)
                                    <option value="{{ $k }}">{{ $cfg['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-7">
                            <label>&nbsp;</label>
                            <select name="assignable_id" class="form-control assignable-target" required></select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Assigned Date</label>
                            <input type="date" name="assigned_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                        <div class="form-group col-md-6"><label>Expected Return</label>
                            <input type="date" name="expected_return_date" class="form-control"></div>
                    </div>
                    <div class="form-group">
                        <label>Condition at Handover</label>
                        <select name="condition_on_assign" class="form-control">
                            @foreach($conditions as $k => $label)
                                <option value="{{ $k }}" {{ $k === 'good' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group"><label>Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" maxlength="1000"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-ast-primary">Allocate</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Return modal --}}
<div class="modal fade" id="returnModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="returnForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Return Asset</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <p class="text-muted">Returning <strong id="returnAssetName"></strong> to store.</p>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Returned Date</label>
                            <input type="date" name="returned_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                        <div class="form-group col-md-6"><label>Condition on Return</label>
                            <select name="condition_on_return" class="form-control">
                                <option value="">— Unchanged —</option>
                                @foreach($conditions as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                            </select></div>
                    </div>
                    <div class="form-group"><label>Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" maxlength="1000"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-success">Confirm Return</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Transfer modal --}}
<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="transferForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Transfer Custody</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <p class="text-muted">Transferring <strong id="transferAssetName"></strong> from <strong id="transferHolder"></strong>.</p>
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label>New Holder <span class="text-danger">*</span></label>
                            <select name="assignable_type" class="form-control assignable-type" required>
                                @foreach(config('asset.assignable_types') as $k => $cfg)
                                    <option value="{{ $k }}">{{ $cfg['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-7"><label>&nbsp;</label>
                            <select name="assignable_id" class="form-control assignable-target" required></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Condition at Handover</label>
                            <select name="condition_on_assign" class="form-control">
                                @foreach($conditions as $k => $label)<option value="{{ $k }}" {{ $k === 'good' ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                            </select></div>
                        <div class="form-group col-md-6"><label>Expected Return</label>
                            <input type="date" name="expected_return_date" class="form-control"></div>
                    </div>
                    <div class="form-group"><label>Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" maxlength="1000"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-info">Confirm Transfer</button>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
const ASSIGNABLE = @json($assignableOptions);

function wireDependent(typeSel, targetSel) {
    function refresh() {
        const list = ASSIGNABLE[typeSel.value] || [];
        targetSel.innerHTML = '<option value="">— Select —</option>';
        list.forEach(function (row) {
            const o = document.createElement('option');
            o.value = row.id; o.textContent = row.label;
            targetSel.appendChild(o);
        });
    }
    typeSel.addEventListener('change', refresh);
    refresh();
}

document.querySelectorAll('.assignable-type').forEach(function (typeSel) {
    const target = typeSel.closest('.form-row').querySelector('.assignable-target');
    if (target) wireDependent(typeSel, target);
});

// Return modal wiring
document.querySelectorAll('.btn-return').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('returnForm').action = '{{ url('school/assets/assignments') }}/' + btn.dataset.id + '/return';
        document.getElementById('returnAssetName').textContent = btn.dataset.asset || 'this asset';
        $('#returnModal').modal('show');
    });
});

// Transfer modal wiring
document.querySelectorAll('.btn-transfer').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('transferForm').action = '{{ url('school/assets/assignments') }}/' + btn.dataset.id + '/transfer';
        document.getElementById('transferAssetName').textContent = btn.dataset.asset || 'this asset';
        document.getElementById('transferHolder').textContent = btn.dataset.holder || 'current holder';
        $('#transferModal').modal('show');
    });
});

@if($preselectAsset && $preselectAsset->status === 'in_store')
$(function () { $('#assignModal').modal('show'); });
@endif
</script>
@stop
