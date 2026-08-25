@extends('adminlte::page')

@section('title', 'Preview — ' . $design->name)

@php
    $isBirthday = $design->category === 'birthday_card';
    $isFestival = $design->category === 'festival_banner';
    $renderDataUrl = route('school.engagement.designs.render-data', $design->id);
    $downloadUrl = route('school.engagement.designs.download', $design->id);
    $slug = \Illuminate\Support\Str::slug($design->name ?: $design->category);
@endphp

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0 text-truncate" style="max-width:60vw;">{{ $design->name }}</h3>
        <small class="text-muted">{{ $labels[$design->category] ?? $design->category }} · preview &amp; download</small>
    </div>
    <a href="{{ route('school.engagement.designs.index', ['category' => $design->category]) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-chevron-left mr-1"></i> Back to Creatives
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    {{-- Preview --}}
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-body d-flex align-items-center justify-content-center"
                 style="background:var(--tpl-bg-soft); min-height:420px; position:relative;">
                <div id="eng-spinner" class="tpl-empty" style="position:absolute; display:none;">
                    <div class="tpl-empty-ico"><i class="fas fa-circle-notch fa-spin"></i></div>
                    <div class="tpl-empty-sub">Rendering…</div>
                </div>
                <div id="eng-error" class="tpl-banner is-danger" style="display:none; max-width:90%;">
                    <i class="fas fa-exclamation-triangle"></i> <span id="eng-error-msg">Could not render this design.</span>
                </div>
                {{-- The fabric canvas is mounted here client-side. --}}
                <div id="eng-canvas-wrap" style="max-width:100%; display:flex; justify-content:center;"></div>
            </div>
        </div>
    </div>

    {{-- Controls --}}
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-sliders-h"></i> Personalise</h3>
            </div>
            <div class="tpl-card-body tpl-form">
                @if($isBirthday && $subjectMode === 'staff')
                    <div class="form-group">
                        <label>Staff member</label>
                        <input type="text" class="form-control" value="{{ $staff?->user?->name ?: 'Staff' }}" readonly>
                        <small class="text-muted">The card renders with this staff member's name.</small>
                    </div>
                @elseif($isBirthday)
                    <div class="form-group">
                        <label for="ctl-student">Student</label>
                        <select id="ctl-student" class="form-control">
                            @forelse($students as $s)
                                <option value="{{ $s->id }}" {{ $student && $student->id === $s->id ? 'selected' : '' }}>
                                    {{ $s->full_name }}
                                </option>
                            @empty
                                <option value="">No students on the roster</option>
                            @endforelse
                        </select>
                        <small class="text-muted">The card renders with this student's name, class and photo.</small>
                    </div>
                @elseif($isFestival)
                    <div class="form-group">
                        <label for="ctl-festival">Festival name</label>
                        <input type="text" id="ctl-festival" class="form-control" value="{{ $params['festival_name'] ?? 'Diwali' }}" placeholder="e.g. Diwali">
                    </div>
                    <div class="form-group">
                        <label for="ctl-year">Year</label>
                        <input type="number" id="ctl-year" class="form-control" value="{{ $params['year'] ?? now()->year }}" min="2000" max="2100">
                    </div>
                    <div class="form-group">
                        <label for="ctl-greeting">Greeting line</label>
                        <input type="text" id="ctl-greeting" class="form-control" value="{{ $params['greeting_line'] ?? '' }}" placeholder="Warm wishes to all our families">
                    </div>
                @else
                    <p class="text-muted mb-0">This design uses your school name and logo.</p>
                @endif

                <button type="button" id="eng-update" class="btn tpl-btn-ghost mt-1">
                    <i class="fas fa-sync-alt mr-1"></i> Update preview
                </button>
            </div>
            <div class="tpl-card-foot">
                <button type="button" id="eng-download" class="btn tpl-btn-primary" disabled>
                    <i class="fas fa-download mr-1"></i> Download PNG
                </button>
            </div>
        </div>
        <div class="tpl-banner mt-3">
            <i class="fas fa-bolt"></i> Rendered instantly in your browser — no server delay. Automatic sending on birthdays &amp; festivals is set up in Auto-send Settings.
        </div>
    </div>
