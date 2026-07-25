@extends('adminlte::page')

@section('title', 'Cron Job Monitoring')

@section('content_header')
<div class="d-flex justify-content-between">
    <h1>Cron Job Monitoring</h1>
    <div class="alert alert-{{ $isCronRunning ? 'success' : 'danger' }} mb-0 py-1 px-3">
        <i class="fas fa-{{ $isCronRunning ? 'check-circle' : 'exclamation-triangle' }}"></i>
        System Crons: {{ $isCronRunning ? 'Running' : 'Not Detected in last 24h' }}
    </div>
</div>
@stop

@section('content')
<div class="row">
    {{-- Scheduled Tasks Card --}}
    <div class="col-md-6">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clock"></i> Active Scheduled Tasks</h3>
            </div>
            <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Command</th>
                            <th>Schedule</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($scheduledTasks as $task)
                        <tr title="{{ $task['description'] }}">
                            <td><code>{{ $task['command'] }}</code></td>
                            <td><span class="badge badge-info">{{ $task['expression'] }}</span></td>
                            <td class="text-right">
                                <form action="{{ route('superadmin.cron.run') }}" method="POST" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="command" value="{{ $task['command'] }}">
                                    <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Run this scheduled task manually now?')">
                                        <i class="fas fa-play"></i> Run
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Manual Utility Commands Card --}}
    <div class="col-md-6">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-tools"></i> All System Utilities (Manual)</h3>
            </div>
            <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Command Signature</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($availableCommands as $cmd)
                        <tr title="{{ $cmd['description'] }}">
                            <td><code>{{ $cmd['name'] }}</code></td>
                            <td class="text-right">
                                <form action="{{ route('superadmin.cron.run') }}" method="POST" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="command" value="{{ explode(' ', $cmd['name'])[0] }}">
                                    <button type="submit" class="btn btn-xs btn-outline-secondary" onclick="return confirm('Manually trigger this system utility?')">
                                        <i class="fas fa-bolt"></i> Run
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Execution History Card --}}
    <div class="col-md-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Execution History</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Command</th>
                            <th>Started</th>
                            <th>Duration</th>
                            <th>Exit Code</th>
                            <th>Server</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentLogs as $log)
                        @php
                        $duration = $log->completed_at ? $log->started_at->diffInSeconds($log->completed_at) : 'Running...';
                        @endphp
                        <tr>
                            <td>#{{ $log->id }}</td>
                            <td><code>{{ $log->command }}</code></td>
                            <td>{{ $log->started_at->format('M d, H:i:s') }}</td>
                            <td>{{ $duration }}{{ is_numeric($duration) ? 's' : '' }}</td>
                            <td>
                                <span class="badge badge-{{ $log->exit_code === 0 ? 'success' : 'danger' }}">
                                    {{ $log->exit_code === 0 ? 'SUCCESS' : 'FAILED (' . $log->exit_code . ')' }}
                                </span>
                            </td>
                            <td><small>{{ $log->server_name }}</small></td>
                            <td class="text-right">
                                <a href="{{ route('superadmin.cron.show', $log->id) }}" class="btn btn-xs btn-info">
                                    <i class="fas fa-eye"></i> Logs
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">No execution logs found yet. Ensure BaseCommand is used.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer clearfix">
                {{ $recentLogs->links() }}
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card card-outline card-dark">
            <div class="card-header">
                <h3 class="card-title text-bold"><i class="fas fa-book"></i> Server Setup & Environment Documentation</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h5><i class="fas fa-server"></i> 1. Shared Hosting (cPanel/Plesk)</h5>
                        <p class="text-muted small">Most hosting providers allow you to set up Cron Jobs via a UI.</p>
                        <ol class="small">
                            <li>Log in to <strong>cPanel</strong> and search for <strong>"Cron Jobs"</strong>.</li>
                            <li>Select <strong>"Once Per Minute"</strong> (* * * * *) from the settings.</li>
                            <li>Enter the following command (replace with your actual path):
                                <div class="bg-light p-2 mt-1 border rounded">
                                    <code>php {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1</code>
                                </div>
                            </li>
                            <li>Save. Laravel will now handle all sub-tasks automatically.</li>
                        </ol>
                    </div>
                    <div class="col-md-4 border-left border-right">
                        <h5><i class="fab fa-ubuntu"></i> 2. VPS / Ubuntu / Debian</h5>
                        <p class="text-muted small">Use the system terminal to manage the crontab directly.</p>
                        <ol class="small">
                            <li>SSH into your server and run: <code>crontab -e</code></li>
                            <li>Add this line at the very bottom of the file:
                                <div class="bg-light p-2 mt-1 border rounded">
                                    <code>* * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1</code>
                                </div>
                            </li>
                            <li>Press <code>Ctrl+O</code> then <code>Enter</code> to save, and <code>Ctrl+X</code> to exit.</li>
                            <li>The scheduler is now active and will log all activity here.</li>
                        </ol>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-cogs"></i> 3. Supervisor (Queue Workers)</h5>
                        <p class="text-muted small">For real-time tasks like Biometric Processing or Notifications.</p>
                        <p class="small">Create a config file in <code>/etc/supervisor/conf.d/project-worker.conf</code>:</p>
                        <pre class="bg-dark p-2 text-white small rounded" style="font-size: 10px;">
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php {{ base_path('artisan') }} queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile={{ storage_path('logs/worker.log') }}</pre>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light p-2">
                <span class="text-muted small"><i class="fas fa-info-circle"></i> <strong>Pro Tip:</strong> Use the <strong>"Run"</strong> buttons above to test commands manually before setting up the system cron. All manual runs are logged in the <strong>Execution History</strong>.</span>
            </div>
        </div>
    </div>
</div>
@stop