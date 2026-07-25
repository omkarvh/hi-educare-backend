@extends('adminlte::page')
@section('title', 'Face Vector Management')

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
<style>
    .stat-card { border-radius: 10px; transition: transform 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    .user-row { transition: background 0.2s; }
    .user-row:hover { background: #f8f9fa; }
    .badge-source { font-size: 0.7rem; padding: 3px 8px; border-radius: 10px; }
    .photo-thumb { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #dee2e6; }
    .photo-placeholder { width: 40px; height: 40px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #adb5bd; font-size: 1rem; }
    .processing-indicator { display: none; }
    .processing-indicator.active { display: inline-flex; align-items: center; gap: 6px; }
    .progress-cell { min-width: 120px; }
    .node-badge { font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; }
    #bulk-progress { display: none; }
    #bulk-progress.active { display: block; }
    .filter-bar { background: #f8f9fa; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; }
</style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-camera text-info mr-2"></i> Face Vector Management</h1>
    <a href="{{ route('superadmin.settings.index') }}#content-registration" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left mr-1"></i> Back to Settings
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock')

{{-- Stats Row --}}
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3">
        <div class="card stat-card shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-info text-white mr-3"><i class="fas fa-users"></i></div>
                <div>
                    <div class="text-muted text-xs text-uppercase font-weight-bold">Total Users</div>
                    <div class="h4 mb-0 font-weight-bold">{{ number_format($totalUsers) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card stat-card shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-success text-white mr-3"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="text-muted text-xs text-uppercase font-weight-bold">Faces Enrolled</div>
                    <div class="h4 mb-0 font-weight-bold">{{ number_format($totalEnrolled) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card stat-card shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-warning text-white mr-3"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <div class="text-muted text-xs text-uppercase font-weight-bold">Not Enrolled</div>
                    <div class="h4 mb-0 font-weight-bold">{{ number_format($totalUsers - $totalEnrolled) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3">
        <div class="card stat-card shadow-sm border-0">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-secondary text-white mr-3"><i class="fab fa-node-js"></i></div>
                <div>
                    <div class="text-muted text-xs text-uppercase font-weight-bold">Node.js</div>
                    <div class="h5 mb-0">
                        @if($nodeAvailable)
                            <span class="badge badge-success node-badge"><i class="fas fa-check mr-1"></i> Available</span>
                        @else
                            <span class="badge badge-warning node-badge"><i class="fas fa-times mr-1"></i> Not Found</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- School Selector --}}
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h3 class="card-title font-weight-bold"><i class="fas fa-school mr-2 text-primary"></i> Select School</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('superadmin.face-vectors.index') }}" class="row align-items-end">
            <div class="col-md-8 mb-2">
                <select name="school_id" class="form-control" onchange="this.form.submit()">
                    <option value="">— Select a School to manage —</option>
                    @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ $schoolId == $school->id ? 'selected' : '' }}>
                        {{ $school->name }} ({{ $school->school_code }}) — {{ $school->enrolled_count }}/{{ $school->total_users }} enrolled
                    </option>
                    @endforeach
                </select>
            </div>
            @if($nodeAvailable && $schoolId)
            <div class="col-md-4 mb-2">
                <button type="button" class="btn btn-dark btn-block" onclick="runNodeCron()">
                    <i class="fab fa-node-js mr-1"></i> Run Auto-Generate (Node.js)
                </button>
            </div>
            @endif
        </form>

        @if(!$nodeAvailable)
        <div class="callout callout-warning py-2 mt-3">
            <small>
                <i class="fas fa-info-circle text-warning mr-1"></i>
                <strong>Shared Hosting Mode:</strong> Node.js is not available. Use the <strong>browser-based generator</strong> below to convert profile photos to face vectors directly in your browser. No server processing needed!
            </small>
        </div>
        @endif
    </div>
</div>

{{-- Users Table (only shown when school selected) --}}
@if($selectedSchool)
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">
            <i class="fas fa-users mr-2 text-info"></i> {{ $selectedSchool->name }} — Users
            <span class="badge badge-pill badge-light ml-2">{{ $users->count() }} total</span>
        </h3>
        <div>
            <button type="button" class="btn btn-sm btn-info" onclick="bulkGenerate('pending')" id="btn-bulk">
                <i class="fas fa-magic mr-1"></i> Generate All Missing (Browser)
            </button>
            <button type="button" class="btn btn-sm btn-warning" onclick="bulkGenerate('all')" id="btn-bulk-all">
                <i class="fas fa-redo mr-1"></i> Re-Generate All
            </button>
        </div>
    </div>

    {{-- Bulk Progress Bar --}}
    <div id="bulk-progress" class="px-3 pt-3">
        <div class="d-flex justify-content-between mb-1">
            <small class="font-weight-bold text-primary" id="bulk-status">Processing...</small>
            <small class="text-muted"><span id="bulk-current">0</span> / <span id="bulk-total">0</span></small>
        </div>
        <div class="progress" style="height: 8px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-info" id="bulk-bar" style="width: 0%"></div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card-body pb-0">
        <div class="filter-bar d-flex gap-3 align-items-center">
            <div class="btn-group btn-group-sm mr-3" role="group">
                <button class="btn btn-outline-secondary active" onclick="filterUsers('all', this)">All</button>
                <button class="btn btn-outline-success" onclick="filterUsers('enrolled', this)">Enrolled</button>
                <button class="btn btn-outline-warning" onclick="filterUsers('pending', this)">Pending</button>
                <button class="btn btn-outline-danger" onclick="filterUsers('no-photo', this)">No Photo</button>
            </div>
            <input type="text" id="search-input" class="form-control form-control-sm" style="max-width:250px" placeholder="Search by name..." oninput="searchUsers(this.value)">
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="users-table">
                <thead class="thead-light">
                    <tr>
                        <th style="width:50px">Photo</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>ID</th>
                        <th>Face Status</th>
                        <th>Source</th>
                        <th>Enrolled At</th>
                        <th style="width:180px" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                    <tr class="user-row" 
                        id="row-{{ $u['id'] }}"
                        data-user-id="{{ $u['id'] }}" 
                        data-has-photo="{{ $u['photo'] ? '1' : '0' }}" 
                        data-has-vector="{{ $u['has_vector'] ? '1' : '0' }}"
                        data-photo-url="{{ $u['photo_url'] ?? '' }}"
                        data-name="{{ strtolower($u['name']) }}">
                        <td>
                            @if($u['photo_url'])
                            <img src="{{ $u['photo_url'] }}" class="photo-thumb" alt="" loading="lazy">
                            @else
                            <div class="photo-placeholder"><i class="fas fa-user"></i></div>
                            @endif
                        </td>
                        <td class="font-weight-bold">{{ $u['name'] }}</td>
                        <td><span class="badge badge-{{ $u['type'] === 'student' ? 'primary' : 'dark' }}">{{ ucfirst($u['type']) }}</span></td>
                        <td class="text-muted text-sm">{{ $u['identifier'] }}</td>
                        <td class="progress-cell">
                            <span id="status-{{ $u['id'] }}">
                                @if($u['has_vector'])
                                <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Enrolled</span>
                                @elseif($u['photo'])
                                <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i> Pending</span>
                                @else
                                <span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i> No Photo</span>
                                @endif
                            </span>
                        </td>
                        <td><span id="source-{{ $u['id'] }}">{{ $u['vector_source'] ? ucfirst($u['vector_source']) : '—' }}</span></td>
                        <td><span id="date-{{ $u['id'] }}">{{ $u['enrolled_at'] ?? '—' }}</span></td>
                        <td class="text-center">
                            @if($u['photo'])
                            <button class="btn btn-xs btn-outline-info" onclick="generateSingle({{ $u['id'] }}, '{{ $u['photo_url'] }}')" id="btn-gen-{{ $u['id'] }}">
                                <i class="fas fa-magic mr-1"></i> {{ $u['has_vector'] ? 'Re-run' : 'Generate' }}
                            </button>
                            @endif
                            @if($u['has_vector'])
                            <button class="btn btn-xs btn-outline-danger" onclick="deleteVector({{ $u['id'] }})" id="btn-del-{{ $u['id'] }}">
                                <i class="fas fa-trash"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            No users found for this school.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- Node.js Cron Output Modal --}}
<div class="modal fade" id="cronModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fab fa-node-js mr-2"></i> Node.js Auto-Generate Output</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <pre id="cron-output" class="bg-dark text-success p-3 rounded" style="max-height:400px; overflow-y:auto; font-size:0.8rem;">Running...</pre>
            </div>
        </div>
    </div>
</div>

@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
{{-- face-api.js for browser-based vector extraction --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-face-api.js') }}"></script>

<script>
let modelsLoaded = false;
const MODEL_URL = '/models';
const CSRF_TOKEN = '{{ csrf_token() }}';

// =========================================================================
// 1. LOAD AI MODELS (one-time, on first use)
// =========================================================================
async function loadModels() {
    if (modelsLoaded) return true;
    try {
        await Promise.all([
            faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
        ]);
        modelsLoaded = true;
        return true;
    } catch (err) {
        toastr.error('Failed to load AI models: ' + err.message);
        return false;
    }
}

// =========================================================================
// 2. EXTRACT VECTOR FROM IMAGE URL
// =========================================================================
async function extractVectorFromUrl(imageUrl) {
    const img = await faceapi.fetchImage(imageUrl);
    const detection = await faceapi.detectSingleFace(img).withFaceLandmarks().withFaceDescriptor();
    if (!detection) return null;
    return Array.from(detection.descriptor);
}

// =========================================================================
// 3. GENERATE SINGLE USER
// =========================================================================
async function generateSingle(userId, photoUrl) {
    const btn = document.getElementById('btn-gen-' + userId);
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> AI...';

    // Load models if not loaded
    if (!await loadModels()) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        return;
    }

    try {
        const vector = await extractVectorFromUrl(photoUrl);
        if (!vector) {
            toastr.warning('No face detected in photo for user #' + userId);
            document.getElementById('status-' + userId).innerHTML = '<span class="badge badge-danger"><i class="fas fa-times mr-1"></i> No Face</span>';
            btn.disabled = false;
            btn.innerHTML = origHtml;
            return;
        }

        // Send to server
        const response = await fetch('{{ route("superadmin.face-vectors.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ user_id: userId, face_vector: vector })
        });

        const data = await response.json();

        if (data.success) {
            document.getElementById('status-' + userId).innerHTML = '<span class="badge badge-success"><i class="fas fa-check mr-1"></i> Enrolled</span>';
            document.getElementById('source-' + userId).textContent = 'Web';
            document.getElementById('date-' + userId).textContent = data.enrolled_at;
            document.getElementById('row-' + userId).dataset.hasVector = '1';
            btn.innerHTML = '<i class="fas fa-magic mr-1"></i> Re-run';
            btn.disabled = false;
            toastr.success('Vector saved for user #' + userId);
        } else {
            toastr.error(data.error || 'Failed to save vector');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    } catch (err) {
        toastr.error('Error: ' + err.message);
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

// =========================================================================
// 4. BULK GENERATE (Browser-based)
// =========================================================================
async function bulkGenerate(mode) {
    if (!await loadModels()) return;

    const rows = document.querySelectorAll('#users-table tbody tr[data-user-id]');
    let queue = [];

    rows.forEach(row => {
        const hasPhoto = row.dataset.hasPhoto === '1';
        const hasVector = row.dataset.hasVector === '1';
        const photoUrl = row.dataset.photoUrl;

        if (!hasPhoto || !photoUrl) return;
        if (mode === 'pending' && hasVector) return;

        queue.push({
            userId: parseInt(row.dataset.userId),
            photoUrl: photoUrl
        });
    });

    if (queue.length === 0) {
        toastr.info('Nothing to process.');
        return;
    }

    // Show progress
    const progressEl = document.getElementById('bulk-progress');
    const barEl = document.getElementById('bulk-bar');
    const currentEl = document.getElementById('bulk-current');
    const totalEl = document.getElementById('bulk-total');
    const statusEl = document.getElementById('bulk-status');

    progressEl.classList.add('active');
    totalEl.textContent = queue.length;
    document.getElementById('btn-bulk').disabled = true;
    document.getElementById('btn-bulk-all').disabled = true;

    let processed = 0;
    let success = 0;
    let failed = 0;

    for (const item of queue) {
        processed++;
        currentEl.textContent = processed;
        barEl.style.width = Math.round((processed / queue.length) * 100) + '%';
        statusEl.textContent = 'Processing ' + processed + ' of ' + queue.length + '...';

        try {
            const vector = await extractVectorFromUrl(item.photoUrl);
            if (!vector) {
                document.getElementById('status-' + item.userId).innerHTML = '<span class="badge badge-danger"><i class="fas fa-times mr-1"></i> No Face</span>';
                failed++;
                continue;
            }

            const response = await fetch('{{ route("superadmin.face-vectors.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ user_id: item.userId, face_vector: vector })
            });

            const data = await response.json();

            if (data.success) {
                document.getElementById('status-' + item.userId).innerHTML = '<span class="badge badge-success"><i class="fas fa-check mr-1"></i> Enrolled</span>';
                document.getElementById('source-' + item.userId).textContent = 'Web';
                document.getElementById('date-' + item.userId).textContent = data.enrolled_at;
                document.getElementById('row-' + item.userId).dataset.hasVector = '1';
                success++;
            } else {
                failed++;
            }
        } catch (err) {
            failed++;
        }
    }

    statusEl.textContent = `Done! ${success} enrolled, ${failed} failed.`;
    barEl.classList.remove('bg-info');
    barEl.classList.add('bg-success');

    document.getElementById('btn-bulk').disabled = false;
    document.getElementById('btn-bulk-all').disabled = false;
    toastr.success(`Bulk processing complete: ${success} enrolled, ${failed} failed.`);
}

// =========================================================================
// 5. DELETE VECTOR
// =========================================================================
async function deleteVector(userId) {
    if (!confirm('Remove face enrollment for this user?')) return;

    const response = await fetch('{{ route("superadmin.face-vectors.destroy") }}', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ user_id: userId })
    });

    const data = await response.json();

    if (data.success) {
        document.getElementById('status-' + userId).innerHTML = '<span class="badge badge-warning"><i class="fas fa-clock mr-1"></i> Pending</span>';
        document.getElementById('source-' + userId).textContent = '—';
        document.getElementById('date-' + userId).textContent = '—';
        document.getElementById('row-' + userId).dataset.hasVector = '0';
        toastr.success(data.message);
    }
}

// =========================================================================
// 6. NODE.JS CRON
// =========================================================================
function runNodeCron() {
    $('#cronModal').modal('show');
    document.getElementById('cron-output').textContent = 'Starting Node.js face:generate-vectors...';

    fetch('{{ route("superadmin.face-vectors.run-cron") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ school_id: {{ $schoolId ?? 'null' }} })
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('cron-output').textContent = data.output || 'Completed.';
        if (data.success) {
            toastr.success('Cron completed. Refresh to see updates.');
        } else {
            toastr.error('Cron failed.');
        }
    })
    .catch(err => {
        document.getElementById('cron-output').textContent = 'Error: ' + err.message;
    });
}

// =========================================================================
// 7. FILTER & SEARCH
// =========================================================================
function filterUsers(type, btn) {
    document.querySelectorAll('.btn-group .btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('#users-table tbody tr[data-user-id]').forEach(row => {
        const hasPhoto = row.dataset.hasPhoto === '1';
        const hasVector = row.dataset.hasVector === '1';

        switch (type) {
            case 'enrolled': row.style.display = hasVector ? '' : 'none'; break;
            case 'pending': row.style.display = (hasPhoto && !hasVector) ? '' : 'none'; break;
            case 'no-photo': row.style.display = !hasPhoto ? '' : 'none'; break;
            default: row.style.display = ''; break;
        }
    });
}

function searchUsers(query) {
    const q = query.toLowerCase();
    document.querySelectorAll('#users-table tbody tr[data-user-id]').forEach(row => {
        row.style.display = row.dataset.name.includes(q) ? '' : 'none';
    });
}
</script>
@stop
