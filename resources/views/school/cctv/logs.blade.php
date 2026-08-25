@extends('adminlte::page')

@section('title', 'CCTV Access Log')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">CCTV Access Log</h3>
        <small class="text-muted">Every live view of every camera &mdash; who watched, what, and for how long</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.cctv.wall') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-th-large mr-1"></i> Camera Wall
        </a>
        @can('cctv.manage')
        <a href="{{ route('school.cctv.cameras.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-sliders-h mr-1"></i> Camera Settings
        </a>
        @endcan
    </div>
</div>
@stop

@push('css')
<style>
    .log-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 14px; }
    .log-stat { background: #fff; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); padding: 12px 14px; }
    .log-stat .n { font-size: 22px; font-weight: 700; color: var(--tpl-text-1); line-height: 1.1; }
    .log-stat .l { font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); font-weight: 600; }
    .log-live { color: var(--tpl-green); }
    .viewer-chip { font-size: 10.5px; font-weight: 700; letter-spacing: .3px; text-transform: uppercase; }
    .log-note { font-size: 12.5px; color: var(--tpl-text-3); line-height: 1.5; }
</style>
@endpush

@section('content')
@include('school.partials._alerts')

<div class="log-stats">
    <div class="log-stat">
        <div class="n">{{ number_format($summary['total']) }}</div>
        <div class="l">Views &middot; last 7 days</div>
    </div>
    <div class="log-stat">
        <div class="n">{{ number_format($summary['parent']) }}</div>
        <div class="l">By parents &middot; last 7 days</div>
    </div>
    <div class="log-stat">
        <div class="n log-live">{{ number_format($summary['open']) }}</div>
        <div class="l">Watching right now</div>
    </div>
</div>

<form method="GET" class="tpl-toolbar tpl-form tpl-filter mb-3">
    <div class="form-row w-100">
        <div class="form-group col-md-3 mb-0">
            <label>Camera</label>
            <select name="device_id" class="form-control">
                <option value="">All cameras</option>
                @foreach($cameras as $camera)
                    <option value="{{ $camera->id }}" @selected(request('device_id') == $camera->id)>
                        {{ $camera->location ?: $camera->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group col-md-2 mb-0">
            <label>Viewer</label>
            <select name="viewer_type" class="form-control">
                <option value="">Anyone</option>
                <option value="admin" @selected(request('viewer_type') === 'admin')>Admin</option>
                <option value="staff" @selected(request('viewer_type') === 'staff')>Staff</option>
                <option value="parent" @selected(request('viewer_type') === 'parent')>Parent</option>
            </select>
        </div>
        <div class="form-group col-md-2 mb-0">
            <label>From</label>
            <input type="date" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="form-group col-md-2 mb-0">
            <label>To</label>
            <input type="date" name="to" class="form-control" value="{{ request('to') }}">
        </div>
        <div class="form-group col-md-3 mb-0 d-flex align-items-end" style="gap:8px;">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
            <a href="{{ route('school.cctv.logs.index') }}" class="btn tpl-btn-ghost">Reset</a>
        </div>
    </div>
</form>

<div class="tpl-manage-card">
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>Started</th>
                    <th>Camera</th>
                    <th>Viewer</th>
                    <th>For child</th>
                    <th>Duration</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->started_at?->format('d M Y, H:i') }}</td>
                    <td>{{ $log->device?->location ?: ($log->device?->name ?? '—') }}</td>
                    <td>
                        <span class="tpl-chip viewer-chip {{ $log->viewer_type === 'parent' ? 'is-amber' : '' }}">
                            {{ $log->viewer_type }}
                        </span>
                        <div class="text-muted" style="font-size:12px;">{{ $log->viewer?->name ?? 'Deleted user' }}</div>
                    </td>
                    <td>{{ $log->student?->first_name ? trim($log->student->first_name.' '.$log->student->last_name) : '—' }}</td>
                    <td class="text-nowrap">
                        @if($log->ended_at)
                            {{ gmdate('H:i:s', (int) ($log->duration_seconds ?? 0)) }}
                        @else
                            <span class="tpl-chip is-green"><i class="fas fa-circle mr-1" style="font-size:6px;"></i> Live</span>
                        @endif
                    </td>
                    <td class="text-muted" style="font-size:12px;">{{ $log->ip_address ?: '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-user-clock"></i></div>
                            <div class="tpl-empty-title">No views recorded</div>
                            <p class="tpl-empty-sub mb-0">Nothing matches these filters yet.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>

<p class="log-note mt-3">
    <i class="fas fa-info-circle mr-1"></i>
    Sessions that end because a tab was closed are recorded from the viewer's last heartbeat,
    so a duration here is the shortest defensible figure rather than an optimistic one.
</p>
@stop
