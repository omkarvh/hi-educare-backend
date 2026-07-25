@extends('adminlte::page')

@section('title', 'App Distribution')

@section('content_header')
    <h1><i class="fas fa-mobile-alt text-primary mr-2"></i>App Distribution</h1>
@stop

@section('content')
<div class="container-fluid">

    <p class="text-muted">
        Upload the app installers (<code>.apk</code> / <code>.exe</code>) and/or set store links per app.
        Enabled apps become downloadable from the panels via the "Get the Apps" drawer and the parent portal.
        <span class="badge badge-dark ml-1"><i class="fas fa-lock mr-1"></i>Changes: Root Admin Only</span>
    </p>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-1"></i>{{ $errors->first() }}
        </div>
    @endif

    @foreach ($apps as $appKey => $app)
        @php
            $enabled    = ($settings["appdist_{$appKey}_enabled"] ?? '0') === '1';
            $playUrl    = $settings["appdist_{$appKey}_play_url"] ?? '';
            $storeUrl   = $settings["appdist_{$appKey}_appstore_url"] ?? '';
            $audiences  = array_filter(explode(',', $settings["appdist_{$appKey}_audiences"] ?? ''));
            $audienceLabels = ['school_admin' => 'School Admins', 'staff' => 'Staff', 'parent' => 'Parents'];
        @endphp

        <div class="card card-outline {{ $enabled ? 'card-success' : 'card-secondary' }}">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="{{ $app['icon'] }} mr-2"></i>{{ $app['label'] }}
                    @if ($enabled)
                        <span class="badge badge-success ml-2">Enabled</span>
                    @else
                        <span class="badge badge-secondary ml-2">Disabled</span>
                    @endif
                </h3>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">{{ $app['blurb'] }}</p>

                <div class="row">
                    {{-- ── Left: distribution settings ─────────────────────── --}}
                    <div class="col-lg-5 border-right">
                        <form method="POST" action="{{ route('superadmin.app-distribution.settings.save', $appKey) }}">
                            @csrf

                            <div class="custom-control custom-switch mb-3">
                                <input type="checkbox" class="custom-control-input" id="enabled_{{ $appKey }}"
                                       name="enabled" value="1" @checked($enabled)>
                                <label class="custom-control-label" for="enabled_{{ $appKey }}">
                                    Offer this app for download
                                </label>
                            </div>

                            @if (in_array('play', $app['stores']))
                                <div class="form-group">
                                    <label class="small mb-1"><i class="fab fa-google-play text-success mr-1"></i>Play Store URL <span class="text-muted">(optional)</span></label>
                                    <input type="url" name="play_url" class="form-control form-control-sm"
                                           placeholder="https://play.google.com/store/apps/details?id=..."
                                           value="{{ $playUrl }}">
                                </div>
                            @endif

                            @if (in_array('appstore', $app['stores']))
                                <div class="form-group">
                                    <label class="small mb-1"><i class="fab fa-apple text-dark mr-1"></i>App Store URL <span class="text-muted">(optional)</span></label>
                                    <input type="url" name="appstore_url" class="form-control form-control-sm"
                                           placeholder="https://apps.apple.com/app/..."
                                           value="{{ $storeUrl }}">
                                </div>
                            @endif

                            <div class="form-group">
                                <label class="small mb-1"><i class="fas fa-users mr-1"></i>Visible to</label>
                                <div>
                                    @foreach ($app['audiences'] as $aud)
                                        <div class="custom-control custom-checkbox custom-control-inline">
                                            <input type="checkbox" class="custom-control-input"
                                                   id="aud_{{ $appKey }}_{{ $aud }}" name="audiences[]"
                                                   value="{{ $aud }}" @checked(in_array($aud, $audiences))>
                                            <label class="custom-control-label" for="aud_{{ $appKey }}_{{ $aud }}">
                                                {{ $audienceLabels[$aud] }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-save mr-1"></i>Save Settings
                            </button>
                        </form>
                    </div>

                    {{-- ── Right: releases per platform ────────────────────── --}}
                    <div class="col-lg-7">
                        @foreach ($app['platforms'] as $platform)
                            @php
                                $isApk   = $platform === 'android_apk';
                                $key     = $appKey . '|' . $platform;
                                $history = $releases->get($key, collect());
                                $active  = $history->firstWhere('is_active', true);
                            @endphp

                            <div class="mb-3 {{ !$loop->last ? 'border-bottom pb-3' : '' }}">
                                <h6 class="font-weight-bold mb-2">
                                    <i class="{{ $isApk ? 'fab fa-android text-success' : 'fab fa-windows text-info' }} mr-1"></i>
                                    {{ $isApk ? 'Android APK' : 'Windows Installer' }}
                                </h6>

                                @if ($active)
                                    <div class="d-flex align-items-center flex-wrap mb-2">
                                        <span class="badge badge-success mr-2"><i class="fas fa-check mr-1"></i>Active</span>
                                        <span class="mr-3">
                                            <strong>{{ $active->version ?: 'Unversioned' }}</strong>
                                            <span class="text-muted small">· {{ $active->file_name }} · {{ $active->humanSize() }}</span>
                                        </span>
                                        <a href="{{ route('downloads.app', [$appKey, $platform]) }}"
                                           class="btn btn-xs btn-outline-primary mr-1">
                                            <i class="fas fa-download mr-1"></i>Test Download
                                        </a>
                                        <span class="text-muted small">by {{ $active->uploaded_by ?: '—' }} · {{ $active->created_at->format('d M Y') }}</span>
                                    </div>
                                @else
                                    <p class="text-muted small mb-2"><i class="fas fa-info-circle mr-1"></i>No file uploaded yet{{ $isApk ? ' — store links still work if set' : '' }}.</p>
                                @endif

                                {{-- Upload widget --}}
                                <div class="appdist-uploader border rounded p-2 bg-light"
                                     data-app="{{ $appKey }}" data-platform="{{ $platform }}">
                                    <div class="form-row align-items-end">
                                        <div class="col-md-5 mb-1">
                                            <input type="file" class="d-none appdist-file"
                                                   accept="{{ $isApk ? '.apk' : '.exe,.msi' }}">
                                            <button type="button" class="btn btn-sm btn-outline-secondary btn-block appdist-pick">
                                                <i class="fas fa-folder-open mr-1"></i><span>Choose {{ $isApk ? '.apk' : '.exe / .msi' }} file…</span>
                                            </button>
                                        </div>
                                        <div class="col-md-3 mb-1">
                                            <input type="text" class="form-control form-control-sm appdist-version"
                                                   placeholder="Version e.g. 1.4.0">
                                        </div>
                                        <div class="col-md-4 mb-1">
                                            <button type="button" class="btn btn-sm btn-success btn-block appdist-start" disabled>
                                                <i class="fas fa-cloud-upload-alt mr-1"></i>Upload &amp; Activate
                                            </button>
                                        </div>
                                    </div>
                                    <input type="text" class="form-control form-control-sm mt-1 appdist-notes"
                                           placeholder="Release notes (optional)">
                                    <div class="progress mt-2 appdist-progress" style="height: 14px; display:none;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%"></div>
                                    </div>
                                    <div class="small text-muted mt-1 appdist-status"></div>
                                </div>

                                {{-- History --}}
                                @if ($history->count() > ($active ? 1 : 0))
                                    <details class="mt-2">
                                        <summary class="small text-muted" style="cursor:pointer;">
                                            Previous uploads ({{ $history->count() - ($active ? 1 : 0) }})
                                        </summary>
                                        <table class="table table-sm mb-0 mt-1">
                                            @foreach ($history as $rel)
                                                @continue($rel->is_active)
                                                <tr>
                                                    <td class="small">{{ $rel->version ?: 'Unversioned' }} <span class="text-muted">· {{ $rel->file_name }} · {{ $rel->humanSize() }} · {{ $rel->created_at->format('d M Y') }}</span></td>
                                                    <td class="text-right py-1" style="width:170px;">
                                                        <form method="POST" action="{{ route('superadmin.app-distribution.releases.activate', $rel) }}" class="d-inline">
                                                            @csrf
                                                            <button class="btn btn-xs btn-outline-success" title="Serve this release"><i class="fas fa-undo mr-1"></i>Re-activate</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('superadmin.app-distribution.releases.destroy', $rel) }}" class="d-inline"
                                                              onsubmit="return confirm('Delete this release file permanently?');">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-xs btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </details>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endforeach