</div>
@stop

@section('js')
{{-- Same fabric.js the Canvas Designer + print pipeline use (local, cached). --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-fabric.min.js') }}"></script>
<script>
(function () {
    var RENDER_URL = @json($renderDataUrl);
    var DOWNLOAD_URL = @json($downloadUrl);
    var CSRF = @json(csrf_token());
    var FALLBACK_SLUG = @json($slug);
    var currentFilename = FALLBACK_SLUG + '.png'; // updated per render from the server hint
    var isBirthday = @json($isBirthday);
    var isFestival = @json($isFestival);
    var STAFF_ID = @json($staff?->id ?? null); // set when previewing a staff birthday card

    var MM = 96 / 25.4;
    var MULT = 3; // ~288dpi backing store for crisp output

    var wrap = document.getElementById('eng-canvas-wrap');
    var spinner = document.getElementById('eng-spinner');
    var errBox = document.getElementById('eng-error');
    var errMsg = document.getElementById('eng-error-msg');
    var dlBtn = document.getElementById('eng-download');
    var canvas = null; // current fabric.StaticCanvas

    function currentParams() {
        var p = {};
        if (isBirthday) {
            if (STAFF_ID) { p.staff_id = STAFF_ID; return p; }
            var s = document.getElementById('ctl-student');
            if (s && s.value) p.student_id = s.value;
        } else if (isFestival) {
            p.festival_name = (document.getElementById('ctl-festival') || {}).value || '';
            p.year = (document.getElementById('ctl-year') || {}).value || '';
            p.greeting_line = (document.getElementById('ctl-greeting') || {}).value || '';
        }
        return p;
    }

    function qs(p) {
        return Object.keys(p).filter(function (k) { return p[k] !== ''; })
            .map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(p[k]); }).join('&');
    }

    function showError(msg) {
        spinner.style.display = 'none';
        errMsg.textContent = msg || 'Could not render this design.';
        errBox.style.display = 'block';
        dlBtn.disabled = true;
    }

    // ── image / text fitting (mirrors the print renderer so previews match) ──
    function refitPlaceholderImages(c, W) {
        c.getObjects().forEach(function (o) {
            if (!o.data || !o.data.placeholder || !o.isType('image')) return;
            var el = o.getElement ? o.getElement() : o._element;
            if (!el) return;
            var natW = el.naturalWidth || el.width, natH = el.naturalHeight || el.height;
            if (!natW || !natH) return;
            var boxW = o.width * o.scaleX, boxH = o.height * o.scaleY;
            if (boxW <= 0 || boxH <= 0) return;
            if (/photo/i.test(o.data.placeholder)) {
                var scale = Math.max(boxW / natW, boxH / natH);
                var cropW = boxW / scale, cropH = boxH / scale;
                o.set({ width: cropW, height: cropH, cropX: (natW - cropW) / 2, cropY: (natH - cropH) / 2, scaleX: scale, scaleY: scale });
                if (o.clipPath && o.clipPath.width && o.clipPath.height) {
                    o.clipPath.scaleX = o.width / o.clipPath.width;
                    o.clipPath.scaleY = o.height / o.clipPath.height;
                }
            } else {
                var fit = Math.min(boxW / natW, boxH / natH);
                var props = { width: natW, height: natH, cropX: 0, cropY: 0, scaleX: fit, scaleY: fit };
                if (!o.originX || o.originX === 'left') props.left = o.left + (boxW - natW * fit) / 2;
                if (!o.originY || o.originY === 'top') props.top = o.top + (boxH - natH * fit) / 2;
                o.set(props);
            }
            o.setCoords();
        });
    }

    function shrinkPlaceholderText(c, W) {
        c.getObjects().forEach(function (o) {
            if (!o.data || !o.data.placeholder || typeof o.text !== 'string') return;
            var maxW = o.originX === 'center' ? 2 * Math.min(o.left, W - o.left) - 4 : W - o.left - 2;
            if (maxW > 8 && o.width * (o.scaleX || 1) > maxW) {
                var factor = maxW / (o.width * (o.scaleX || 1));
                o.set('fontSize', Math.max(5, o.fontSize * factor));
                if (o.initDimensions) o.initDimensions();
                o.setCoords();
            }
        });
    }

    function renderDoc(data) {
        if (data.filename) { currentFilename = data.filename + '.png'; }
        var W = data.cardW * MM, H = data.cardH * MM;
        // Fresh canvas element each render.
        if (canvas) { try { canvas.dispose(); } catch (e) {} }
        wrap.innerHTML = '';
        var el = document.createElement('canvas');
        wrap.appendChild(el);

        canvas = new fabric.StaticCanvas(el, { width: W * MULT, height: H * MULT, renderOnAddRemove: false });
        canvas.setZoom(MULT);
        // Display scaled to fit the column/viewport, keeping aspect ratio. The
        // backing store stays high-res so the downloaded PNG is crisp.
        el.style.width = 'auto';
        el.style.maxWidth = '100%';
        el.style.maxHeight = '70vh';
        el.style.height = 'auto';
        el.style.boxShadow = 'var(--tpl-card-shadow)';
        el.style.borderRadius = '6px';

        canvas.loadFromJSON(data.doc).then(function () {
            refitPlaceholderImages(canvas, W);
            shrinkPlaceholderText(canvas, W);
            canvas.renderAll();
            spinner.style.display = 'none';
            errBox.style.display = 'none';
            dlBtn.disabled = false;
        }).catch(function (err) {
            showError('The design could not be drawn: ' + (err && err.message ? err.message : err));
        });
    }

    function refresh() {
        spinner.style.display = 'block';
        errBox.style.display = 'none';
        dlBtn.disabled = true;
        var url = RENDER_URL + '?' + qs(currentParams());
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                return r.json().then(function (j) {
                    if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status));
                    return j;
                });
            })
            .then(renderDoc)
            .catch(function (e) { showError(e.message); });
    }

    function download() {
        if (!canvas) return;
        var el = canvas.getElement ? canvas.getElement() : canvas.lowerCanvasEl;
        if (!el || !el.toBlob) { return fallbackDataUrlDownload(); }

        // Export as a Blob — reliable for large images where data: URL anchor
        // downloads are silently blocked (Brave/Chrome).
        el.toBlob(function (blob) {
            if (!blob) { return fallbackDataUrlDownload(); }

            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url; a.download = currentFilename;
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            setTimeout(function () { URL.revokeObjectURL(url); }, 4000);

            // Archive server-side (fire-and-forget; never blocks the download).
            var body = new FormData();
            body.append('image', blob, currentFilename);
            appendParams(body);
            fetch(DOWNLOAD_URL, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: body })
                .catch(function () {});
        }, 'image/png');
    }

    // Last-resort path if toBlob is unavailable.
    function fallbackDataUrlDownload() {
        try {
            var dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1 });
            var a = document.createElement('a');
            a.href = dataUrl; a.download = currentFilename;
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            var body = new FormData();
            body.append('image', dataUrl);
            appendParams(body);
            fetch(DOWNLOAD_URL, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: body }).catch(function () {});
        } catch (e) {
            showError('Download failed: ' + (e && e.message ? e.message : e));
        }
    }

    function appendParams(body) {
        var p = currentParams();
        Object.keys(p).forEach(function (k) { body.append(k, p[k]); });
    }

    document.getElementById('eng-update').addEventListener('click', refresh);
    var sel = document.getElementById('ctl-student');
    if (sel) sel.addEventListener('change', refresh);
    dlBtn.addEventListener('click', download);

    if (window.fabric) {
        refresh();
    } else {
        showError('The canvas library failed to load.');
    }
})();
</script>
@stop
