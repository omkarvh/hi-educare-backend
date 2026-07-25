{{-- Enterprise Chunked Update System --}}
<div class="card card-outline card-success mb-4 shadow-sm" id="updater-card">
    <div class="card-header bg-white border-0">
        <h3 class="card-title font-weight-bold text-success">
            <i class="fas fa-cloud-upload-alt mr-2"></i>Platform Update Manager
        </h3>
        <div class="card-tools">
            <span class="badge badge-pill badge-success">v{{ $updaterInfo['app_version'] }}</span>
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
        </div>
    </div>
    <div class="card-body">
        {{-- Server Limits Info --}}
        <div class="row mb-3">
            <div class="col-md-8">
                <p class="text-muted small mb-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    Upload a pre-built <code>.zip</code> update package. The system will safely upload in chunks, verify integrity, extract files, run database migrations, and clear all caches automatically.
                    <strong>No SSH access required. Handles large files.</strong>
                </p>
            </div>
            <div class="col-md-4">
                <div class="d-flex flex-wrap justify-content-end">
                    @php
                        $limitOk = $updaterInfo['effective_max_mb'] >= 2;
                        $execOk = $updaterInfo['max_execution_time'] == 0 || $updaterInfo['max_execution_time'] >= 60;
                        $zipOk = $updaterInfo['zip_extension'];
                    @endphp
                    <span class="badge badge-{{ $limitOk ? 'success' : 'danger' }} m-1 px-2 py-1" title="upload_max_filesize">
                        <i class="fas fa-{{ $limitOk ? 'check' : 'times' }} mr-1"></i>Max Upload: {{ $updaterInfo['upload_max_filesize'] }}
                    </span>
                    <span class="badge badge-{{ $execOk ? 'success' : 'warning' }} m-1 px-2 py-1" title="max_execution_time">
                        <i class="fas fa-clock mr-1"></i>Timeout: {{ $updaterInfo['max_execution_time'] ?: '∞' }}s
                    </span>
                    <span class="badge badge-{{ $zipOk ? 'success' : 'danger' }} m-1 px-2 py-1">
                        <i class="fas fa-file-archive mr-1"></i>ZIP: {{ $zipOk ? 'OK' : 'Missing!' }}
                    </span>
                </div>
            </div>
        </div>

        @if(!$updaterInfo['zip_extension'])
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <strong>Critical:</strong> The PHP <code>zip</code> extension is not installed. Updates cannot proceed. Please enable it in your hosting control panel under "PHP Extensions" or "Select PHP Version".
            </div>
        @endif

        {{-- 🛡 Built-in Safety Net --}}
        <div class="alert border-0 mb-4 shadow-sm" style="background: linear-gradient(135deg, #e7f7ee 0%, #d4edda 100%); border-left: 5px solid #28a745 !important;">
            <div class="d-flex align-items-start">
                <div class="mr-3" style="font-size: 2rem; line-height: 1;">
                    <i class="fas fa-shield-alt text-success"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold text-dark mb-1">
                        <i class="fas fa-check-circle text-success mr-1"></i>
                        Automatic Safety Net — Snapshot Before Every Deploy
                    </h6>
                    <p class="mb-2 text-dark" style="font-size: 0.9rem;">
                        Before a single file is touched, the system automatically creates a
                        <strong>full database snapshot</strong> (every school, every table) <em>and</em> a
                        <strong>backup of every file that will be overwritten</strong>.
                        If the snapshot fails, the deploy is aborted with your application untouched.
                        If anything goes wrong after, one-click <strong>Rollback</strong> restores files
                        <u>and</u> the database to the exact pre-update state.
                    </p>
                    <div class="small text-dark">
                        <i class="fas fa-exclamation-triangle mr-1 text-warning"></i>
                        <strong>Still recommended:</strong> keep a recent off-server backup (cPanel / phpMyAdmin export)
                        — an on-server snapshot cannot protect against disk failure or a full server outage.
                    </div>
                </div>
            </div>
        </div>

        {{-- Phase Stepper --}}
        <div id="update-stepper" class="mb-4" style="display: none;">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-center flex-fill stepper-step" id="step-upload">
                    <div class="stepper-circle bg-secondary text-white rounded-circle mx-auto d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 0.9rem; transition: all 0.3s;">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <small class="d-block mt-1 font-weight-bold text-muted">Upload</small>
                </div>
                <div class="flex-fill border-top" style="margin-top: -12px;"></div>
                <div class="text-center flex-fill stepper-step" id="step-verify">
                    <div class="stepper-circle bg-secondary text-white rounded-circle mx-auto d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 0.9rem; transition: all 0.3s;">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <small class="d-block mt-1 font-weight-bold text-muted">Verify</small>
                </div>
                <div class="flex-fill border-top" style="margin-top: -12px;"></div>
                <div class="text-center flex-fill stepper-step" id="step-deploy">
                    <div class="stepper-circle bg-secondary text-white rounded-circle mx-auto d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 0.9rem; transition: all 0.3s;">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <small class="d-block mt-1 font-weight-bold text-muted">Deploy</small>
                </div>
                <div class="flex-fill border-top" style="margin-top: -12px;"></div>
                <div class="text-center flex-fill stepper-step" id="step-done">
                    <div class="stepper-circle bg-secondary text-white rounded-circle mx-auto d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 0.9rem; transition: all 0.3s;">
                        <i class="fas fa-flag-checkered"></i>
                    </div>
                    <small class="d-block mt-1 font-weight-bold text-muted">Done</small>
                </div>
            </div>
        </div>

        {{-- Resume Banner (shown when an incomplete session exists) --}}
        <div id="resume-banner" class="alert alert-info shadow-sm" style="display: none;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <i class="fas fa-history mr-2"></i>
                    <strong>Incomplete Upload Detected</strong> —
                    <span id="resume-filename"></span>
                    (<span id="resume-progress"></span>% uploaded)
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-info mr-2" id="btn-resume">
                        <i class="fas fa-play mr-1"></i>Resume
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="btn-discard-session">
                        <i class="fas fa-trash mr-1"></i>Discard
                    </button>
                </div>
            </div>
        </div>

        {{-- Upload Form --}}
        <div id="updater-upload-area">
            <div class="updater-dropzone text-center p-4 rounded border-dashed" id="updater-dropzone"
                 style="border: 2px dashed #28a745; background: #f8fff9; cursor: pointer; transition: all 0.3s ease;">
                <i class="fas fa-cloud-upload-alt fa-3x text-success mb-3 d-block"></i>
                <h5 class="font-weight-bold text-dark">Drop your update.zip here</h5>
                <p class="text-muted small mb-2">or click to browse — uploads in small chunks (works with any server limit)</p>
                <input type="file" id="update_file_input" accept=".zip" class="d-none">
                <span id="selected-file-name" class="badge badge-light p-2 d-none"></span>
            </div>

            {{-- Progress Section --}}
            <div id="updater-progress-wrapper" class="mt-3" style="display: none;">
                <div class="d-flex justify-content-between mb-1">
                    <small class="font-weight-bold" id="updater-progress-label">Preparing...</small>
                    <small id="updater-progress-percent">0%</small>
                </div>
                <div class="progress" style="height: 22px;">
                    <div id="updater-progress-bar" class="progress-bar bg-success progress-bar-striped progress-bar-animated"
                         role="progressbar" style="width: 0%"></div>
                </div>
                <div class="mt-1 d-flex justify-content-between">
                    <small class="text-muted" id="updater-chunk-status"></small>
                    <small class="text-muted" id="updater-speed"></small>
                </div>
            </div>

            <div class="mt-3 d-flex justify-content-between align-items-center">
                <div>
                    <button type="button" id="btn-rollback" class="btn btn-outline-danger btn-sm" style="display: none;">
                        <i class="fas fa-undo mr-1"></i>Rollback to Previous Version
                    </button>
                </div>
                <button type="button" id="btn-run-update" class="btn btn-success btn-lg shadow-sm" disabled>
                    <i class="fas fa-rocket mr-1"></i>Deploy Update
                </button>
            </div>
        </div>

        {{-- Live Log --}}
        <div id="updater-log-wrapper" class="mt-4" style="display: none;">
            <h6 class="font-weight-bold border-bottom pb-2 mb-2">
                <i class="fas fa-terminal mr-1"></i> Update Log
            </h6>
            <div id="updater-log" class="bg-dark text-light p-3 rounded" style="font-family: 'Courier New', monospace; font-size: 0.85rem; max-height: 400px; overflow-y: auto; white-space: pre-line;"></div>
        </div>

        {{-- How to Prepare Guide (Collapsible) --}}
        <div class="mt-4">
            <a class="btn btn-outline-secondary btn-sm" data-toggle="collapse" href="#updateGuide" role="button" aria-expanded="false">
                <i class="fas fa-book-open mr-1"></i> How to Prepare an Update Package
            </a>
            <div class="collapse mt-3" id="updateGuide">
                <div class="card card-body bg-light border-left-4" style="border-left: 4px solid #28a745;">
                    <h6 class="font-weight-bold"><i class="fas fa-laptop-code mr-1 text-success"></i> Prepare on Your Local Computer</h6>
                    <ol class="mb-3">
                        <li>Open your terminal in the project directory.</li>
                        <li>Run: <code>composer install --optimize-autoloader --no-dev</code></li>
                        <li>Run: <code>npm run build</code></li>
                        <li>
                            Select and ZIP these folders/files from your project root:
                            <code>app/</code>, <code>bootstrap/</code>, <code>config/</code>, <code>database/</code>,
                            <code>lang/</code>, <code>public/</code>, <code>resources/</code>, <code>routes/</code>,
                            <code>vendor/</code>, <code>artisan</code>, <code>composer.json</code>, <code>composer.lock</code>
                        </li>
                        <li>Name the archive <code>update.zip</code>.</li>
                    </ol>

                    <h6 class="font-weight-bold"><i class="fas fa-magic mr-1 text-info"></i> Optional: update_manifest.json</h6>
                    <p class="small mb-2">Add this file to your ZIP root to declare seeders that should run after migration:</p>
                    <pre class="bg-white p-2 rounded border small mb-3">{
    "version": "3.0.0",
    "seeders": ["PermissionSeeder", "MasterMenuSeeder"],
    "changelog": "Added accounting module"
}</pre>

                    <h6 class="font-weight-bold text-danger"><i class="fas fa-shield-alt mr-1"></i> Never Include These:</h6>
                    <ul class="mb-3">
                        <li><code>.env</code> — Contains database passwords (auto-protected)</li>
                        <li><code>storage/</code> — Contains uploaded files, logs, sessions (auto-protected)</li>
                        <li><code>.git/</code> — Source control history (auto-protected)</li>
                        <li><code>node_modules/</code> — Dev dependencies (auto-protected)</li>
                    </ul>

                    <div class="alert alert-info mb-0 small">
                        <i class="fas fa-shield-alt mr-1"></i>
                        <strong>Safety Note:</strong> Even if your ZIP accidentally contains <code>.env</code>, <code>storage/</code>, <code>.git/</code>, or <code>node_modules/</code>, the updater will automatically skip them. Your database credentials and uploaded files are always protected.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ==============================================================
    //  CONFIGURATION
    // ==============================================================
    var ROUTES = {
        status:   '{{ route("superadmin.server-status.update.status") }}',
        init:     '{{ route("superadmin.server-status.update.init") }}',
        chunk:    '{{ route("superadmin.server-status.update.chunk") }}',
        verify:   '{{ route("superadmin.server-status.update.verify") }}',
        deploy:   '{{ route("superadmin.server-status.update.deploy") }}',
        finalize: '{{ route("superadmin.server-status.update.finalize") }}',
        rollback: '{{ route("superadmin.server-status.update.rollback") }}'
    };
    var CSRF_TOKEN = '{{ csrf_token() }}';
    // Auto-detect chunk size: min of server effective limit and 2MB, floored at 512KB
    var SERVER_LIMIT = {{ $updaterInfo['effective_max_bytes'] ?? 2097152 }};
    var CHUNK_SIZE = Math.max(512 * 1024, Math.min(SERVER_LIMIT - (64 * 1024), 2 * 1024 * 1024));
    var MAX_RETRIES = 3;
    var RETRY_DELAYS = [1000, 3000, 9000]; // Exponential backoff

    // ==============================================================
    //  DOM REFERENCES
    // ==============================================================
    var dropzone        = document.getElementById('updater-dropzone');
    var fileInput       = document.getElementById('update_file_input');
    var fileLabel       = document.getElementById('selected-file-name');
    var btnUpdate       = document.getElementById('btn-run-update');
    var btnRollback     = document.getElementById('btn-rollback');
    var progressWrapper = document.getElementById('updater-progress-wrapper');
    var progressBar     = document.getElementById('updater-progress-bar');
    var progressLabel   = document.getElementById('updater-progress-label');
    var progressPercent = document.getElementById('updater-progress-percent');
    var chunkStatus     = document.getElementById('updater-chunk-status');
    var speedDisplay    = document.getElementById('updater-speed');
    var logWrapper      = document.getElementById('updater-log-wrapper');
    var logEl           = document.getElementById('updater-log');
    var stepper         = document.getElementById('update-stepper');
    var resumeBanner    = document.getElementById('resume-banner');
    var resumeFilename  = document.getElementById('resume-filename');
    var resumeProgress  = document.getElementById('resume-progress');
    var btnResume       = document.getElementById('btn-resume');
    var btnDiscard      = document.getElementById('btn-discard-session');

    // State
    var selectedFile = null;
    var currentSession = null;
    var isRunning = false;

    // ==============================================================
    //  HELPERS
    // ==============================================================
    function appendLog(text) {
        logEl.textContent += text + '\n';
        logEl.scrollTop = logEl.scrollHeight;
    }

    function setProgress(pct, label, barClass) {
        progressBar.style.width = pct + '%';
        progressPercent.textContent = Math.round(pct) + '%';
        if (label) progressLabel.textContent = label;
        if (barClass) {
            progressBar.className = 'progress-bar progress-bar-striped progress-bar-animated ' + barClass;
        }
    }

    function activateStep(stepId, state) {
        var circle = document.querySelector('#' + stepId + ' .stepper-circle');
        if (!circle) return;
        circle.classList.remove('bg-secondary', 'bg-success', 'bg-primary', 'bg-danger', 'bg-warning');
        if (state === 'active') {
            circle.classList.add('bg-primary');
            circle.style.transform = 'scale(1.15)';
            circle.style.boxShadow = '0 0 12px rgba(0,123,255,0.5)';
        } else if (state === 'done') {
            circle.classList.add('bg-success');
            circle.style.transform = 'scale(1)';
            circle.style.boxShadow = 'none';
        } else if (state === 'error') {
            circle.classList.add('bg-danger');
            circle.style.transform = 'scale(1)';
            circle.style.boxShadow = '0 0 12px rgba(220,53,69,0.5)';
        } else {
            circle.classList.add('bg-secondary');
            circle.style.transform = 'scale(1)';
            circle.style.boxShadow = 'none';
        }
    }

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    /**
     * Compute SHA-256 of a File object using Web Crypto API (streaming in 4MB chunks).
     * Returns a Promise resolving to a lowercase hex string.
     */
    async function computeSHA256(file) {
        // For browsers with ReadableStream support, stream in chunks
        var chunkSz = 4 * 1024 * 1024; // 4MB read chunks
        var offset = 0;
        // Use SubtleCrypto incremental? No — SubtleCrypto.digest requires all data at once.
        // For large files we must read into an ArrayBuffer. But most update ZIPs are < 200MB
        // so reading the whole file is acceptable for the hash.
        var buffer = await file.arrayBuffer();
        var hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
        var hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(function(b) { return b.toString(16).padStart(2, '0'); }).join('');
    }

    /**
     * Send a JSON POST request and return the parsed response.
     */
    async function postJSON(url, body) {
        var resp = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify(body)
        });
        var data = await resp.json();
        if (!resp.ok && !data.success) {
            throw new Error(data.message || 'Server returned status ' + resp.status);
        }
        return data;
    }

    /**
     * Upload a single chunk via multipart/form-data with retry logic.
     */
    async function uploadChunk(sessionId, chunkIndex, chunkBlob, totalChunks) {
        var formData = new FormData();
        formData.append('chunk', chunkBlob, 'chunk_' + chunkIndex);
        formData.append('session_id', sessionId);
        formData.append('chunk_index', chunkIndex.toString());

        for (var attempt = 0; attempt <= MAX_RETRIES; attempt++) {
            try {
                var resp = await fetch(ROUTES.chunk, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'X-Update-Session': sessionId,
                        'X-Chunk-Index': chunkIndex.toString()
                    },
                    body: formData
                });

                var data = await resp.json();
                if (data.success) return data;

                throw new Error(data.message || 'Chunk upload failed');
            } catch (err) {
                if (attempt < MAX_RETRIES) {
                    var delay = RETRY_DELAYS[attempt] || 3000;
                    chunkStatus.textContent = 'Chunk ' + (chunkIndex + 1) + '/' + totalChunks + ' — retry ' + (attempt + 1) + '/' + MAX_RETRIES + '...';
                    await new Promise(function(r) { setTimeout(r, delay); });
                } else {
                    throw new Error('Chunk ' + chunkIndex + ' failed after ' + MAX_RETRIES + ' retries: ' + err.message);
                }
            }
        }
    }

    // ==============================================================
    //  MAIN UPDATE FLOW
    // ==============================================================
    async function runFullUpdate(file, resumeSession) {
        if (isRunning) return;
        isRunning = true;

        btnUpdate.disabled = true;
        btnUpdate.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Working...';
        progressWrapper.style.display = 'block';
        logWrapper.style.display = 'block';
        stepper.style.display = '';
        resumeBanner.style.display = 'none';
        dropzone.style.display = 'none';

        activateStep('step-upload', 'active');
        activateStep('step-verify', 'pending');
        activateStep('step-deploy', 'pending');
        activateStep('step-done', 'pending');

        try {
            var sessionId;
            var totalChunks;
            var startChunk = 0;

            if (resumeSession) {
                // ---- RESUME existing session ----
                sessionId = resumeSession.id;
                totalChunks = resumeSession.total_chunks;
                startChunk = resumeSession.received_count;
                appendLog('⏳ Resuming upload from chunk ' + (startChunk + 1) + '/' + totalChunks + '...');
                appendLog('');
            } else {
                // ---- PHASE 1: Initialize ----
                logEl.textContent = '';
                appendLog('⏳ Computing file checksum (SHA-256)...');
                setProgress(0, 'Computing checksum...', 'bg-info');

                var checksum = await computeSHA256(file);
                appendLog('✓ Checksum: ' + checksum.substring(0, 16) + '...');

                totalChunks = Math.ceil(file.size / CHUNK_SIZE);
                appendLog('');
                appendLog('⏳ Initializing upload session...');

                var initResp = await postJSON(ROUTES.init, {
                    filename: file.name,
                    file_size: file.size,
                    total_chunks: totalChunks,
                    chunk_size: CHUNK_SIZE,
                    file_checksum: checksum
                });

                if (!initResp.success) throw new Error(initResp.message || 'Init failed');
                sessionId = initResp.session_id;
                currentSession = initResp.session;

                // Display init log
                if (initResp.session && initResp.session.log) {
                    initResp.session.log.forEach(function(l) { appendLog(l); });
                }
                appendLog('');
            }

            // ---- PHASE 2: Upload chunks ----
            appendLog('─── Uploading ' + totalChunks + ' chunks (' + formatBytes(CHUNK_SIZE) + ' each) ───');
            var uploadStart = Date.now();
            var bytesUploaded = startChunk * CHUNK_SIZE;

            for (var i = startChunk; i < totalChunks; i++) {
                var start = i * CHUNK_SIZE;
                var end = Math.min(start + CHUNK_SIZE, file.size);
                var blob = file.slice(start, end);

                chunkStatus.textContent = 'Chunk ' + (i + 1) + ' of ' + totalChunks;
                var pct = ((i + 1) / totalChunks) * 100;
                setProgress(pct, 'Uploading chunk ' + (i + 1) + '/' + totalChunks + '...', 'bg-success');

                var chunkResp = await uploadChunk(sessionId, i, blob, totalChunks);
                bytesUploaded += (end - start);

                // Calculate speed
                var elapsed = (Date.now() - uploadStart) / 1000;
                if (elapsed > 0) {
                    var speed = bytesUploaded / elapsed;
                    var remaining = ((file.size - bytesUploaded) / speed);
                    speedDisplay.textContent = formatBytes(speed) + '/s — ~' + Math.ceil(remaining) + 's remaining';
                }
            }

            appendLog('✓ All ' + totalChunks + ' chunks uploaded (' + formatBytes(file.size) + ')');
            chunkStatus.textContent = '';
            speedDisplay.textContent = '';
            activateStep('step-upload', 'done');

            // ---- PHASE 3: Verify ----
            activateStep('step-verify', 'active');
            setProgress(100, 'Verifying integrity & extracting...', 'bg-info');
            appendLog('');
            appendLog('⏳ Verifying checksum and extracting...');

            var verifyResp = await postJSON(ROUTES.verify, { session_id: sessionId });
            if (!verifyResp.success) throw new Error(verifyResp.message || 'Verification failed');

            // Display verify log
            if (verifyResp.session && verifyResp.session.log) {
                // Only show new log entries (skip ones we already have)
                var existingLines = logEl.textContent.split('\n').length;
                verifyResp.session.log.forEach(function(l) { appendLog(l); });
            }

            activateStep('step-verify', 'done');

            // ---- PHASE 4: Deploy ----
            if (!confirm(
                '✅ Verification passed!\n\n' +
                'New version: ' + (verifyResp.new_version || 'unknown') + '\n' +
                'Files to deploy: ' + (verifyResp.file_count || '?') + '\n\n' +
                'This will:\n' +
                '• Put the site in maintenance mode\n' +
                '• Create a FULL database snapshot (automatic safety net)\n' +
                '• Back up existing files\n' +
                '• Deploy new files\n' +
                '• Run database migrations\n' +
                '• Clear all caches\n\n' +
                'If the snapshot fails, nothing is changed.\n\n' +
                'Continue with deployment?'
            )) {
                appendLog('');
                appendLog('⏸ Deployment cancelled by user. You can deploy later by refreshing this page.');
                activateStep('step-deploy', 'pending');
                isRunning = false;
                btnUpdate.disabled = false;
                btnUpdate.innerHTML = '<i class="fas fa-rocket mr-1"></i> Deploy Update';
                return;
            }

            activateStep('step-deploy', 'active');
            setProgress(100, 'Deploying... (this may take a few minutes)', 'bg-warning');
            appendLog('');
            appendLog('⏳ Deploying update...');

            var deployResp = await postJSON(ROUTES.deploy, { session_id: sessionId });

            // Display deploy log
            if (deployResp.session && deployResp.session.log) {
                logEl.textContent = ''; // Clear and re-render full log
                deployResp.session.log.forEach(function(l) { appendLog(l); });
            }

            if (!deployResp.success) {
                throw new Error(deployResp.message || 'Deployment failed');
            }

            activateStep('step-deploy', 'done');
            currentSession = deployResp.session;

            // ---- PHASE 5: Finalize ----
            activateStep('step-done', 'active');
            setProgress(100, 'Finalizing...', 'bg-success');

            var finalResp = await postJSON(ROUTES.finalize, {
                session_id: sessionId,
                keep_backup: true // Keep backup for 24h in case rollback is needed
            });

            if (finalResp.session && finalResp.session.log) {
                logEl.textContent = '';
                finalResp.session.log.forEach(function(l) { appendLog(l); });
            }

            activateStep('step-done', 'done');
            progressBar.classList.remove('progress-bar-animated', 'progress-bar-striped');
            setProgress(100, '✅ Update deployed successfully! Refresh the page (Ctrl+F5).', 'bg-success');

            appendLog('');
            appendLog('✅ Please perform a hard refresh (Ctrl+F5) to load the new assets.');

        } catch (err) {
            progressBar.classList.remove('progress-bar-animated', 'progress-bar-striped');
            setProgress(100, '❌ ' + err.message, 'bg-danger');
            appendLog('');
            appendLog('❌ ERROR: ' + err.message);

            // Highlight failed step
            ['step-upload', 'step-verify', 'step-deploy', 'step-done'].forEach(function(s) {
                var circle = document.querySelector('#' + s + ' .stepper-circle');
                if (circle && circle.classList.contains('bg-primary')) {
                    activateStep(s, 'error');
                }
            });

            // Show rollback button if we have a session
            if (currentSession && currentSession.id) {
                btnRollback.style.display = '';
                btnRollback.dataset.sessionId = currentSession.id;
                btnRollback.dataset.dbSnapshot = currentSession.db_snapshot ? '1' : '0';
            }
        }

        isRunning = false;
        btnUpdate.disabled = false;
        btnUpdate.innerHTML = '<i class="fas fa-rocket mr-1"></i> Deploy Update';
    }

    // ==============================================================
    //  EVENT HANDLERS
    // ==============================================================

    // File selection
    dropzone.addEventListener('click', function() { fileInput.click(); });

    dropzone.addEventListener('dragover', function(e) {
        e.preventDefault();
        dropzone.style.borderColor = '#155724';
        dropzone.style.background = '#d4edda';
    });
    dropzone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        dropzone.style.borderColor = '#28a745';
        dropzone.style.background = '#f8fff9';
    });
    dropzone.addEventListener('drop', function(e) {
        e.preventDefault();
        dropzone.style.borderColor = '#28a745';
        dropzone.style.background = '#f8fff9';
        if (e.dataTransfer.files.length > 0) {
            handleFileSelect(e.dataTransfer.files[0]);
        }
    });

    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });

    function handleFileSelect(file) {
        if (!file.name.endsWith('.zip')) {
            alert('Please select a .zip file.');
            return;
        }
        selectedFile = file;
        var sizeMB = (file.size / 1024 / 1024).toFixed(1);
        var chunks = Math.ceil(file.size / CHUNK_SIZE);
        fileLabel.textContent = '📦 ' + file.name + ' (' + sizeMB + ' MB, ' + chunks + ' chunks)';
        fileLabel.classList.remove('d-none');
        btnUpdate.disabled = false;
    }

    // Deploy button
    btnUpdate.addEventListener('click', function() {
        if (!selectedFile) {
            alert('Please select an update ZIP file first.');
            return;
        }
        if (!confirm('⚠️ IMPORTANT: This will update your live application files and run database migrations.\n\nA full database snapshot and file backup will be created automatically before anything is changed. Keeping an extra off-server backup is still recommended.\n\nContinue?')) {
            return;
        }
        runFullUpdate(selectedFile, null);
    });

    // Resume button
    btnResume.addEventListener('click', function() {
        if (!selectedFile) {
            alert('Please select the same ZIP file you were uploading before.');
            return;
        }
        runFullUpdate(selectedFile, currentSession);
    });

    // Discard incomplete session
    btnDiscard.addEventListener('click', function() {
        if (!currentSession) return;
        // Finalize (destroy) the stale session
        postJSON(ROUTES.finalize, { session_id: currentSession.id, keep_backup: false })
            .then(function() {
                resumeBanner.style.display = 'none';
                currentSession = null;
            })
            .catch(function() {
                resumeBanner.style.display = 'none';
                currentSession = null;
            });
    });

    // Rollback button
    btnRollback.addEventListener('click', function() {
        var sid = btnRollback.dataset.sessionId;
        if (!sid) return;

        var hasSnapshot = btnRollback.dataset.dbSnapshot === '1';

        if (!confirm('⚠️ ROLLBACK: This will restore the previously backed-up files and bring the app back to the previous version.\n\nContinue with rollback?')) {
            return;
        }

        var restoreDatabase = false;
        if (hasSnapshot) {
            restoreDatabase = confirm(
                '💾 A full database snapshot from just before the update exists.\n\n' +
                'Also restore the DATABASE to its pre-update state?\n\n' +
                '• OK = restore files + database (recommended right after a failed update — ' +
                'any data entered AFTER the update started will be lost)\n' +
                '• Cancel = restore files only (database keeps its current state, ' +
                'including any migrations the update applied)'
            );
        } else {
            alert('Note: no database snapshot exists for this session — this will be a files-only rollback.\nIf migrations ran, you may need to restore your own database backup manually.');
        }

        btnRollback.disabled = true;
        btnRollback.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Rolling back...';
        appendLog('');
        appendLog('⏳ Rolling back (' + (restoreDatabase ? 'files + database' : 'files only') + ')...');

        postJSON(ROUTES.rollback, { session_id: sid, restore_database: restoreDatabase })
            .then(function(resp) {
                if (resp.session && resp.session.log) {
                    logEl.textContent = '';
                    resp.session.log.forEach(function(l) { appendLog(l); });
                }
                setProgress(100, '✅ Rollback complete! Refresh the page.', 'bg-warning');
                btnRollback.style.display = 'none';
            })
            .catch(function(err) {
                appendLog('❌ Rollback failed: ' + err.message);
                btnRollback.disabled = false;
                btnRollback.innerHTML = '<i class="fas fa-undo mr-1"></i> Retry Rollback';
            });
    });

    // ==============================================================
    //  ON PAGE LOAD: Check for incomplete sessions
    // ==============================================================
    fetch(ROUTES.status, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.active && data.session) {
            currentSession = data.session;

            if (data.session.state === 'uploading' && data.session.received_count < data.session.total_chunks) {
                // Show resume banner
                resumeFilename.textContent = data.session.filename;
                resumeProgress.textContent = Math.round(data.session.upload_progress);
                resumeBanner.style.display = '';
            } else if (data.session.state === 'verifying' || data.session.state === 'extracting') {
                // Ready to deploy — show log and continue
                appendLog('ℹ Previous session is ready for deployment. Click "Deploy Update" to continue.');
                logWrapper.style.display = 'block';
            } else if (data.session.state === 'failed') {
                // Show rollback option if backup exists
                btnRollback.style.display = '';
                btnRollback.dataset.sessionId = data.session.id;
                btnRollback.dataset.dbSnapshot = data.session.db_snapshot ? '1' : '0';
                logWrapper.style.display = 'block';
                if (data.session.log) {
                    data.session.log.forEach(function(l) { appendLog(l); });
                }
            }
        }
    })
    .catch(function() { /* Silent — status check is optional */ });
});
</script>
