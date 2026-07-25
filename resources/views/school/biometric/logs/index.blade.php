@extends('adminlte::page')

@section('title', 'Biometric Logs')

@section('content_header')
    <h1>Biometric Attendance Logs</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Attendance Records</h3>
            <div class="card-tools">
                <form action="{{ route('school.biometric.logs.index') }}" method="GET" class="form-inline">
                    <select name="device_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">-- All Devices --</option>
                        @foreach($devices as $device)
                            <option value="{{ $device->id }}" {{ $deviceId == $device->id ? 'selected' : '' }}>
                                {{ $device->name }} ({{ $device->ip_address }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped table-sm">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User ID</th>
                        <th>Device</th>
                        <th>Status</th>
                        <th>Processed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->timestamp }}</td>
                            <td><span class="badge badge-secondary">{{ $log->user_id }}</span></td>
                            <td>{{ $log->device ? $log->device->name : 'Unknown' }}</td>
                            <td>
                                @if($log->verification_mode == 1)
                                    <i class="fas fa-fingerprint text-primary" title="Fingerprint"></i>
                                @else
                                    <i class="fas fa-id-card text-info" title="Card/Other"></i>
                                @endif
                                
                                <span class="ml-2">
                                    @if($log->status == 0) Check-IN
                                    @elseif($log->status == 1) Check-OUT
                                    @else {{ $log->status }} @endif
                                </span>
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
                            <td colspan="5" class="text-center p-3">No logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $logs->appends(['device_id' => $deviceId])->links() }}
        </div>
    </div>
@stop
