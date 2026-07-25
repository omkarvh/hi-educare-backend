@extends('adminlte::page')

@section('title', 'Monitoring Logs - Face Detection Surveillance')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-0"><i class="fas fa-shield-alt text-warning mr-2"></i> Monitoring Logs</h1>
        <a href="{{ route('school.biometric.devices.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back to Devices
        </a>
    </div>
@stop

@section('content')

    {{-- Filters --}}
    <div class="card card-outline card-info collapsed-card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filters</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('school.biometric.monitoring_logs') }}">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><i class="fas fa-video mr-1"></i> Camera</label>
                            <select name="device_id" class="form-control form-control-sm">
                                <option value="">All Cameras</option>
                                @foreach($devices as $d)
                                    <option value="{{ $d->id }}" {{ request('device_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label><i class="fas fa-calendar mr-1"></i> Date From</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label><i class="fas fa-calendar mr-1"></i> Date To</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label><i class="fas fa-eye mr-1"></i> Type</label>
                            <select name="detection_type" class="form-control form-control-sm">
                                <option value="">All Types</option>
                                <option value="face" {{ request('detection_type') == 'face' ? 'selected' : '' }}>Face</option>
                                <option value="qr" {{ request('detection_type') == 'qr' ? 'selected' : '' }}>QR Code</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input" id="unknown_only" name="unknown_only" value="1" {{ request('unknown_only') ? 'checked' : '' }}>
                                <label class="custom-control-label text-danger" for="unknown_only"><i class="fas fa-user-secret mr-1"></i> Unknown Only</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-info btn-sm btn-block"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Stats Summary --}}
    <div class="row">
        <div class="col-md-3">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $logs->total() }}</h3>
                    <p>Total Detections</p>
                </div>
                <div class="icon"><i class="fas fa-eye"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $logs->where('detected_user_id', '!=', null)->count() }}</h3>
                    <p>Recognized Faces</p>
                </div>
                <div class="icon"><i class="fas fa-user-check"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $logs->where('detected_user_id', null)->count() }}</h3>
                    <p>Unknown Faces</p>
                </div>
                <div class="icon"><i class="fas fa-user-secret"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $logs->where('is_live', false)->count() }}</h3>
                    <p>Spoof Attempts</p>
                </div>
                <div class="icon"><i class="fas fa-mask"></i></div>
            </div>
        </div>
    </div>

    {{-- Detection Logs Table --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list mr-1"></i> Detection Events</h3>
            <div class="card-tools">
                <span class="badge badge-info">{{ $logs->total() }} records</span>
            </div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped table-sm">
                <thead class="bg-dark">
                    <tr>
                        <th style="width: 70px;">Snapshot</th>
                        <th>Person</th>
                        <th>Camera</th>
                        <th>Type</th>
                        <th>Confidence</th>
                        <th>Liveness</th>
                        <th>Detected At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr class="{{ $log->detected_user_id ? '' : 'table-danger' }} {{ !$log->is_live ? 'table-warning' : '' }}">
                        <td class="text-center">
                            @if($log->snapshot_path)
                                <a href="{{ \App\Support\Media::url($log->snapshot_path) }}" target="_blank" title="View Full Size">
                                    <img src="{{ \App\Support\Media::url($log->snapshot_path) }}"
                                         alt="Snapshot"
                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 2px solid {{ $log->detected_user_id ? '#28a745' : '#dc3545' }};"
                                         loading="lazy">
                                </a>
                            @else
                                <span class="text-muted"><i class="fas fa-image fa-2x"></i></span>
                            @endif
                        </td>
                        <td>
                            @if($log->detected_user_id)
                                <strong>{{ $log->detected_name ?? $log->detected_user_id }}</strong>
                                <small class="text-muted d-block">ID: {{ $log->detected_user_id }}</small>
                            @else
                                <span class="badge badge-danger"><i class="fas fa-user-secret mr-1"></i> Unknown Person</span>
                            @endif
                        </td>
                        <td>
                            <small>{{ $log->device ? $log->device->name : 'N/A' }}</small>
                        </td>
                        <td>
                            @if($log->detection_type === 'face')
                                <span class="badge badge-primary"><i class="fas fa-smile mr-1"></i> Face</span>
                            @else
                                <span class="badge badge-secondary"><i class="fas fa-qrcode mr-1"></i> QR</span>
                            @endif
                        </td>
                        <td>
                            @if($log->confidence !== null)
                                @php
                                    $conf = $log->confidence;
                                    $color = $conf < 0.35 ? 'success' : ($conf < 0.45 ? 'warning' : 'danger');
                                    $pct = max(0, min(100, (1 - $conf) * 100));
                                @endphp
                                <div class="progress progress-xs" style="width: 80px;" title="Distance: {{ number_format($conf, 3) }}">
                                    <div class="progress-bar bg-{{ $color }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <small class="text-muted">{{ number_format($conf, 3) }}</small>
                            @else
                                <small class="text-muted">—</small>
                            @endif
                        </td>
                        <td>
                            @if($log->is_live)
                                <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Live</span>
                            @else
                                <span class="badge badge-danger"><i class="fas fa-mask mr-1"></i> SPOOF</span>
                            @endif
                        </td>
                        <td>
                            <small>{{ $log->detected_at->format('d M Y') }}</small>
                            <small class="text-muted d-block">{{ $log->detected_at->format('h:i:s A') }}</small>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="fas fa-shield-alt fa-3x text-muted mb-2 d-block"></i>
                            <span class="text-muted">No monitoring detections found. Enable monitoring mode on a camera to start tracking.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="card-footer clearfix">
            {{ $logs->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    {{-- Retention Notice --}}
    <div class="callout callout-warning py-2">
        <small><i class="fas fa-clock mr-1"></i> <strong>Data Retention:</strong> Monitoring logs and snapshots are automatically purged after <strong>7 days</strong> to conserve storage.</small>
    </div>

@stop
