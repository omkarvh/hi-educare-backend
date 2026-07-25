@extends('adminlte::page')

@section('title', 'Cron Log Details')

@section('content_header')
<div class="d-flex justify-content-between">
    <h1>Cron Log Details: #{{ $log->id }}</h1>
    <a href="{{ route('superadmin.cron.index') }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Back to Monitor</a>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-md-4">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Execution Info</h3>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-unbordered mb-3">
                    <li class="list-group-item">
                        <b>Command</b> <a class="float-right"><code>{{ $log->command }}</code></a>
                    </li>
                    <li class="list-group-item">
                        <b>Status</b>
                        <span class="float-right badge badge-{{ $log->exit_code === 0 ? 'success' : 'danger' }}">
                            {{ $log->exit_code === 0 ? 'SUCCESS' : 'FAILED' }}
                        </span>
                    </li>
                    <li class="list-group-item">
                        <b>Started</b> <span class="float-right">{{ $log->started_at }}</span>
                    </li>
                    <li class="list-group-item">
                        <b>Completed</b> <span class="float-right">{{ $log->completed_at ?: 'N/A' }}</span>
                    </li>
                    <li class="list-group-item">
                        <b>Duration</b>
                        <span class="float-right">
                            {{ $log->completed_at ? $log->started_at->diffInSeconds($log->completed_at) . ' seconds' : 'In Progress' }}
                        </span>
                    </li>
                    <li class="list-group-item">
                        <b>Environment</b> <span class="float-right text-uppercase">{{ $log->environment }}</span>
                    </li>
                    <li class="list-group-item">
                        <b>Server</b> <span class="float-right">{{ $log->server_name }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        {{-- Error Card --}}
        @if($log->error)
        <div class="card card-outline card-danger">
            <div class="card-header">
                <h3 class="card-title text-danger"><i class="fas fa-bug"></i> Error Trace</h3>
            </div>
            <div class="card-body bg-light">
                <pre class="mb-0" style="white-space: pre-wrap; word-break: break-all;">{{ $log->error }}</pre>
            </div>
        </div>
        @endif

        {{-- Output Card --}}
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-terminal"></i> Console Output</h3>
            </div>
            <div class="card-body bg-dark">
                <pre class="mb-0 text-white" style="white-space: pre-wrap; word-break: break-all;">{{ $log->output ?: 'No output recorded.' }}</pre>
            </div>
        </div>
    </div>
</div>
@stop