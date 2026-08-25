@extends('adminlte::page')

@section('title', 'Camera Wall')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Camera Wall</h3>
        <small class="text-muted">Live view of every IP camera in your school &mdash; control-room monitoring in one place</small>
    </div>
    <div class="tpl-head-actions">
        @can('cctv.manage')
        <a href="{{ route('school.cctv.cameras.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-sliders-h mr-1"></i> Camera Settings
        </a>
        @endcan
        @can('cctv.logs.view')
        <a href="{{ route('school.cctv.logs.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-user-clock mr-1"></i> Access Log
        </a>
        @endcan
    </div>
</div>
@stop

@push('css')
<style>
    /* Layout-only helpers — colours all come from tpl tokens / tpl-chip. */
    .cctv-toolbar { margin-bottom: 14px; }
    .cctv-seg { display: inline-flex; border: 1px solid var(--tpl-border-strong); border-radius: var(--tpl-radius-sm); overflow: hidden; background: #fff; }
    .cctv-seg button { border: 0; background: transparent; color: var(--tpl-text-muted); padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background-color .15s ease, color .15s ease; }
    .cctv-seg button + button { border-left: 1px solid var(--tpl-border); }
    .cctv-seg button:hover { color: var(--tpl-text-2); }
    .cctv-seg button.active { background: var(--tpl-primary-soft); color: var(--tpl-primary); }

    .cctv-wall { display: grid; grid-template-columns: repeat(var(--cctv-cols, 3), minmax(0, 1fr)); gap: 14px; }

    .cctv-preview { position: relative; aspect-ratio: 16 / 9; height: auto; background: #0b0d16; }
    .cctv-video { width: 100%; height: 100%; object-fit: cover; display: block; background: #0b0d16; }

    .cctv-status { position: absolute; top: 8px; left: 8px; z-index: 3; display: inline-flex; align-items: center; gap: 5px; box-shadow: 0 1px 3px rgba(17, 24, 39, .18); }
    .cctv-status .cctv-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .cctv-status.is-green .cctv-dot { animation: cctvPulse 1.6s ease-in-out infinite; }
    @keyframes cctvPulse { 0%,100% { opacity: 1; } 50% { opacity: .35; } }

    /* Centred overlay (placeholder icon / loading spinner / error) */
    .cctv-overlay { position: absolute; inset: 0; z-index: 2; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; color: #6b7280; text-align: center; padding: 8px; }
    .cctv-overlay i { font-size: 2.1rem; }
    .cctv-overlay small { font-size: 11px; letter-spacing: .3px; }
    .cctv-spinner { width: 26px; height: 26px; border: 3px solid rgba(255,255,255,.18); border-top-color: var(--tpl-primary-2); border-radius: 50%; animation: cctvSpin .7s linear infinite; }
    @keyframes cctvSpin { to { transform: rotate(360deg); } }

    /* Per-tile fullscreen button, revealed on hover */
    .cctv-fs-btn { position: absolute; top: 8px; right: 8px; z-index: 3; width: 30px; height: 30px; border: 0; border-radius: 6px; background: rgba(11,13,22,.55); color: #fff; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; opacity: 0; transition: opacity .15s ease, background-color .15s ease; }
    .tpl-manage-card:hover .cctv-fs-btn { opacity: 1; }
    .cctv-fs-btn:hover { background: rgba(11,13,22,.85); }

    /* Fullscreen wall: dark backdrop + scrollable padded grid */
    .cctv-wall:fullscreen { background: #0b0d16; padding: 18px; overflow: auto; align-content: start; }
    .cctv-wall:fullscreen .tpl-card-footer { background: #11141f; border-top-color: #1e2340; }
    .cctv-wall:fullscreen .tpl-card-name { color: #fff; }
    .cctv-wall:fullscreen .tpl-card-meta { color: #8b90b5; }
    .cctv-wall:fullscreen .tpl-manage-card { border-color: #1e2340; }

    @media (max-width: 991.98px) { .cctv-wall { --cctv-cols: 2 !important; } }
    @media (max-width: 575.98px) { .cctv-wall { --cctv-cols: 1 !important; } }
</style>
@endpush

@section('content')
@include('school.partials._alerts')

@if($cameras->isNotEmpty())
<div class="tpl-toolbar cctv-toolbar">
    <div class="d-flex align-items-center" style="gap:10px;">
        <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.4px;">Layout</span>
        <div class="cctv-seg" id="cctv-layout">
            <button type="button" data-cols="2">2&times;2</button>
            <button type="button" data-cols="3">3&times;3</button>
            <button type="button" data-cols="4">4&times;4</button>
        </div>
    </div>
    <button type="button" class="btn tpl-btn-ghost" id="cctv-fullscreen">
        <i class="fas fa-expand mr-1"></i> Fullscreen
    </button>
</div>
@endif

<div class="cctv-wall" id="cctv-wall">
    @forelse($cameras as $camera)
    <div class="tpl-manage-card cctv-tile d-flex flex-column"
         data-id="{{ $camera->id }}"
         data-online="{{ $camera->is_online ? '1' : '0' }}"
         data-watch="{{ route('school.cctv.watch', $camera->id) }}">
        <div class="tpl-preview-box cctv-preview">
            <span class="tpl-chip cctv-status {{ $camera->is_online ? 'is-green' : 'is-red' }}">
                <span class="cctv-dot"></span>{{ $camera->is_online ? 'LIVE' : 'OFFLINE' }}
            </span>
            <button type="button" class="cctv-fs-btn" title="Fullscreen this camera"><i class="fas fa-expand"></i></button>

            <video class="cctv-video" muted playsinline autoplay style="display:none;"></video>

            @if($camera->is_online)
                <div class="cctv-overlay cctv-state-loading">
                    <div class="cctv-spinner"></div>
                    <small>Connecting&hellip;</small>
                </div>
            @else
                <div class="cctv-overlay">
                    <i class="fas fa-video-slash" style="color:#3a4066;"></i>
                    <small>Camera offline</small>
                </div>
            @endif
        </div>
        <div class="tpl-card-footer mt-auto">
            <div style="min-width:0;">
                <div class="tpl-card-name text-truncate" title="{{ $camera->name }}">{{ $camera->cctv_label }}</div>
                <span class="tpl-card-meta">
                    @if($camera->schoolClass)
                        {{ $camera->schoolClass->name }}@if($camera->section) &middot; {{ $camera->section->name }}@endif
                        &middot;
                    @elseif($camera->zone)
                        {{ $camera->zone }} &middot;
                    @endif
                    {{ $camera->detection_fps ? number_format($camera->detection_fps, 1).' fps' : 'IP camera' }}
                    @if($camera->is_parent_viewable)
                        &middot; <i class="fas fa-eye" title="Open to parents"></i>
                    @endif
                </span>
            </div>
            <div class="tpl-card-actions">
                <a href="{{ route('school.biometric.devices.monitor', $camera->id) }}" target="_blank"
                   class="tpl-icon-btn" title="Open dedicated monitor (with punch ticker)">
                    <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
        </div>
    </div>
    @empty
    <div style="grid-column: 1 / -1;">
        <div class="tpl-manage-card">
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-video-slash"></i></div>
                <div class="tpl-empty-title">No cameras yet</div>
                <p class="tpl-empty-sub mb-4">
                    Add an IP camera under Biometric Devices and it will appear here for live monitoring.
                </p>
                <a href="{{ route('school.biometric.devices.index') }}" class="btn tpl-btn-primary">
                    <i class="fas fa-plus mr-1"></i> Add a Camera
                </a>
            </div>
        </div>
    </div>
    @endforelse
</div>
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-hls.js') }}"></script>
<script>
(function () {
    const wall = document.getElementById('cctv-wall');
    if (!wall) return;

    // ── Layout selector (persisted) ─────────────────────────────────────────
    const seg = document.getElementById('cctv-layout');
    const STORE_KEY = 'cctv_wall_cols';
    function applyCols(cols) {
        wall.style.setProperty('--cctv-cols', cols);
        if (seg) seg.querySelectorAll('button').forEach(b => b.classList.toggle('active', b.dataset.cols === String(cols)));
    }
    applyCols(localStorage.getItem(STORE_KEY) || '3');
    if (seg) seg.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-cols]');
        if (!btn) return;
        applyCols(btn.dataset.cols);
        localStorage.setItem(STORE_KEY, btn.dataset.cols);
    });

    // ── Fullscreen (whole wall) ─────────────────────────────────────────────
    const fsBtn = document.getElementById('cctv-fullscreen');
    if (fsBtn) fsBtn.addEventListener('click', function () {
        if (!document.fullscreenElement) { wall.requestFullscreen?.(); }
        else { document.exitFullscreen?.(); }
    });

    // ── Per-tile fullscreen ─────────────────────────────────────────────────
    wall.querySelectorAll('.cctv-fs-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tile = btn.closest('.cctv-tile');
            if (tile) tile.requestFullscreen?.();
        });
    });

    // ── Live streams ────────────────────────────────────────────────────────
    const hlsSupported = window.Hls && window.Hls.isSupported();
    const CSRF = "{{ csrf_token() }}";
    const RENEW_URL = "{{ route('school.cctv.renew', ['id' => '__ID__']) }}";
    const HEARTBEAT_URL = "{{ route('school.cctv.sessions.heartbeat', ['viewLogId' => '__ID__']) }}";
    const CLOSE_URL = "{{ route('school.cctv.sessions.close', ['viewLogId' => '__ID__']) }}";

    function showError(tile, msg) {
        const box = tile.querySelector('.cctv-preview');
        const video = tile.querySelector('.cctv-video');
        if (video) video.style.display = 'none';
        let overlay = box.querySelector('.cctv-overlay');
        if (!overlay) { overlay = document.createElement('div'); overlay.className = 'cctv-overlay'; box.appendChild(overlay); }
        overlay.innerHTML = '<i class="fas fa-plug" style="color:#3a4066;"></i><small>' + msg + '</small>';
    }

    // The stream URL carries a short-lived capability (?cctv_token=…). HLS
    // segment names inside the manifest are RELATIVE, so without this the token
    // would ride on the manifest request and silently vanish from every segment
    // request after it — and the media server would refuse them all. Re-attach
    // it to each request instead of trusting URL inheritance.
    function tokenOf(url) {
        const m = /[?&]cctv_token=([^&]+)/.exec(url);
        return m ? m[1] : null;
    }
    function withToken(url, token) {
        if (!token || /[?&]cctv_token=/.test(url)) return url;
        return url + (url.indexOf('?') === -1 ? '?' : '&') + 'cctv_token=' + token;
    }

    function startStream(tile, streamUrl) {
        const video = tile.querySelector('.cctv-video');
        const overlay = tile.querySelector('.cctv-overlay');
        const token = tokenOf(streamUrl);
        const reveal = function () {
            if (overlay) overlay.remove();
            video.style.display = 'block';
            video.play().catch(function () {});
        };

        if (hlsSupported) {
            const hls = new Hls({
                lowLatencyMode: true,
                backBufferLength: 30,
                xhrSetup: function (xhr, url) { xhr.open('GET', withToken(url, token), true); }
            });
            tile._hls = hls;
            hls.loadSource(streamUrl);
            hls.attachMedia(video);
            hls.on(Hls.Events.MANIFEST_PARSED, reveal);
            hls.on(Hls.Events.ERROR, function (event, data) {
                if (!data.fatal) return;
                if (data.type === Hls.ErrorTypes.NETWORK_ERROR) { hls.startLoad(); }
                else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); }
                else { hls.destroy(); showError(tile, 'Stream unavailable'); }
            });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = streamUrl;
            video.addEventListener('loadedmetadata', reveal);
            video.addEventListener('error', function () { showError(tile, 'Stream unavailable'); });
        } else {
            showError(tile, 'HLS not supported');
        }
    }

    // Ask the authorised /watch endpoint for a camera's manifest URL, then
    // attach the player. The URL is never built client-side. Reused on first
    // load and when a camera transitions back online during status polling.
    function startLiveTile(tile) {
        if (tile._hls) return; // already streaming
        const box = tile.querySelector('.cctv-preview');
        let overlay = box.querySelector('.cctv-overlay');
        if (!overlay) { overlay = document.createElement('div'); overlay.className = 'cctv-overlay'; box.appendChild(overlay); }
        overlay.innerHTML = '<div class="cctv-spinner"></div><small>Connecting&hellip;</small>';

        fetch(tile.dataset.watch, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.status === 422) throw new Error('No stream configured');
                if (!r.ok) throw new Error('Not authorised');
                return r.json();
            })
            .then(function (data) {
                if (!data.stream_url) { showError(tile, 'No stream configured'); return; }
                tile._viewLogId = data.view_log_id || null;
                startStream(tile, data.stream_url);
                scheduleRenew(tile, data.renew_in);
                startHeartbeat(tile);
            })
            .catch(function (err) { showError(tile, err.message || 'Unavailable'); });
    }

    // ── Session lifecycle ───────────────────────────────────────────────────
    // The token expires in minutes by design, so a view that outlives it has to
    // re-ask the server — which re-authorises from scratch. A teacher removed
    // from a class, or a camera taken out of the module, therefore loses the
    // picture within one renew cycle rather than whenever they close the tab.
    function scheduleRenew(tile, seconds) {
        clearTimeout(tile._renewTimer);
        tile._renewTimer = setTimeout(function () { renewTile(tile); }, Math.max(30, seconds || 240) * 1000);
    }

    function renewTile(tile) {
        if (!tile._hls && !tile.querySelector('.cctv-video').src) return;
        fetch(RENEW_URL.replace('__ID__', tile.dataset.id), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ view_log_id: tile._viewLogId })
        })
            .then(function (r) { if (!r.ok) throw new Error('Access ended'); return r.json(); })
            .then(function (data) {
                // Re-point the existing player at the freshly tokenised manifest.
                // Cheaper and less jarring than tearing the tile down and back up.
                if (tile._hls) {
                    tile._hls.destroy();
                    tile._hls = null;
                }
                startStream(tile, data.stream_url);
                scheduleRenew(tile, data.renew_in);
            })
            .catch(function () { stopTile(tile); showError(tile, 'Live view ended'); });
    }

    function startHeartbeat(tile) {
        clearInterval(tile._hbTimer);
        if (!tile._viewLogId) return;
        tile._hbTimer = setInterval(function () {
            fetch(HEARTBEAT_URL.replace('__ID__', tile._viewLogId), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
            }).catch(function () {});
        }, {{ \App\Services\Cctv\CctvStreamService::HEARTBEAT_SECONDS }} * 1000);
    }

    // Close the session server-side so the access log shows a real end time and
    // the tokens die immediately — "stopped watching" must mean the stream stops,
    // not just that the player is hidden.
    function stopTile(tile, useBeacon) {
        clearTimeout(tile._renewTimer);
        clearInterval(tile._hbTimer);
        if (tile._hls) { try { tile._hls.destroy(); } catch (e) {} tile._hls = null; }
        if (!tile._viewLogId) return;
        const url = CLOSE_URL.replace('__ID__', tile._viewLogId);
        if (useBeacon && navigator.sendBeacon) {
            const fd = new FormData();
            fd.append('_token', CSRF);
            navigator.sendBeacon(url, fd);
        } else {
            fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, keepalive: true }).catch(function () {});
        }
        tile._viewLogId = null;
    }

    window.addEventListener('pagehide', function () {
        wall.querySelectorAll('.cctv-tile').forEach(function (t) { stopTile(t, true); });
    });

    wall.querySelectorAll('.cctv-tile[data-online="1"]').forEach(startLiveTile);

    function goOffline(tile) {
        stopTile(tile);
        const video = tile.querySelector('.cctv-video');
        if (video) { video.pause?.(); video.removeAttribute('src'); video.load?.(); video.style.display = 'none'; }
        const box = tile.querySelector('.cctv-preview');
        let overlay = box.querySelector('.cctv-overlay');
        if (!overlay) { overlay = document.createElement('div'); overlay.className = 'cctv-overlay'; box.appendChild(overlay); }
        overlay.innerHTML = '<i class="fas fa-video-slash" style="color:#3a4066;"></i><small>Camera offline</small>';
    }

    function setChip(tile, online) {
        const chip = tile.querySelector('.cctv-status');
        if (!chip) return;
        chip.classList.toggle('is-green', online);
        chip.classList.toggle('is-red', !online);
        chip.innerHTML = '<span class="cctv-dot"></span>' + (online ? 'LIVE' : 'OFFLINE');
    }

    // ── Live status poll: keep dots current + (re)connect / drop streams ─────
    const STATUS_URL = "{{ route('school.cctv.status') }}";
    function pollStatus() {
        fetch(STATUS_URL, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.cameras) return;
                data.cameras.forEach(function (cam) {
                    const tile = wall.querySelector('.cctv-tile[data-id="' + cam.id + '"]');
                    if (!tile) return;
                    const was = tile.dataset.online === '1';
                    if (was === cam.is_online) return; // no change
                    tile.dataset.online = cam.is_online ? '1' : '0';
                    setChip(tile, cam.is_online);
                    if (cam.is_online) { startLiveTile(tile); }
                    else { goOffline(tile); }
                });
            })
            .catch(function () {});
    }
    setInterval(pollStatus, 30000);

    // ── Pause off-screen tiles to save CPU (many cameras) ────────────────────
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                const v = en.target.querySelector('.cctv-video');
                if (!v) return;
                if (en.isIntersecting) { v.play?.().catch(function () {}); }
                else { v.pause?.(); }
            });
        }, { threshold: 0.1 });
        wall.querySelectorAll('.cctv-tile[data-online="1"]').forEach(function (t) { io.observe(t); });
    }
})();
</script>
@endpush
