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

        {{-- Off-site Copies (disaster recovery) — pull a backup back from R2 / B2 --}}
        <div class="card card-info card-outline">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-cloud-download-alt"></i> Off-site Copies (Cloudflare R2 / Backblaze B2)</h3>
                <button type="button" id="loadOffsiteBtn" class="btn btn-sm btn-info">
                    <i class="fas fa-sync"></i> Load off-site backups
                </button>
            </div>
            <div class="card-body">
                <p class="text-muted mb-2">
                    Pull a backup that was sent off-site back onto this server. Downloading <strong>adds</strong> it to the Available Backups list below — it never deletes or overwrites existing backups. After it downloads, use <strong>Dry Run</strong> then <strong>Restore</strong> as usual.
                </p>
                <div class="callout callout-info py-2 mb-3">
                    <small>
                        <strong>Total-disaster / manual recovery:</strong> if this server is gone, download the <code>.zip</code> straight from your Cloudflare/Backblaze dashboard and drop it into
                        <code>storage/app/backups/school-backups/school_{{ $school->id }}/</code> on the new server — it appears here and restores normally. Telegram copies (database-only) are downloaded from the chat the same way.
                    </small>
                </div>
                <div id="offsiteResult"><span class="text-muted"><i class="fas fa-info-circle"></i> Click “Load off-site backups” to see what’s stored in this school’s R2 / Backblaze.</span></div>
            </div>
        </div>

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

@section('js')
<script>
(function () {
    var LIST_URL = "{{ route('superadmin.schools.offsite-backups', $school->id) }}";
    var PULL_URL = "{{ route('superadmin.schools.pull-offsite', $school->id) }}";
    var CSRF     = "{{ csrf_token() }}";
    var btn = document.getElementById('loadOffsiteBtn');
    var box = document.getElementById('offsiteResult');
    if (!btn) return;

    function esc(s) { var d = document.createElement('div'); d.textContent = (s == null ? '' : s); return d.innerHTML; }

    function load() {
        btn.disabled = true;
        box.innerHTML = '<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Contacting your off-site storage…</div>';
        fetch(LIST_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                btn.disabled = false;
                if (!d.ok) { box.innerHTML = '<div class="text-danger">Could not load off-site backups.</div>'; return; }

                var html = '';
                if (d.errors && d.errors.length) {
                    html += '<div class="alert alert-warning py-2"><ul class="mb-0">';
                    d.errors.forEach(function (e) { html += '<li>' + esc(e) + '</li>'; });
                    html += '</ul></div>';
                }
                if (!d.items.length) {
                    html += '<div class="text-muted">No off-site backups found. Configure R2 / Backblaze in the school panel → Backup Management → Off-site Copies, or none have been uploaded yet.</div>';
                    box.innerHTML = html; return;
                }
                html += '<table class="table table-sm table-hover"><thead><tr><th>File</th><th>Where</th><th>Size</th><th>Modified</th><th class="text-right">Action</th></tr></thead><tbody>';
                d.items.forEach(function (it) {
                    html += '<tr>'
                        + '<td><strong>' + esc(it.name) + '</strong></td>'
                        + '<td>' + esc(it.destination_label) + ' <span class="badge badge-secondary">' + esc(it.driver) + '</span></td>'
                        + '<td>' + esc(it.size) + ' MB</td>'
                        + '<td>' + esc(it.modified) + '</td>'
                        + '<td class="text-right">'
                        + (it.already_local
                            ? '<span class="badge badge-success p-2">Already on server</span>'
                            : '<button class="btn btn-sm btn-primary pull-btn" data-id="' + it.destination_id + '" data-path="' + esc(it.path) + '"><i class="fas fa-download"></i> Download to server</button>')
                        + '</td></tr>';
                });
                html += '</tbody></table>';
                box.innerHTML = html;
                bindPull();
            })
            .catch(function () { btn.disabled = false; box.innerHTML = '<div class="text-danger">Network error loading off-site backups.</div>'; });
    }

    function bindPull() {
        box.querySelectorAll('.pull-btn').forEach(function (b) {
            b.addEventListener('click', function () {
                b.disabled = true;
                b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Downloading…';
                var fd = new FormData();
                fd.append('destination_id', b.getAttribute('data-id'));
                fd.append('path', b.getAttribute('data-path'));
                fetch(PULL_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.ok) { alert(d.message); window.location.reload(); }
                    else { alert(d.message || 'Download failed.'); b.disabled = false; b.innerHTML = '<i class="fas fa-download"></i> Download to server'; }
                })
                .catch(function () { alert('Network error.'); b.disabled = false; b.innerHTML = '<i class="fas fa-download"></i> Download to server'; });
            });
        });
    }

    btn.addEventListener('click', load);
})();
</script>
@stop
