@extends('adminlte::page')

@section('title', 'Search Student by Photo')

@section('content_header')
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
<style>
    .fs-wrap { font-family: 'Inter', sans-serif; }

    .fs-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .fs-mode-tabs { display: flex; gap: 8px; margin-bottom: 16px; }
    .fs-mode-btn {
        flex: 1; padding: 10px; border: 1px solid #e2e8f0; background: #f8fafc;
        border-radius: 8px; font-weight: 600; color: #64748b; cursor: pointer;
        font-size: 0.9rem; transition: all .15s;
    }
    .fs-mode-btn.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }

    .fs-stage {
        position: relative; width: 100%; aspect-ratio: 4/3; background: #0f172a;
        border-radius: 10px; overflow: hidden; display: flex; align-items: center;
        justify-content: center; color: #94a3b8;
    }
    .fs-stage img, .fs-stage video, .fs-stage canvas {
        max-width: 100%; max-height: 100%; object-fit: contain;
    }
    .fs-stage .fs-placeholder { text-align: center; padding: 20px; }
    .fs-stage .fs-placeholder i { font-size: 2.4rem; margin-bottom: 8px; opacity: .6; }

    .fs-result {
        display: flex; align-items: center; gap: 14px; padding: 12px 14px;
        border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 10px;
        text-decoration: none; color: inherit; transition: box-shadow .15s, border-color .15s;
    }
    .fs-result:hover { box-shadow: 0 4px 14px rgba(0,0,0,0.08); border-color: #cbd5e1; text-decoration: none; color: inherit; }
    .fs-result.is-top { border-color: var(--tpl-primary); }
    .fs-avatar {
        width: 56px; height: 56px; border-radius: 10px; object-fit: cover;
        background: #f1f5f9; flex: 0 0 auto; display: flex; align-items: center;
        justify-content: center; color: #94a3b8; font-weight: 700; font-size: 1.1rem;
    }
    .fs-result-meta { flex: 1 1 auto; min-width: 0; }
    .fs-result-meta .name { font-weight: 700; color: #0f172a; }
    .fs-result-meta .sub { font-size: 0.82rem; color: #64748b; }
    .fs-conf { flex: 0 0 auto; text-align: right; }
    .fs-conf .pct { font-weight: 800; font-size: 1.1rem; }
    .fs-conf .lbl { font-size: 0.72rem; text-transform: uppercase; letter-spacing: .04em; color: #94a3b8; }
    .fs-badge-match { background: #dcfce7; color: #166534; }
    .fs-badge-maybe { background: #fef9c3; color: #854d0e; }
    .fs-badge {
        display: inline-block; padding: 2px 8px; border-radius: 999px;
        font-size: 0.7rem; font-weight: 700; margin-top: 2px;
    }

    .fs-note { font-size: 0.82rem; color: #64748b; }
</style>
@stop

@section('content')
<div class="container-fluid fs-wrap">

    @include('school.student.partials.header', ['activeTab' => 'face-search'])

    <div class="d-flex justify-content-end mb-2">
        <a href="{{ route('school.students.face-search.enroll') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-user-check mr-1"></i> Enrol Faces
        </a>
    </div>

    <div class="alert alert-light border d-flex align-items-start" role="alert" style="gap:10px;">
        <i class="fas fa-info-circle mt-1 text-muted"></i>
        <div class="fs-note mb-0">
            Upload or capture a face photo to find the closest matching students. Matching runs
            <strong>entirely in your browser</strong> against
            <strong>{{ number_format($enrolledCount) }}</strong> enrolled face{{ $enrolledCount == 1 ? '' : 's' }} —
            the photo is never uploaded. Results are ranked suggestions, so
            <strong>always confirm the identity visually</strong> before acting.
            @if($enrolledCount === 0)
                <span class="text-danger d-block mt-1">No student faces are enrolled yet, so no matches can be found. Enrol faces first (Superadmin → Face Vectors, or the bulk generator).</span>
            @endif
        </div>
    </div>

    <div class="row">
        {{-- CAPTURE --}}
        <div class="col-lg-5 mb-4">
            <div class="fs-card p-3">
                <div class="fs-mode-tabs">
                    <button type="button" class="fs-mode-btn active" data-mode="upload"><i class="fas fa-upload mr-1"></i> Upload</button>
                    <button type="button" class="fs-mode-btn" data-mode="webcam"><i class="fas fa-video mr-1"></i> Webcam</button>
                </div>

                <div class="fs-stage mb-3" id="fs-stage">
                    <div class="fs-placeholder" id="fs-placeholder">
                        <i class="fas fa-user-circle d-block"></i>
                        Choose a photo or start the webcam
                    </div>
                    <img id="fs-image" style="display:none;" alt="probe">
                    <video id="fs-video" autoplay muted playsinline style="display:none;"></video>
                    <canvas id="fs-canvas" style="display:none;"></canvas>
                </div>

                <input type="file" id="fs-file" accept="image/*" class="d-none">

                <div id="fs-controls-upload">
                    <button type="button" class="btn btn-outline-secondary btn-block" id="fs-choose">
                        <i class="fas fa-image mr-1"></i> Choose Photo
                    </button>
                </div>
                <div id="fs-controls-webcam" style="display:none;">
                    <div class="row no-gutters" style="gap:8px;">
                        <button type="button" class="btn btn-outline-secondary col" id="fs-start-cam"><i class="fas fa-play mr-1"></i> Start</button>
                        <button type="button" class="btn btn-outline-secondary col" id="fs-snap" disabled><i class="fas fa-camera mr-1"></i> Capture</button>
                    </div>
                </div>

                <button type="button" class="btn btn-block mt-3" id="fs-search"
                        style="background:var(--tpl-primary);color:#fff;font-weight:600;" disabled>
                    <i class="fas fa-search mr-1"></i> Search
                </button>
            </div>
        </div>

        {{-- RESULTS --}}
        <div class="col-lg-7 mb-4">
            <div class="fs-card p-3" style="min-height:200px;">
                <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-list-ol mr-1 text-muted"></i> Candidate Matches</h6>
                <div id="fs-results">
                    <div class="text-center text-muted py-5" id="fs-empty">
                        <i class="fas fa-search fa-2x mb-2 opacity-50 d-block"></i>
                        Search results will appear here.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-face-api.js') }}"></script>
<script>
(function () {
    const MODEL_URL  = '/models';
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const QUERY_URL  = '{{ route('school.students.face-search.query') }}';

    let modelsLoaded = false;
    let currentMode  = 'upload';
    let stream       = null;
    let hasFrame     = false; // an image/frame is ready to search

    const el = {
        stage:       document.getElementById('fs-stage'),
        placeholder: document.getElementById('fs-placeholder'),
        image:       document.getElementById('fs-image'),
        video:       document.getElementById('fs-video'),
        canvas:      document.getElementById('fs-canvas'),
        file:        document.getElementById('fs-file'),
        choose:      document.getElementById('fs-choose'),
        startCam:    document.getElementById('fs-start-cam'),
        snap:        document.getElementById('fs-snap'),
        search:      document.getElementById('fs-search'),
        results:     document.getElementById('fs-results'),
        ctrlUpload:  document.getElementById('fs-controls-upload'),
        ctrlWebcam:  document.getElementById('fs-controls-webcam'),
    };

    function toast(type, msg) {
        if (window.toastr) { toastr[type](msg); } else { alert(msg); }
    }

    async function loadModels() {
        if (modelsLoaded) return true;
        try {
            await Promise.all([
                faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
            ]);
            modelsLoaded = true;
            return true;
        } catch (err) {
            toast('error', 'Failed to load face models: ' + err.message);
            return false;
        }
    }

    // ---- Mode switching -------------------------------------------------
    document.querySelectorAll('.fs-mode-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.fs-mode-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentMode = btn.dataset.mode;
            stopCam();
            resetStage();
            el.ctrlUpload.style.display = currentMode === 'upload' ? '' : 'none';
            el.ctrlWebcam.style.display = currentMode === 'webcam' ? '' : 'none';
        });
    });

    function resetStage() {
        hasFrame = false;
        el.search.disabled = true;
        el.image.style.display = 'none';
        el.video.style.display = 'none';
        el.canvas.style.display = 'none';
        el.placeholder.style.display = '';
    }

    // ---- Upload ---------------------------------------------------------
    el.choose.addEventListener('click', () => el.file.click());
    el.file.addEventListener('change', function () {
        const f = el.file.files && el.file.files[0];
        if (!f) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            el.image.onload = function () {
                el.placeholder.style.display = 'none';
                el.video.style.display = 'none';
                el.image.style.display = '';
                hasFrame = true;
                el.search.disabled = false;
            };
            el.image.src = e.target.result;
        };
        reader.readAsDataURL(f);
    });

    // ---- Webcam ---------------------------------------------------------
    el.startCam.addEventListener('click', async function () {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
            el.video.srcObject = stream;
            el.placeholder.style.display = 'none';
            el.image.style.display = 'none';
            el.video.style.display = '';
            el.snap.disabled = false;
        } catch (err) {
            toast('error', 'Could not access webcam: ' + err.message);
        }
    });

    el.snap.addEventListener('click', function () {
        const w = el.video.videoWidth, h = el.video.videoHeight;
        if (!w || !h) { toast('warning', 'Webcam not ready yet.'); return; }
        el.canvas.width = w; el.canvas.height = h;
        el.canvas.getContext('2d').drawImage(el.video, 0, 0, w, h);
        stopCam();
        el.video.style.display = 'none';
        el.canvas.style.display = '';
        hasFrame = true;
        el.search.disabled = false;
    });

    function stopCam() {
        if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
        el.snap.disabled = true;
    }

    // ---- Search ---------------------------------------------------------
    el.search.addEventListener('click', async function () {
        if (!hasFrame) return;

        const orig = el.search.innerHTML;
        el.search.disabled = true;
        el.search.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Loading models…';

        if (!await loadModels()) {
            el.search.disabled = false;
            el.search.innerHTML = orig;
            return;
        }

        el.search.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Detecting face…';

        const source = (currentMode === 'webcam') ? el.canvas : el.image;

        let detection;
        try {
            detection = await faceapi.detectSingleFace(source).withFaceLandmarks().withFaceDescriptor();
        } catch (err) {
            toast('error', 'Face detection failed: ' + err.message);
            el.search.disabled = false;
            el.search.innerHTML = orig;
            return;
        }

        if (!detection) {
            renderEmpty('No face detected in the photo. Try a clearer, front-facing image.');
            el.search.disabled = false;
            el.search.innerHTML = orig;
            return;
        }

        el.search.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Matching…';

        try {
            const resp = await fetch(QUERY_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ face_vector: Array.from(detection.descriptor) }),
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                toast('error', data.error || 'Search failed.');
            } else {
                renderResults(data.results || []);
            }
        } catch (err) {
            toast('error', 'Network error: ' + err.message);
        }

        el.search.disabled = false;
        el.search.innerHTML = orig;
    });

    // ---- Rendering ------------------------------------------------------
    function renderEmpty(msg) {
        el.results.innerHTML =
            '<div class="text-center text-muted py-5">' +
            '<i class="fas fa-user-slash fa-2x mb-2 opacity-50 d-block"></i>' +
            escapeHtml(msg) + '</div>';
    }

    function renderResults(results) {
        if (!results.length) {
            renderEmpty('No matching students found.');
            return;
        }
        let html = '';
        results.forEach(function (r, i) {
            const badge = r.is_match
                ? '<span class="fs-badge fs-badge-match">Likely match</span>'
                : '<span class="fs-badge fs-badge-maybe">Possible</span>';
            const avatar = r.photo_url
                ? '<img class="fs-avatar" src="' + escapeAttr(r.photo_url) + '" alt="">'
                : '<div class="fs-avatar">' + escapeHtml(initials(r.name)) + '</div>';
            const sub = [r.admission_no, [r.class, r.section].filter(Boolean).join(' • ')]
                .filter(Boolean).map(escapeHtml).join(' &nbsp;|&nbsp; ');
            html +=
                '<a class="fs-result' + (i === 0 ? ' is-top' : '') + '" href="' + escapeAttr(r.profile_url) + '">' +
                    avatar +
                    '<div class="fs-result-meta">' +
                        '<div class="name">' + escapeHtml(r.name) + '</div>' +
                        '<div class="sub">' + sub + '</div>' +
                        badge +
                    '</div>' +
                    '<div class="fs-conf"><div class="pct">' + r.confidence + '%</div><div class="lbl">match</div></div>' +
                '</a>';
        });
        el.results.innerHTML = html;
    }

    function initials(name) {
        return (name || '?').split(' ').filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
    }
    function escapeHtml(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function escapeAttr(s) { return escapeHtml(s); }

    window.addEventListener('beforeunload', stopCam);
})();
</script>
@stop
