@extends('adminlte::page')

@section('title', 'Enrol Student Faces')

@section('content_header')
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
<style>
    .fe-wrap { font-family: 'Inter', sans-serif; }
    .fe-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,.05); }

    .fe-stat { padding:16px 18px; border-radius:12px; border:1px solid #e2e8f0; background:#fff; }
    .fe-stat .num { font-size:1.6rem; font-weight:800; color:#0f172a; line-height:1; }
    .fe-stat .lbl { font-size:.78rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; margin-top:4px; }

    .fe-toolbar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
    .fe-filter { padding:6px 12px; border:1px solid #e2e8f0; background:#f8fafc; border-radius:8px; font-size:.82rem; font-weight:600; color:#64748b; cursor:pointer; }
    .fe-filter.active { background:#0f172a; color:#fff; border-color:#0f172a; }

    .fe-avatar { width:40px; height:40px; border-radius:8px; object-fit:cover; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-weight:700; }

    #fe-bar-wrap { display:none; }
    #fe-bar-wrap.active { display:block; }

    table.fe-table td { vertical-align:middle; }
</style>
@stop

@section('content')
<div class="container-fluid fe-wrap">

    @include('school.student.partials.header', ['activeTab' => 'face-search'])

    <div class="d-flex align-items-center mb-3" style="gap:10px;">
        <a href="{{ route('school.students.face-search.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back to Search
        </a>
        <h5 class="mb-0 font-weight-bold text-dark"><i class="fas fa-user-check mr-1 text-muted"></i> Enrol Student Faces</h5>
    </div>

    <div class="alert alert-light border fs-note" role="alert" style="font-size:.85rem;">
        <i class="fas fa-info-circle text-muted mr-1"></i>
        Face vectors are generated <strong>in your browser</strong> from each student's profile photo and stored for search.
        Students <strong>without a photo cannot be enrolled</strong> — add photos first (Student List → Bulk Photos).
        Keep this tab open until processing finishes.
    </div>

    {{-- Stats --}}
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2"><div class="fe-stat"><div class="num">{{ number_format($totalCount) }}</div><div class="lbl">Active Students</div></div></div>
        <div class="col-6 col-md-3 mb-2"><div class="fe-stat"><div class="num">{{ number_format($photoCount) }}</div><div class="lbl">With Photo</div></div></div>
        <div class="col-6 col-md-3 mb-2"><div class="fe-stat"><div class="num text-success" id="fe-done">{{ number_format($doneCount) }}</div><div class="lbl">Enrolled</div></div></div>
        <div class="col-6 col-md-3 mb-2"><div class="fe-stat"><div class="num text-warning" id="fe-pending">{{ number_format(max(0, $photoCount - $doneCount)) }}</div><div class="lbl">Pending (has photo)</div></div></div>
    </div>

    {{-- Toolbar --}}
    <div class="fe-card p-3 mb-3">
        <div class="fe-toolbar justify-content-between">
            <div class="fe-toolbar">
                <span class="fe-filter active" data-filter="all">All</span>
                <span class="fe-filter" data-filter="enrolled">Enrolled</span>
                <span class="fe-filter" data-filter="pending">Pending</span>
                <span class="fe-filter" data-filter="nophoto">No Photo</span>
                <input type="text" id="fe-search" class="form-control form-control-sm ml-2" placeholder="Search name / admission no…" style="width:220px;">
            </div>
            <div class="fe-toolbar">
                <button class="btn btn-sm btn-primary" id="btn-bulk" style="background:var(--tpl-primary);border-color:var(--tpl-primary);"><i class="fas fa-magic mr-1"></i> Generate All Missing</button>
                <button class="btn btn-sm btn-outline-secondary" id="btn-bulk-all"><i class="fas fa-sync-alt mr-1"></i> Re-generate All</button>
            </div>
        </div>

        <div id="fe-bar-wrap" class="mt-3">
            <div class="d-flex justify-content-between mb-1"><small id="fe-status" class="text-muted">Preparing…</small><small class="text-muted"><span id="fe-cur">0</span> / <span id="fe-total">0</span></small></div>
            <div class="progress" style="height:8px;"><div class="progress-bar bg-info" id="fe-bar" style="width:0%;"></div></div>
        </div>
    </div>

    {{-- Table --}}
    <div class="fe-card p-0">
        <div class="table-responsive">
            <table class="table fe-table mb-0" id="fe-users">
                <thead>
                    <tr>
                        <th style="width:64px;">Photo</th>
                        <th>Name</th>
                        <th>Admission No</th>
                        <th style="width:150px;">Status</th>
                        <th style="width:160px;">Enrolled</th>
                        <th style="width:120px;" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr id="fe-row-{{ $r['user_id'] }}"
                            data-user-id="{{ $r['user_id'] }}"
                            data-has-photo="{{ $r['photo_url'] ? '1' : '0' }}"
                            data-has-vector="{{ $r['has_vector'] ? '1' : '0' }}"
                            data-photo-url="{{ $r['photo_url'] }}"
                            data-name="{{ strtolower($r['name'] . ' ' . $r['admission_no']) }}">
                            <td>
                                @if($r['photo_url'])
                                    <img class="fe-avatar" src="{{ $r['photo_url'] }}" alt="">
                                @else
                                    <div class="fe-avatar"><i class="fas fa-user"></i></div>
                                @endif
                            </td>
                            <td class="font-weight-600">{{ $r['name'] }}</td>
                            <td class="text-muted">{{ $r['admission_no'] ?: '—' }}</td>
                            <td id="fe-status-{{ $r['user_id'] }}">
                                @if($r['has_vector'])
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Enrolled</span>
                                @elseif($r['photo_url'])
                                    <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i> Pending</span>
                                @else
                                    <span class="badge badge-secondary"><i class="fas fa-image mr-1"></i> No Photo</span>
                                @endif
                            </td>
                            <td id="fe-date-{{ $r['user_id'] }}" class="text-muted">—</td>
                            <td class="text-right">
                                @if($r['photo_url'])
                                    <button class="btn btn-sm btn-outline-primary" id="fe-btn-{{ $r['user_id'] }}"
                                            onclick="feGenerateSingle({{ $r['user_id'] }}, '{{ $r['photo_url'] }}')">
                                        <i class="fas fa-magic mr-1"></i> {{ $r['has_vector'] ? 'Re-run' : 'Generate' }}
                                    </button>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No active students found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-face-api.js') }}"></script>
<script>
const MODEL_URL   = '/models';
const CSRF_TOKEN  = '{{ csrf_token() }}';
const STORE_URL   = '{{ route('school.students.face-search.enroll.store') }}';
let feModelsLoaded = false;

function feToast(t, m) { window.toastr ? toastr[t](m) : alert(m); }

async function feLoadModels() {
    if (feModelsLoaded) return true;
    try {
        await Promise.all([
            faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
        feModelsLoaded = true;
        return true;
    } catch (err) { feToast('error', 'Failed to load face models: ' + err.message); return false; }
}

async function feExtract(photoUrl) {
    const img = await faceapi.fetchImage(photoUrl);
    const det = await faceapi.detectSingleFace(img).withFaceLandmarks().withFaceDescriptor();
    return det ? Array.from(det.descriptor) : null;
}

function feRecount() {
    const rows = document.querySelectorAll('#fe-users tbody tr[data-user-id]');
    let done = 0, pending = 0;
    rows.forEach(r => {
        const hasPhoto = r.dataset.hasPhoto === '1';
        const hasVec = r.dataset.hasVector === '1';
        if (hasVec) done++;
        else if (hasPhoto) pending++;
    });
    document.getElementById('fe-done').textContent = done;
    document.getElementById('fe-pending').textContent = pending;
}

function feMarkEnrolled(userId, enrolledAt) {
    document.getElementById('fe-status-' + userId).innerHTML = '<span class="badge badge-success"><i class="fas fa-check mr-1"></i> Enrolled</span>';
    document.getElementById('fe-date-' + userId).textContent = enrolledAt || 'just now';
    document.getElementById('fe-row-' + userId).dataset.hasVector = '1';
    const btn = document.getElementById('fe-btn-' + userId);
    if (btn) btn.innerHTML = '<i class="fas fa-magic mr-1"></i> Re-run';
    feRecount();
}

async function fePost(userId, vector) {
    const resp = await fetch(STORE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        body: JSON.stringify({ user_id: userId, face_vector: vector }),
    });
    return resp.json();
}

async function feGenerateSingle(userId, photoUrl) {
    const btn = document.getElementById('fe-btn-' + userId);
    const orig = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    if (!await feLoadModels()) { btn.disabled = false; btn.innerHTML = orig; return; }
    try {
        const vec = await feExtract(photoUrl);
        if (!vec) {
            document.getElementById('fe-status-' + userId).innerHTML = '<span class="badge badge-danger"><i class="fas fa-times mr-1"></i> No Face</span>';
            feToast('warning', 'No face detected in the photo.');
            btn.disabled = false; btn.innerHTML = orig; return;
        }
        const data = await fePost(userId, vec);
        if (data.success) { feMarkEnrolled(userId, data.enrolled_at); feToast('success', 'Enrolled.'); }
        else feToast('error', data.error || 'Failed to save vector.');
    } catch (err) { feToast('error', 'Error: ' + err.message); }
    btn.disabled = false; btn.innerHTML = orig;
}

async function feBulk(mode) {
    if (!await feLoadModels()) return;
    const rows = document.querySelectorAll('#fe-users tbody tr[data-user-id]');
    const queue = [];
    rows.forEach(r => {
        if (r.dataset.hasPhoto !== '1' || !r.dataset.photoUrl) return;
        if (mode === 'pending' && r.dataset.hasVector === '1') return;
        queue.push({ userId: parseInt(r.dataset.userId, 10), photoUrl: r.dataset.photoUrl });
    });
    if (!queue.length) { feToast('info', 'Nothing to process.'); return; }

    const wrap = document.getElementById('fe-bar-wrap');
    const bar = document.getElementById('fe-bar');
    const cur = document.getElementById('fe-cur');
    const tot = document.getElementById('fe-total');
    const status = document.getElementById('fe-status');
    wrap.classList.add('active');
    tot.textContent = queue.length;
    bar.classList.remove('bg-success'); bar.classList.add('bg-info');
    document.getElementById('btn-bulk').disabled = true;
    document.getElementById('btn-bulk-all').disabled = true;

    let done = 0, ok = 0, fail = 0;
    for (const item of queue) {
        done++;
        cur.textContent = done;
        bar.style.width = Math.round((done / queue.length) * 100) + '%';
        status.textContent = 'Processing ' + done + ' of ' + queue.length + '…';
        try {
            const vec = await feExtract(item.photoUrl);
            if (!vec) {
                document.getElementById('fe-status-' + item.userId).innerHTML = '<span class="badge badge-danger"><i class="fas fa-times mr-1"></i> No Face</span>';
                fail++; continue;
            }
            const data = await fePost(item.userId, vec);
            if (data.success) { feMarkEnrolled(item.userId, data.enrolled_at); ok++; }
            else fail++;
        } catch (err) { fail++; }
    }
    status.textContent = 'Done — ' + ok + ' enrolled, ' + fail + ' failed.';
    bar.classList.remove('bg-info'); bar.classList.add('bg-success');
    document.getElementById('btn-bulk').disabled = false;
    document.getElementById('btn-bulk-all').disabled = false;
    feToast('success', 'Complete: ' + ok + ' enrolled, ' + fail + ' failed.');
}

document.getElementById('btn-bulk').addEventListener('click', () => feBulk('pending'));
document.getElementById('btn-bulk-all').addEventListener('click', () => feBulk('all'));

// Filter + search
let feFilter = 'all';
function feApply() {
    const term = document.getElementById('fe-search').value.trim().toLowerCase();
    document.querySelectorAll('#fe-users tbody tr[data-user-id]').forEach(r => {
        const hasPhoto = r.dataset.hasPhoto === '1';
        const hasVec = r.dataset.hasVector === '1';
        let show = true;
        if (feFilter === 'enrolled') show = hasVec;
        else if (feFilter === 'pending') show = !hasVec && hasPhoto;
        else if (feFilter === 'nophoto') show = !hasPhoto;
        if (show && term) show = (r.dataset.name || '').indexOf(term) !== -1;
        r.style.display = show ? '' : 'none';
    });
}
document.querySelectorAll('.fe-filter').forEach(f => f.addEventListener('click', function () {
    document.querySelectorAll('.fe-filter').forEach(x => x.classList.remove('active'));
    this.classList.add('active');
    feFilter = this.dataset.filter;
    feApply();
}));
document.getElementById('fe-search').addEventListener('input', feApply);
</script>
@stop
