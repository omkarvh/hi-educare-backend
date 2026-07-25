@extends('adminlte::page')

@section('title', 'Manage Backups - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>Manage Backups: {{ $school->name }}</h1>
    <a href="{{ route('superadmin.schools.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Schools</a>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        {{-- Display Artisan Output --}}
        @if(session('restore_output'))
        <div class="card {{ session('restore_mode') === 'dry-run' ? 'card-warning' : 'card-success' }}">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas {{ session('restore_mode') === 'dry-run' ? 'fa-vial' : 'fa-check-circle' }}"></i> 
                    Restore Result ({{ strtoupper(session('restore_mode')) }})
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="remove"><i class="fas fa-times"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <pre class="m-0 p-3" style="max-height: 400px; overflow-y: auto; background-color: #2b2b2b; color: #a9b7c6; border-radius: 0 0 0.25rem 0.25rem;">{{ session('restore_output') }}</pre>
            </div>
        </div>
        @endif

        {{-- Display Standard Errors --}}
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-ban"></i> Error!</h5>
            {{ session('error') }}
        </div>
        @endif

        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Available Backups</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Size</th>
                            <th>Created On</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($backups as $backup)
                        <tr>
                            <td><strong>{{ $backup['name'] }}</strong></td>
                            <td>{{ $backup['size'] }} MB</td>
                            <td>{{ $backup['last_modified']->format('d M, Y h:i A') }}</td>
                            <td class="text-right">
                                @if(config('app.demo_mode'))
                                <span class="badge badge-secondary p-2" title="Restore is disabled in demo mode for security">
                                    <i class="fas fa-lock mr-1"></i> Disabled in demo mode
                                </span>
                                @else
                                <form action="{{ route('superadmin.schools.restore-backup', $school->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="backup_path" value="{{ $backup['path'] }}">
                                    <input type="hidden" name="mode" value="dry-run">
                                    <button type="submit" class="btn btn-sm btn-warning" title="Test Restore without saving">
                                        <i class="fas fa-vial"></i> Dry Run
                                    </button>
                                </form>

                                <form action="{{ route('superadmin.schools.restore-backup', $school->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="backup_path" value="{{ $backup['path'] }}">
                                    <input type="hidden" name="mode" value="force">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('WARNING: This will obliterate the current database for this school and replace it with this backup. THIS ACTION IS IRREVERSIBLE. Are you absolutely sure?');" title="Restore Data!">
                                        <i class="fas fa-database"></i> Restore (Force)
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4">
                                <span class="text-muted">No backups found for this school on the local storage disk.</span>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
