@extends('adminlte::page')

@section('title', 'Backup Center')

@section('content_header')
    <h1><i class="fas fa-database text-primary mr-2"></i>Backup Center</h1>
@stop

@section('content')
<div class="container-fluid">

    <p class="text-muted">
        Full-system database backups — <strong>every school and all platform data</strong> in one restorable file.
        Works on any hosting (pure PHP, no <code>mysqldump</code> needed).
        <span class="badge badge-dark ml-1"><i class="fas fa-lock mr-1"></i>Root Admin Only</span>
    </p>

    @if($demoMode)
        <div class="alert alert-danger shadow-sm">
            <i class="fas fa-user-shield mr-1"></i>
            <strong>Demo mode is ON</strong> — creating, downloading, deleting and restoring backups is
            <u>disabled for security</u> (demo mode hands out one-click logins, so backup data must never be exposed).
            Set <code>DEMO_MODE=false</code> to re-enable.
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle mr-1"></i>{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle mr-1"></i>{{ $errors->first() }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="row">
        {{-- ============ LEFT: create + list ============ --}}
        <div class="col-lg-8">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold text-primary">
                        <i class="fas fa-save mr-2"></i>Full Database Backups
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-light border" title="Current database size (data + indexes)">
                            <i class="fas fa-hdd mr-1"></i>DB: {{ $dbSizeMb }} MB
                        </span>
                        <span class="badge badge-light border" title="Free disk space">
                            <i class="fas fa-server mr-1"></i>Free: {{ number_format($diskFreeMb) }} MB
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start">
                        <form method="POST" action="{{ route('superadmin.backup-center.create') }}" id="create-backup-form" class="mr-2 mb-2">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg shadow-sm" id="btn-create-backup" {{ $demoMode ? 'disabled' : '' }}>
                                <i class="fas fa-database mr-1"></i> Create Database Backup
                            </button>
                        </form>
                        <form method="POST" action="{{ route('superadmin.backup-center.create-files') }}" id="create-files-form" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary btn-lg shadow-sm" id="btn-create-files" {{ $demoMode ? 'disabled' : '' }}>
                                <i class="fas fa-folder-open mr-1"></i> Create Files Backup
                            </button>
                        </form>
                    </div>
                    <small class="text-muted d-block">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Database</strong> = every school's records. <strong>Files</strong> = all uploaded
                        media/documents in <code>storage/</code>, zipped. Both run immediately — the page waits until
                        the backup finishes. Schools stay online during backups.
                        @if($mediaOnCloud)
                            <span class="text-warning d-block mt-1">
                                <i class="fas fa-cloud mr-1"></i>Some media disks are on cloud storage — those files
                                are not included in a local files backup; use bucket versioning/replication.
                            </span>
                        @endif
                    </small>

                    <hr>

                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Backup file</th>
                                    <th style="width:100px">Size</th>
                                    <th style="width:170px">Created</th>
                                    <th style="width:210px" class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backups as $b)
                                    <tr>
                                        <td class="align-middle">
                                            <i class="fas {{ $b['type'] === 'files' ? 'fa-folder-open' : 'fa-database' }} text-muted mr-1"></i>
                                            <span class="text-monospace small">{{ $b['filename'] }}</span>
                                            @if($b['type'] === 'files')
                                                <span class="badge badge-info ml-1">files</span>
                                            @endif
                                            @if(str_starts_with($b['filename'], 'pre-restore-'))
                                                <span class="badge badge-warning ml-1" title="Automatic safety backup taken just before a restore">safety</span>
                                            @endif
                                        </td>
                                        <td class="align-middle">{{ $b['size_mb'] }} MB</td>
                                        <td class="align-middle text-muted small">
                                            {{ \Carbon\Carbon::createFromTimestamp($b['mtime'])->format('d M Y, H:i') }}
                                            <div style="font-size:11px;">{{ \Carbon\Carbon::createFromTimestamp($b['mtime'])->diffForHumans() }}</div>
                                        </td>
                                        <td class="align-middle text-right">
                                            @if($demoMode)
                                                <span class="badge badge-secondary" title="Disabled in demo mode">
                                                    <i class="fas fa-lock mr-1"></i>demo locked
                                                </span>
                                            @else
                                                <a href="{{ route('superadmin.backup-center.download', $b['filename']) }}"
                                                   class="btn btn-outline-primary btn-sm" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                @if($b['type'] === 'database')
                                                    <button type="button" class="btn btn-outline-warning btn-sm btn-restore"
                                                            data-filename="{{ $b['filename'] }}" title="Restore this backup">
                                                        <i class="fas fa-history"></i> Restore
                                                    </button>
                                                @endif
                                                <form method="POST" action="{{ route('superadmin.backup-center.destroy', $b['filename']) }}"
                                                      class="d-inline" onsubmit="return confirm('Delete backup {{ $b['filename'] }}?\n\nThis cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox mr-1"></i>
                                            No full-system backups yet. Click <strong>Create Database Backup</strong> to take your first one.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ RIGHT: schedule + notes ============ --}}
        <div class="col-lg-4">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold text-success">
                        <i class="fas fa-clock mr-2"></i>Automatic Backups
                    </h3>
                    <div class="card-tools">
                        @if($schedule['enabled'])
                            <span class="badge badge-success">ON</span>
                        @else
                            <span class="badge badge-secondary">OFF</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('superadmin.backup-center.schedule') }}">
                        @csrf
                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="sched-enabled" name="enabled" value="1"
                                   {{ $schedule['enabled'] ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="sched-enabled">
                                Enable scheduled full backups
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold mb-1">Frequency</label>
                            <select name="frequency" id="sched-frequency" class="form-control form-control-sm">
                                <option value="daily"  {{ $schedule['frequency'] === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="weekly" {{ $schedule['frequency'] === 'weekly' ? 'selected' : '' }}>Weekly</option>
                            </select>
                        </div>

                        <div class="form-group" id="sched-day-group">
                            <label class="small font-weight-bold mb-1">Day (weekly)</label>
                            <select name="day" class="form-control form-control-sm">
                                @foreach(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $i => $dayName)
                                    <option value="{{ $i }}" {{ $schedule['day'] === $i ? 'selected' : '' }}>{{ $dayName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold mb-1">Time (server time)</label>
                            <input type="time" name="time" class="form-control form-control-sm" value="{{ $schedule['time'] }}" required>
                            <small class="text-muted">Pick a quiet hour, e.g. 02:30.</small>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold mb-1">Keep backups for (days)</label>
                            <input type="number" name="keep_days" class="form-control form-control-sm"
                                   min="1" max="365" value="{{ $schedule['keep_days'] }}" required>
                            <small class="text-muted">When the scheduled backup runs, <strong>all</strong> backups older than this (manual too) are deleted — download the ones you want to keep.</small>
                        </div>

                        <button type="submit" class="btn btn-success btn-sm btn-block" {{ $demoMode ? 'disabled' : '' }}>
                            <i class="fas fa-save mr-1"></i> Save Schedule
                        </button>
                    </form>
                </div>
            </div>

            <div class="card bg-light shadow-sm">
                <div class="card-body small">
                    <h6 class="font-weight-bold"><i class="fas fa-shield-alt text-success mr-1"></i>Good to know</h6>
                    <ul class="pl-3 mb-2">
                        <li><strong>Database backup</strong> = all schools + platform data. <strong>Files backup</strong> = uploaded media/documents. For full disaster recovery keep a recent copy of <em>both</em>, downloaded off-server.</li>
                        <li>Restoring is protected: you must type <code>RESTORE</code>, and an automatic <em>pre-restore safety backup</em> of the current data is taken first.</li>
                        <li>Only restore a backup taken on the <strong>same software version</strong> — after a software update, take a fresh backup.</li>
                        <li><strong>Download backups regularly.</strong> An on-server backup cannot protect against disk failure.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============ Restore modal ============ --}}
<div class="modal fade" id="restore-modal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('superadmin.backup-center.restore') }}" class="modal-content" id="restore-form">
            @csrf
            <input type="hidden" name="filename" id="restore-filename">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Restore Database
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>
                    You are about to restore
                    <strong class="text-monospace" id="restore-filename-label"></strong>
                    over the <strong>entire live database</strong> — every school.
                </p>
                <div class="alert alert-warning small mb-3">
                    <ul class="pl-3 mb-0">
                        <li>All data entered <strong>after this backup was taken will be lost</strong>.</li>
                        <li>The site goes into maintenance mode during the restore.</li>
                        <li>A <strong>pre-restore safety backup</strong> of the current data is taken automatically first, so this action is reversible.</li>
                        <li>Only restore a backup from the <strong>same software version</strong>.</li>
                    </ul>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold small">Type <code>RESTORE</code> (capitals) to confirm:</label>
                    <input type="text" name="confirm_text" id="restore-confirm-input" class="form-control"
                           autocomplete="off" placeholder="RESTORE" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning font-weight-bold" id="restore-submit" disabled>
                    <i class="fas fa-history mr-1"></i> Restore Now
                </button>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Create-backup button: show a busy state while the request runs
    var createForm = document.getElementById('create-backup-form');
    var btnCreate = document.getElementById('btn-create-backup');
    if (createForm && btnCreate) {
        createForm.addEventListener('submit', function () {
            btnCreate.disabled = true;
            btnCreate.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Creating backup… please wait';
        });
    }

    var filesForm = document.getElementById('create-files-form');
    var btnFiles = document.getElementById('btn-create-files');
    if (filesForm && btnFiles) {
        filesForm.addEventListener('submit', function () {
            btnFiles.disabled = true;
            btnFiles.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Zipping files… please wait';
        });
    }

    // Weekly day selector only makes sense for weekly frequency
    var freq = document.getElementById('sched-frequency');
    var dayGroup = document.getElementById('sched-day-group');
    function syncDayVisibility() {
        if (freq && dayGroup) dayGroup.style.display = freq.value === 'weekly' ? '' : 'none';
    }
    if (freq) { freq.addEventListener('change', syncDayVisibility); syncDayVisibility(); }

    // Restore modal wiring
    var confirmInput = document.getElementById('restore-confirm-input');
    var restoreSubmit = document.getElementById('restore-submit');
    var restoreForm = document.getElementById('restore-form');

    document.querySelectorAll('.btn-restore').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var filename = btn.dataset.filename;
            document.getElementById('restore-filename').value = filename;
            document.getElementById('restore-filename-label').textContent = filename;
            confirmInput.value = '';
            restoreSubmit.disabled = true;
            $('#restore-modal').modal('show');
        });
    });

    if (confirmInput) {
        confirmInput.addEventListener('input', function () {
            restoreSubmit.disabled = confirmInput.value !== 'RESTORE';
        });
    }

    if (restoreForm) {
        restoreForm.addEventListener('submit', function () {
            restoreSubmit.disabled = true;
            restoreSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Restoring… do not close this page';
        });
    }
});
</script>
@stop
