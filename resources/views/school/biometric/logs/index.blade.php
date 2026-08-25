@extends('adminlte::page')

@section('title', 'Biometric Attendance Logs')

@section('content_header')@stop

@section('content')
@include('school.biometric._header', ['activeTab' => 'logs'])

{{-- Headline numbers for whatever the filters currently select --}}
<div class="row mb-3">
    @foreach([
        ['label' => 'Punches', 'value' => $stats['total'], 'icon' => 'fa-clipboard-list', 'class' => 'is-primary'],
        ['label' => 'Check-Ins', 'value' => $stats['check_in'], 'icon' => 'fa-sign-in-alt', 'class' => 'is-green'],
        ['label' => 'Check-Outs', 'value' => $stats['check_out'], 'icon' => 'fa-sign-out-alt', 'class' => 'is-amber'],
        ['label' => 'Devices Reporting', 'value' => $stats['devices'], 'icon' => 'fa-microchip', 'class' => 'is-slate'],
    ] as $tile)
    <div class="col-6 col-lg-3 mb-2">
        <div class="bml-stat {{ $tile['class'] }}">
            <div class="bml-stat-icon"><i class="fas {{ $tile['icon'] }}"></i></div>
            <div>
                <div class="bml-stat-value">{{ number_format($tile['value']) }}</div>
                <div class="bml-stat-label">{{ $tile['label'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-filter"></i> Filters</div>
    </div>
    <form action="{{ route('school.biometric.logs.index') }}" method="GET">
        <div class="tpl-card-body tpl-form">
            <div class="row">
                <div class="form-group col-md-3">
                    <label>Device</label>
                    <select name="device_id" class="form-control">
                        <option value="">-- All Devices --</option>
                        @foreach($devices as $device)
                        <option value="{{ $device->id }}" {{ $deviceId == $device->id ? 'selected' : '' }}>
                            {{ $device->name }} ({{ $device->ip_address }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label>From</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="form-group col-md-2">
                    <label>To</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Direction</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Check-IN</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Check-OUT</option>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Search</label>
                    <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Name or device user ID…">
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.biometric.logs.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-redo mr-1"></i>Reset</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i>Apply</button>
        </div>
    </form>
</div>

{{-- Records --}}
<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-clipboard-list"></i> Attendance Records</div>
        <div class="text-muted small">Raw punches straight off the devices — full history</div>
    </div>
    <div class="tpl-card-body p-0">
        <div class="table-responsive">
            <table class="table tpl-table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Person</th>
                        <th>Device</th>
                        <th>Direction</th>
                        <th>Method</th>
                        <th>Processed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php $person = ($people ?? collect())->get($log->biometric_device_id . '|' . $log->user_id); @endphp
                    <tr>
                        <td class="text-nowrap">{{ $log->timestamp }}</td>
                        <td>
                            @if($person)
                                <span class="bml-person">{{ $person['name'] }}</span>
                                @if($person['type'] !== 'device')
                                    <span class="tpl-type-chip {{ $person['type'] === 'student' ? 'is-student' : 'is-staff' }}">
                                        {{ ucfirst($person['type']) }}
                                    </span>
                                @endif
                                @if($person['ref'])
                                    <span class="text-muted small ml-1">{{ $person['ref'] }}</span>
                                @endif
                                <span class="badge badge-light border ml-1" title="Device user ID">{{ $log->user_id }}</span>
                            @else
                                <span class="badge badge-secondary">{{ $log->user_id }}</span>
                                <small class="text-muted ml-1" title="This device ID is not linked to a student or staff member yet — map it from the device's Control Panel">unmapped</small>
                            @endif
                        </td>
                        <td>{{ $log->device ? $log->device->name : 'Unknown' }}</td>
                        <td>
                            @if($log->status == 0)
                                <span class="badge badge-success">Check-IN</span>
                            @elseif($log->status == 1)
                                <span class="badge badge-warning">Check-OUT</span>
                            @else
                                <span class="badge badge-secondary">{{ $log->status }}</span>
                            @endif
                        </td>
                        <td>
                            @if($log->verification_mode == 1)
                                <i class="fas fa-fingerprint text-primary mr-1"></i> Fingerprint
                            @else
                                <i class="fas fa-id-card text-info mr-1"></i> Card / Other
                            @endif
                        </td>
                        <td>
                            @if($log->is_processed)
                                <span class="badge badge-success">Yes</span>
                            @else
                                <span class="badge badge-warning">Pending</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            No punches match these filters.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($logs->hasPages())
    <div class="tpl-card-foot justify-content-center">
        {{ $logs->links() }}
    </div>
    @endif
</div>
@stop

@section('css')
<style>
    .bml-stat {
        display: flex; align-items: center; gap: 12px;
        background: #fff; border: 1px solid var(--tpl-border); border-radius: 10px;
        padding: 12px 14px; height: 100%;
    }
    .bml-stat-icon {
        width: 38px; height: 38px; border-radius: 9px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center; font-size: 1rem;
    }
    .bml-stat.is-primary .bml-stat-icon { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .bml-stat.is-green .bml-stat-icon { background: #ecfdf5; color: #047857; }
    .bml-stat.is-amber .bml-stat-icon { background: #fef3c7; color: #b45309; }
    .bml-stat.is-slate .bml-stat-icon { background: #f1f5f9; color: #475569; }
    .bml-stat-value { font-size: 1.35rem; font-weight: 700; color: var(--tpl-text); line-height: 1.1; }
    .bml-stat-label { font-size: .74rem; color: var(--tpl-text-3); text-transform: uppercase; letter-spacing: .02em; }
    .bml-person { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
