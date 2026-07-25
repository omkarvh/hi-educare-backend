@extends('adminlte::page')

@section('title', 'Asset Disposals')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'disposals'])

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

@php $cur = school_currency_symbol(); @endphp

<div class="mb-3">
    <button class="btn btn-ast-primary" data-toggle="modal" data-target="#disposeModal"><i class="fas fa-recycle mr-1"></i> Request Disposal</button>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Disposal Requests</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Asset</th><th>Method</th><th>Date</th><th class="text-right">Realised</th><th class="text-right">Book Value</th><th class="text-right">Gain/Loss</th><th>Status</th><th>Requested</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse($disposals as $d)
                    <tr>
                        <td>@if($d->asset)<a href="{{ route('school.assets.assets.show', $d->asset) }}">{{ $d->asset->name }}</a><br><code class="small">{{ $d->asset->asset_tag }}</code>@else — @endif</td>
                        <td>{{ $d->method_label }}</td>
                        <td>{{ optional($d->disposal_date)->format('d M Y') }}</td>
                        <td class="text-right">{{ $d->realised_value !== null ? $cur . number_format($d->realised_value, 2) : '—' }}</td>
                        <td class="text-right">{{ $cur }}{{ number_format($d->book_value_at_disposal, 2) }}</td>
                        <td class="text-right {{ $d->gain_loss >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $d->status === 'completed' ? $cur . number_format($d->gain_loss, 2) : '—' }}
                        </td>
                        <td><span class="badge {{ ['pending_approval' => 'badge-warning', 'completed' => 'badge-success', 'rejected' => 'badge-danger', 'approved' => 'badge-info'][$d->status] ?? 'badge-secondary' }}">{{ ucfirst(str_replace('_', ' ', $d->status)) }}</span></td>
                        <td class="small">{{ $d->requestedBy->name ?? '—' }}</td>
                        <td class="text-right text-nowrap">
                            @if($d->status === 'pending_approval')
                                @can('asset.disposal.approve')
                                <form action="{{ route('school.assets.disposals.approve', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve & finalise this disposal? The asset will be retired.');">
                                    @csrf @method('PUT')
                                    <button class="btn btn-xs btn-success"><i class="fas fa-check"></i> Approve</button>
                                </form>
                                <form action="{{ route('school.assets.disposals.reject', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Reject this disposal?');">
                                    @csrf @method('PUT')
                                    <button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button>
                                </form>
                                @else
                                    <span class="text-muted small">awaiting approval</span>
                                @endcan
                            @else <span class="text-muted small">—</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No disposal requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-2">{{ $disposals->links() }}</div>
    </div>
</div>

{{-- Request modal --}}
<div class="modal fade" id="disposeModal" tabindex="-1"><div class="modal-dialog">
    <form action="{{ route('school.assets.disposals.store') }}" method="POST" enctype="multipart/form-data"><div class="modal-content">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Request Disposal</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-group">
                <label>Asset <span class="text-danger">*</span></label>
                <select name="asset_id" class="form-control" required>
                    <option value="">— Select asset —</option>
                    @foreach($disposableAssets as $a)<option value="{{ $a->id }}" {{ optional($preselectAsset)->id === $a->id ? 'selected' : '' }}>{{ $a->asset_tag }} · {{ $a->name }}</option>@endforeach
                </select>
                <small class="text-muted">Only assets that are not allocated, disposed or already pending disposal are listed.</small>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Method <span class="text-danger">*</span></label>
                    <select name="disposal_method" class="form-control" required>
                        @foreach($methods as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-6"><label>Disposal Date <span class="text-danger">*</span></label>
                    <input type="date" name="disposal_date" class="form-control" required value="{{ date('Y-m-d') }}"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Realised Value</label>
                    <input type="number" step="0.01" min="0" name="realised_value" class="form-control" placeholder="Sale proceeds (if any)"></div>
                <div class="form-group col-md-6"><label>Recipient / Buyer</label>
                    <input type="text" name="recipient" class="form-control"></div>
            </div>
            <div class="form-group"><label>Reason <span class="text-danger">*</span></label>
                <textarea name="reason" class="form-control" rows="2" required maxlength="2000"></textarea></div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Document</label><input type="file" name="document" class="form-control-file"></div>
                <div class="form-group col-md-6"><label>Remarks</label><input type="text" name="remarks" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-ast-primary">Submit Request</button></div>
    </div></form>
</div></div>

@if($preselectAsset)<script>$(function(){ $('#disposeModal').modal('show'); });</script>@endif
@stop
