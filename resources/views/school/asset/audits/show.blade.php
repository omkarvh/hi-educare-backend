@extends('adminlte::page')

@section('title', 'Audit · ' . $audit->title)

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'audits'])

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>@endif

@php
    $open = $audit->status === 'open';
    $resultColors = ['pending' => 'secondary', 'present' => 'success', 'missing' => 'danger', 'misplaced' => 'warning', 'damaged' => 'dark'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div>
        <h4 class="mb-0">{{ $audit->title }}
            <span class="badge {{ $open ? 'badge-warning' : 'badge-success' }} ml-1">{{ ucfirst($audit->status) }}</span>
        </h4>
        <small class="text-muted">{{ ucfirst($audit->scope) }}@if($audit->location) · {{ $audit->location }}@endif · started {{ optional($audit->started_at)->format('d M Y H:i') }} · {{ $audit->conductedBy->name ?? '' }}</small>
    </div>
    <a href="{{ route('school.assets.audits.index') }}" class="btn btn-sm btn-outline-secondary">All Audits</a>
</div>

{{-- Summary --}}
<div class="mb-3 d-flex flex-wrap" style="gap:8px;">
    <span class="badge badge-pill badge-light px-3 py-2">Total: <strong>{{ $audit->lines->count() }}</strong></span>
    @foreach(['present', 'missing', 'misplaced', 'damaged', 'pending'] as $r)
        <span class="badge badge-pill badge-{{ $resultColors[$r] }} px-3 py-2">{{ ucfirst($r) }}: <strong>{{ $summary[$r] ?? 0 }}</strong></span>
    @endforeach
</div>

@if($open)
    <div class="card card-outline card-indigo">
        <div class="card-body">
            <label class="font-weight-bold"><i class="fas fa-qrcode mr-1"></i> Scan / type a tag to mark present</label>
            <input type="text" id="scanBox" class="form-control form-control-lg" placeholder="Scan asset QR or type tag, then Enter…" autocomplete="off" autofocus>
            <small class="text-muted">Marks the matching row as “present”. Remember to <strong>Save</strong> below.</small>
        </div>
    </div>
@endif

<form action="{{ route('school.assets.audits.verify', $audit) }}" method="POST">
    @csrf @method('PUT')
    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover" id="auditTable">
                <thead><tr><th>Tag</th><th>Asset</th><th>Expected Location</th><th>Expected Holder</th><th>Result</th><th>Found Location</th><th>Remark</th></tr></thead>
                <tbody>
                    @foreach($audit->lines as $line)
                        <tr data-tag="{{ strtolower($line->asset->asset_tag ?? '') }}">
                            <td><code>{{ $line->asset->asset_tag ?? '—' }}</code></td>
                            <td>{{ $line->asset->name ?? 'Deleted asset' }}</td>
                            <td>{{ $line->expected_location ?? '—' }}</td>
                            <td>{{ $line->expected_holder ?? '—' }}</td>
                            <td>
                                @if($open)
                                    <select name="results[{{ $line->id }}][result]" class="form-control form-control-sm result-select">
                                        @foreach(['pending', 'present', 'missing', 'misplaced', 'damaged'] as $r)
                                            <option value="{{ $r }}" {{ $line->result === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="badge badge-{{ $resultColors[$line->result] ?? 'light' }}">{{ ucfirst($line->result) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($open)<input type="text" name="results[{{ $line->id }}][found_location]" class="form-control form-control-sm" value="{{ $line->found_location }}">
                                @else {{ $line->found_location ?? '—' }} @endif
                            </td>
                            <td>
                                @if($open)<input type="text" name="results[{{ $line->id }}][remark]" class="form-control form-control-sm" value="{{ $line->remark }}">
                                @else {{ $line->remark ?? '—' }} @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($open)
        <div class="card-footer d-flex justify-content-between">
            <button class="btn btn-ast-primary"><i class="fas fa-save mr-1"></i> Save Results</button>
            <button type="submit" formaction="{{ route('school.assets.audits.complete', $audit) }}"
                    onclick="return confirm('Complete this audit? Findings will be reconciled (damaged → condition, misplaced → location) and the session locked.');"
                    class="btn btn-success"><i class="fas fa-flag-checkered mr-1"></i> Complete &amp; Reconcile</button>
        </div>
        @endif
    </div>
</form>
@stop

@section('js')
@if($open)
<script>
(function () {
    var box = document.getElementById('scanBox');
    if (!box) return;
    box.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        var tag = box.value.trim().toLowerCase();
        if (!tag) return;
        var row = document.querySelector('#auditTable tbody tr[data-tag="' + tag + '"]');
        if (row) {
            var sel = row.querySelector('.result-select');
            if (sel) sel.value = 'present';
            row.classList.add('table-success');
            row.scrollIntoView({ block: 'center', behavior: 'smooth' });
        } else {
            row = Array.prototype.find.call(document.querySelectorAll('#auditTable tbody tr'), function (r) {
                return (r.dataset.tag || '').indexOf(tag) !== -1;
            });
            if (row) { var s = row.querySelector('.result-select'); if (s) s.value = 'present'; row.classList.add('table-success'); }
            else { alert('No asset in this audit matches: ' + box.value); }
        }
        box.value = '';
    });
})();
</script>
@endif
@stop
