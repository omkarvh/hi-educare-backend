@extends('adminlte::page')

@section('title', 'Agent System Logs')

@section('content_header')@stop

@section('content')
@include('school.biometric._header', ['activeTab' => 'agent'])
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Windows Agent Debug Logs</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped table-sm text-sm">
                <thead>
                    <tr>
                        <th style="width: 150px">Timestamp</th>
                        <th style="width: 100px">Level</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->timestamp->format('Y-m-d H:i:s') }}</td>
                            <td>
                                @if($log->level == 'error')
                                    <span class="badge badge-danger">ERROR</span>
                                @elseif($log->level == 'warning')
                                    <span class="badge badge-warning">WARN</span>
                                @else
                                    <span class="badge badge-info">INFO</span>
                                @endif
                            </td>
                            <td>{{ $log->message }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted">No system logs received yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer clearfix">
            {{ $logs->links() }}
        </div>
    </div>
@stop

@section('css')
@stop

@section('js')
@stop