</div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var ROUTES = {
        init:     '{{ route("superadmin.app-distribution.upload.init") }}',
        chunk:    '{{ route("superadmin.app-distribution.upload.chunk") }}',
        finalize: '{{ route("superadmin.app-distribution.upload.finalize") }}'
    };
    var CSRF = '{{ csrf_token() }}';
    var SERVER_LIMIT = {{ (int) ($updaterInfo['effective_max_bytes'] ?? 2097152) }};
    var CHUNK_SIZE = Math.max(512 * 1024, Math.min(SERVER_LIMIT - (64 * 1024), 2 * 1024 * 1024));
    var MAX_BYTES = {{ $maxBytes }};

    function fmt(bytes) {
        if (bytes < 1048576) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    async function sha256Hex(file) {
        var buffer = await file.arrayBuffer();
        var hash = await crypto.subtle.digest('SHA-256', buffer);
        return Array.from(new Uint8Array(hash)).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
    }

    async function postJSON(url, body) {
        var resp = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(body)
        });
        var data = await resp.json();
        if (!data.success) throw new Error(data.message || 'Request failed (' + resp.status + ')');
        return data;
    }

    async function sendChunk(sessionId, index, blob) {
        var fd = new FormData();
        fd.append('chunk', blob, 'chunk_' + index);
        fd.append('session_id', sessionId);
        fd.append('chunk_index', String(index));

        for (var attempt = 0; attempt < 3; attempt++) {
            try {
                var resp = await fetch(ROUTES.chunk, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: fd
                });
                var data = await resp.json();
                if (data.success) return;
                throw new Error(data.message || 'Chunk failed');
            } catch (err) {
                if (attempt === 2) throw err;
                await new Promise(function (r) { setTimeout(r, 1500 * (attempt + 1)); });
            }
        }
    }

    document.querySelectorAll('.appdist-uploader').forEach(function (box) {
        var fileInput = box.querySelector('.appdist-file');
        var pickBtn   = box.querySelector('.appdist-pick');
        var pickLabel = pickBtn.querySelector('span');
        var startBtn  = box.querySelector('.appdist-start');
        var progress  = box.querySelector('.appdist-progress');
        var bar       = progress.querySelector('.progress-bar');
        var status    = box.querySelector('.appdist-status');

        pickBtn.addEventListener('click', function () { fileInput.click(); });

        fileInput.addEventListener('change', function () {
            var f = fileInput.files[0];
            if (!f) return;
            if (f.size > MAX_BYTES) {
                status.textContent = 'File is larger than the ' + fmt(MAX_BYTES) + ' limit.';
                startBtn.disabled = true;
                return;
            }
            pickLabel.textContent = f.name + ' (' + fmt(f.size) + ')';
            status.textContent = '';
            startBtn.disabled = false;
        });

        startBtn.addEventListener('click', async function () {
            var file = fileInput.files[0];
            if (!file) return;

            startBtn.disabled = true;
            pickBtn.disabled = true;
            progress.style.display = 'flex';

            try {
                status.textContent = 'Computing checksum…';
                var checksum = await sha256Hex(file);

                var totalChunks = Math.ceil(file.size / CHUNK_SIZE);
                status.textContent = 'Starting upload (' + totalChunks + ' chunks)…';

                var init = await postJSON(ROUTES.init, {
                    app_key:       box.dataset.app,
                    platform:      box.dataset.platform,
                    filename:      file.name,
                    file_size:     file.size,
                    total_chunks:  totalChunks,
                    chunk_size:    CHUNK_SIZE,
                    file_checksum: checksum,
                    version:       box.querySelector('.appdist-version').value.trim(),
                    release_notes: box.querySelector('.appdist-notes').value.trim()
                });

                for (var i = 0; i < totalChunks; i++) {
                    var blob = file.slice(i * CHUNK_SIZE, Math.min((i + 1) * CHUNK_SIZE, file.size));
                    await sendChunk(init.session_id, i, blob);
                    var pct = Math.round(((i + 1) / totalChunks) * 100);
                    bar.style.width = pct + '%';
                    status.textContent = 'Uploading… ' + pct + '% (' + (i + 1) + '/' + totalChunks + ')';
                }

                status.textContent = 'Verifying and publishing…';
                await postJSON(ROUTES.finalize, { session_id: init.session_id });

                status.textContent = 'Done! Reloading…';
                window.location.reload();
            } catch (err) {
                status.textContent = 'Failed: ' + err.message;
                bar.classList.remove('bg-success');
                bar.classList.add('bg-danger');
                startBtn.disabled = false;
                pickBtn.disabled = false;
            }
        });
    });
});
</script>
@stop
