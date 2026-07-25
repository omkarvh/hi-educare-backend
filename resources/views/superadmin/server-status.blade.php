@extends('adminlte::page')

@section('title', 'Platform Server Status')

@section('content_header')
    <h1>Platform Server Status</h1>
@stop

@section('content')
<div class="container-fluid">
    {{-- <h1 class="mt-4 mb-3">Platform Server Status</h1> --}} <!-- Removed duplicate header -->
    
    <div class="row pt-2">
        <div class="col-lg-3 col-md-6 col-sm-6">
            <x-adminlte-info-box title="CPU Load" text="{{ $serverStats['cpuLoad'] }}" icon="fas fa-microchip text-info" theme="gradient-light"/>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6">
            <x-adminlte-info-box title="RAM Usage" text="{{ $serverStats['memoryUsage'] !== null ? $serverStats['memoryUsage'] . '%' : 'Not measurable' }}" icon="fas fa-memory text-danger" theme="gradient-light"
                progress="{{ $serverStats['memoryUsage'] ?? 0 }}" progress-theme="danger"/>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6">
            <x-adminlte-info-box title="Storage" text="{{ $serverStats['diskUsage'] }}%" icon="fas fa-hdd text-warning" theme="gradient-light"
                progress="{{ $serverStats['diskUsage'] }}" progress-theme="warning"/>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6">
            {{-- Displaying PHP version as 'File Number' fallback per request --}}
            <x-adminlte-info-box title="PHP Version" text="{{ $serverStats['phpVersion'] }}" icon="fab fa-php text-primary" theme="gradient-light"/>
        </div>
    </div>

    {{-- Advanced Analytics Row --}}
    <div class="row mb-4">
        {{-- Database Footprint Chart Card --}}
        <div class="col-lg-6">
            <div class="card card-outline card-primary h-100 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-database text-primary mr-2"></i>MySQL Health & Footprint</h3>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-5 text-center">
                            <canvas id="dbChart" style="min-height: 180px; height: 180px; max-height: 180px; max-width: 100%;"></canvas>
                        </div>
                        <div class="col-md-7">
                            <ul class="list-group list-group-flush mb-0">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-server mr-2 text-muted"></i> Engine</span>
                                    <strong>{{ $dbStats['version'] }}</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-table mr-2 text-muted"></i> Active Database</span>
                                    <strong>{{ $dbStats['name'] }}</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-hdd mr-2 text-muted"></i> Total Storage Size</span>
                                    <span class="badge badge-primary badge-pill" style="font-size:1.1em">{{ $dbStats['size_mb'] }} MB</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 border-bottom-0">
                                    <span>
                                        <i class="fas fa-list-ol mr-2 text-muted"></i> Est. Rows
                                        <i class="fas fa-info-circle text-muted ml-1" style="font-size:0.8em"
                                           data-toggle="tooltip" title="Approximate count from InnoDB table statistics. It is cached and does not update immediately after inserts or deletes — not an exact, live figure."></i>
                                    </span>
                                    <span class="badge badge-info badge-pill">≈ {{ number_format($dbStats['total_rows']) }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Capacity Estimator Card --}}
        <div class="col-lg-6">
             <div class="card card-outline card-success h-100 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-tachometer-alt text-success mr-2"></i>Traffic Capacity Estimator</h3>
                </div>
                <div class="card-body">
                    @if (empty($capacityStats['available']))
                    <div class="text-center py-4">
                        <i class="fas fa-question-circle fa-2x text-muted mb-3"></i>
                        <p class="font-weight-bold mb-1">Capacity cannot be estimated on this server</p>
                        <p class="text-muted small mb-0">The operating system does not expose total RAM to PHP, so showing a traffic estimate here would just be a guess. On most Linux hosting this works automatically.</p>
                    </div>
                    @else
                    <p class="text-muted small mb-3">Based on your server's total RAM ({{ $serverStats['totalRam'] }}) and current system overhead, here is a theoretical calculation of how many users the system can handle before crashing.</p>

                    <div class="row text-center mb-4">
                        <div class="col-6 border-right">
                            <h2 class="text-success font-weight-bold mb-0">{{ number_format($capacityStats['max_rps']) }}</h2>
                            <span class="text-muted text-uppercase" style="font-size: 0.8rem; letter-spacing: 1px;">Max Requests / Sec</span>
                        </div>
                        <div class="col-6">
                            <h2 class="text-info font-weight-bold mb-0">{{ number_format($capacityStats['max_concurrent_users']) }}</h2>
                            <span class="text-muted text-uppercase" style="font-size: 0.8rem; letter-spacing: 1px;">Concurrent Users</span>
                        </div>
                    </div>

                    <p class="font-weight-bold mb-1">RAM Capacity Pressure <span class="float-right text-muted">{{ $capacityStats['current_ram_percent'] }}% Used</span></p>
                    <div class="progress mb-3" style="height: 20px;">
                        @php
                            $ramColor = 'bg-success';
                            if($capacityStats['current_ram_percent'] > 60) $ramColor = 'bg-warning';
                            if($capacityStats['current_ram_percent'] > 85) $ramColor = 'bg-danger';
                        @endphp
                        <div class="progress-bar {{ $ramColor }} progress-bar-striped progress-bar-animated" role="progressbar" style="width: {{ $capacityStats['current_ram_percent'] }}%">
                            {{ $capacityStats['load_factor'] }}
                        </div>
                    </div>
                    <small class="text-muted d-block text-center mt-2"><i class="fas fa-info-circle mr-1"></i> Laravel requires ~{{ $capacityStats['request_cost_mb'] }}MB of memory per action.</small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- PHP Extensions Grid --}}
    <div class="card collapsed-card mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-puzzle-piece mr-2"></i>Installed PHP Extensions ({{ count($serverStats['extensions']) }})</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
            </div>
        </div>
        <div class="card-body p-2" style="display: none;"> <!-- Defaults to collapsed to save space -->
            <div class="d-flex flex-wrap">
                @foreach($serverStats['extensions'] as $ext)
                    <span class="badge badge-info m-1 p-2" style="font-size: 0.9em;">{{ $ext }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <p class="lead">A real-time overview of the server's health, configuration, and critical tasks.</p>

    {{-- Session Messages for feedback after actions --}}
    @if(session('success'))
        <div class="alert alert-success" role="alert"><i class="fas fa-check-circle mr-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" role="alert"><i class="fas fa-times-circle mr-2"></i>{{ session('error') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning" role="alert"><i class="fas fa-exclamation-triangle mr-2"></i>{{ session('warning') }}</div>
    @endif

    {{-- Environment (.env) editing lives in "Server Settings" now (single source of
         truth) — the duplicate editor that used to sit here has been removed. --}}

    <!-- Layout Row 1: System Settings & Cron Management -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-xl-6 col-lg-12">
            <!-- Card for Storage Link Management -->
            <div class="card mb-4 h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0"><i class="fas fa-link mr-2"></i>Storage Link Status</h4>
                </div>
                <div class="card-body">
                    @if($storageIsLinked)
                        <div class="alert alert-success mb-0 border-0 shadow-sm">
                            <h5 class="alert-heading font-weight-bold"><i class="fas fa-check-circle"></i> Linked & Active</h5>
                            <p class="mb-0">The `public/storage` directory is correctly linked. Uploaded files will be publicly accessible.</p>
                        </div>
                    @else
                        <div class="alert alert-danger shadow-sm border-0">
                            <h5 class="alert-heading font-weight-bold"><i class="fas fa-exclamation-triangle"></i> Action Required: Not Linked</h5>
                            <p>The storage directory is not linked. Uploaded files (like school logos, images, etc.) will be broken and inaccessible to users.</p>
                            <hr>
                            <p class="mb-0">Click the button below to run the required `storage:link` command. This is a one-time setup action.</p>
                        </div>
                        <form action="{{ route('superadmin.server-status.storage-link') }}" method="POST" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-link mr-2"></i>Create Storage Link Now
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-xl-6 col-lg-12">
            <!-- Card for Cron Job Instructions -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0"><i class="fas fa-clock mr-2"></i>Cron Job (Scheduled Tasks)</h4>
                </div>
                <div class="card-body">
                    <p class="small">To enable all automated platform tasks (like attendance fetching, notifications, subscription checks, etc.), the following single cron entry must be added to your server's cron tab via cPanel or a similar tool.</p>
                    <p class="font-weight-bold mb-1">Standard Cron Command:</p>
                    <div class="bg-light p-2 rounded mb-3 border font-weight-bold" style="font-family: monospace; font-size: 0.9em; overflow-x: auto; white-space: nowrap;">
                        * * * * * cd {{ base_path() }} && {{ PHP_BINARY }} artisan schedule:run >> /dev/null 2>&1
                    </div>
                    
                    <p class="font-weight-bold mb-1">Backup: HTTP Cron (Shared Hosting)</p>
                    <div class="bg-light p-2 rounded border" style="font-family: monospace; font-size: 0.9em; overflow-x: auto; white-space: nowrap;">
                        wget -q -O - "{{ url('/run-scheduler-jobs-8a7b3c9d1e5f') }}" >> /dev/null 2>&1
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Layout Row 2: Biometrics & Maintanance -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-xl-6 col-lg-12">
            <!-- Card for Biometric Attendance Cron -->
            <div class="card mb-4 border-info shadow-sm h-100">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0"><i class="fas fa-fingerprint mr-2"></i>Biometric Auto-Sync Manager</h4>
                </div>
                <div class="card-body">
                    <p class="small"><strong>Manual Trigger:</strong> Force the system to process all pending biometric logs immediately.</p>
                     <form action="{{ route('superadmin.server-status.process-biometric') }}" method="POST" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-info btn-block shadow-sm">
                            <i class="fas fa-sync-alt mr-2"></i>Process Biometric Logs Now
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-xl-6 col-lg-12">
            <!-- Card for System Maintenance & Optimization -->
            <div class="card mb-4 shadow-sm h-100">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0"><i class="fas fa-tools mr-2"></i>Quick Maintenance</h4>
                </div>
                <div class="card-body">
                    <p class="small">Use these manual triggers to clear system caches or force scheduled tasks to run immediately.</p>
                    <div class="row">
                        <div class="col-4 px-1">
                            <form action="{{ route('superadmin.server-status.clear-cache') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary w-100 h-100 py-3 shadow-sm" style="min-height: 90px;">
                                    <i class="fas fa-broom fa-lg mb-2 d-block"></i>
                                    <strong style="font-size: 0.8rem;">View Cache</strong>
                                </button>
                            </form>
                        </div>
                        <div class="col-4 px-1">
                            <form action="{{ route('superadmin.server-status.clear-config') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-info w-100 h-100 py-3 shadow-sm" style="min-height: 90px;">
                                    <i class="fas fa-cogs fa-lg mb-2 d-block"></i>
                                    <strong style="font-size: 0.8rem;">Config Cache</strong>
                                </button>
                            </form>
                        </div>
                        <div class="col-4 px-1">
                            <form action="{{ route('superadmin.server-status.run-scheduler') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-success w-100 h-100 py-3 shadow-sm" style="min-height: 90px;">
                                    <i class="fas fa-clock fa-lg mb-2 d-block"></i>
                                    <strong style="font-size: 0.8rem;">Run Scheduler</strong>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <!-- Layout Row 3: Diagnostics Troubleshooter UI (Full Width) -->
    <div class="row">
        <div class="col-12">
            <div class="card card-outline card-danger mb-4 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title text-danger font-weight-bold">
                        <i class="fas fa-magic mr-2"></i>Smart Deployment Troubleshooter
                    </h3>
                </div>
                <div class="card-body">
                    <p class="lead text-muted fade-in">Having issues with your installation? Click the button below to run an instant deep analysis of your server environment, permissions, database, and background processes.</p>
                    <button id="btn-run-diagnostics" class="btn btn-danger btn-lg shadow-sm">
                        <i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics
                    </button>

                    <!-- Loading State -->
                    <div id="diagnostics-loading" class="mt-4" style="display: none;">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                            <p>Analyzing system architecture and configuration...</p>
                        </div>
                    </div>

                    <!-- Tracking Thank You Banner (hidden by default) -->
                    <div id="tracking-thankyou" class="alert alert-success alert-dismissible fade show mt-4" style="display: none;">
                        <strong><i class="fas fa-rocket mr-1"></i> Thanks for contributing!</strong>
                        Your server profile has been added to our optimization database.
                        Look for performance improvements targeting your setup in the next release.
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>

                    <!-- Version Update Banner (hidden by default) -->
                    <div id="version-update-banner" class="alert alert-warning alert-dismissible fade show mt-4" style="display: none;">
                        <strong><i class="fas fa-arrow-circle-up mr-1"></i> Update Available!</strong>
                        You are running <strong>v<span id="current-version"></span></strong>.
                        Latest version is <strong>v<span id="latest-version"></span></strong>.
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>

                    <!-- Results Container -->
                    <div id="diagnostics-results-container" class="mt-4" style="display: none;">
                        <h5 class="border-bottom pb-2 mb-3">Diagnostic Results (Generated <span id="diag-timestamp"></span>)</h5>
                        <div id="diagnostics-list"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Diagnostics Consent Modal -->
    <div class="modal fade" id="diagnosticsConsentModal" tabindex="-1" role="dialog" aria-labelledby="diagnosticsConsentLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="diagnosticsConsentLabel">
                        <i class="fas fa-rocket mr-2"></i>Help Us Build the Perfect Update for Your Server
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong><i class="fas fa-lightbulb mr-1"></i> Why share diagnostics?</strong><br>
                        Every server is different. By sharing anonymous system specs, we can
                        <strong>fine-tune future updates specifically for setups like yours</strong> —
                        better memory handling, faster database queries, and PHP version-specific patches.
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-check-circle text-success mr-1"></i> We collect:</h6>
                            <ul class="list-unstyled small">
                                <li class="mb-1">✓ Domain name & ERP version</li>
                                <li class="mb-1">✓ PHP & MySQL version numbers</li>
                                <li class="mb-1">✓ Server RAM / Storage usage</li>
                                <li class="mb-1">✓ Total schools & users (count only)</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-times-circle text-danger mr-1"></i> We never collect:</h6>
                            <ul class="list-unstyled small">
                                <li class="mb-1">✗ Student names, grades, or data</li>
                                <li class="mb-1">✗ Financial or payment records</li>
                                <li class="mb-1">✗ Passwords or login credentials</li>
                                <li class="mb-1">✗ Any file contents or documents</li>
                            </ul>
                        </div>
                    </div>

                    <hr>

                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="diagConsentCheck">
                        <label class="custom-control-label" for="diagConsentCheck">
                            <strong>Yes, share anonymous diagnostics</strong> to help improve performance
                            for my server configuration. I understand this data is used solely for
                            product optimization and is not shared with third parties.
                        </label>
                    </div>

                    <div class="custom-control custom-checkbox mt-2">
                        <input type="checkbox" class="custom-control-input" id="rememberConsent">
                        <label class="custom-control-label text-muted small" for="rememberConsent">
                            Remember my choice and don't ask again on this device
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="btnRunLocalOnly">
                        <i class="fas fa-desktop mr-1"></i> Run Locally Only
                    </button>
                    <button type="button" class="btn btn-primary" id="btnRunWithShare" disabled>
                        <i class="fas fa-paper-plane mr-1"></i> Run & Share for Optimization
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Platform Update Manager (Root Admin Only) -->
    @include('superadmin._card_updater')
</div>
@endsection

@section('css')
<style>
    .diag-item { border-left: 4px solid #ccc; padding-left: 15px; margin-bottom: 20px; }
    .diag-item.pass { border-left-color: #28a745; }
    .diag-item.fail { border-left-color: #dc3545; }
    .diag-item.warning { border-left-color: #ffc107; }
    .diag-fix { background: #f8f9fa; border: 1px dashed #ccc; padding: 10px; border-radius: 4px; margin-top: 10px; font-family: monospace; }
</style>
@stop

@section('js')
<script>
    $(function () { $('[data-toggle="tooltip"]').tooltip(); });

    function copyToClipboard(elementId) {
        var copyText = document.getElementById(elementId);
        copyText.select();
        copyText.setSelectionRange(0, 99999);
        document.execCommand("copy");
        alert("Link copied to clipboard: " + copyText.value);
    }

    // Initialize Chart.js Database Footprint Doughnut
    if(document.getElementById('dbChart')) {
        var dbStatsSize = {{ $dbStats['size_mb'] ?? 0 }};
        var dbFreeSpace = {{ max(100, (floatval(str_replace(' GB', '', $serverStats['diskTotal'])) * 1024) - $dbStats['size_mb']) }};
        
        var donutChartCanvas = $('#dbChart').get(0).getContext('2d');
        var donutData = {
          labels: [
              'Database Core (MB)', 
              'File System / Free (MB)'
          ],
          datasets: [
            {
              data: [dbStatsSize, dbFreeSpace],
              backgroundColor : ['#007bff', '#e9ecef'],
              hoverBackgroundColor: ['#0056b3', '#ced4da']
            }
          ]
        };
        var donutOptions = {
          maintainAspectRatio : false,
          responsive : true,
          cutoutPercentage: 70,
          cutout: '70%',
          legend: {
            display: false
          }
        };

        new Chart(donutChartCanvas, {
          type: 'doughnut',
          data: donutData,
          options: donutOptions
        });
    }

    // =========================================================================
    // DIAGNOSTICS WITH CONSENT MODAL
    // =========================================================================

    // Enable share button only when consent checkbox is checked
    document.getElementById('diagConsentCheck').addEventListener('change', function() {
        document.getElementById('btnRunWithShare').disabled = !this.checked;
    });

    // Main diagnostics button click — show consent modal or run directly
    document.getElementById('btn-run-diagnostics').addEventListener('click', function() {
        // Check if consent was previously remembered
        var rememberedConsent = localStorage.getItem('diagnosticsConsent');
        if (rememberedConsent === 'share') {
            executeDiagnostics(true);
        } else if (rememberedConsent === 'local') {
            executeDiagnostics(false);
        } else {
            // Show consent modal
            $('#diagnosticsConsentModal').modal('show');
        }
    });

    // "Run Locally Only" button
    document.getElementById('btnRunLocalOnly').addEventListener('click', function() {
        if (document.getElementById('rememberConsent').checked) {
            localStorage.setItem('diagnosticsConsent', 'local');
        }
        $('#diagnosticsConsentModal').modal('hide');
        executeDiagnostics(false);
    });

    // "Run & Share for Optimization" button
    document.getElementById('btnRunWithShare').addEventListener('click', function() {
        if (document.getElementById('rememberConsent').checked) {
            localStorage.setItem('diagnosticsConsent', 'share');
        }
        $('#diagnosticsConsentModal').modal('hide');
        executeDiagnostics(true);
    });

    /**
     * Execute the diagnostics AJAX call.
     * @param {boolean} shareAnalytics - Whether to send data to tracking server
     */
    function executeDiagnostics(shareAnalytics) {
        const btn = document.getElementById('btn-run-diagnostics');
        const loading = document.getElementById('diagnostics-loading');
        const resultsContainer = document.getElementById('diagnostics-results-container');
        const list = document.getElementById('diagnostics-list');
        const timestamp = document.getElementById('diag-timestamp');

        // Reset UI
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Running...';
        resultsContainer.style.display = 'none';
        list.innerHTML = '';
        loading.style.display = 'block';
        document.getElementById('tracking-thankyou').style.display = 'none';
        document.getElementById('version-update-banner').style.display = 'none';

        fetch('{{ route('superadmin.server-status.run-diagnostics') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                share_analytics: shareAnalytics,
                consent_version: '1.0'
            })
        })
        .then(response => response.json())
        .then(data => {
            loading.style.display = 'none';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics Again';

            if(data.success) {
                timestamp.innerText = data.timestamp;
                resultsContainer.style.display = 'block';

                // Render diagnostic items
                data.diagnostics.forEach(diag => {
                    let icon = '';
                    let textColor = '';
                    if(diag.status === 'pass') {
                        icon = '<i class="fas fa-check-circle text-success mr-2"></i>';
                        textColor = 'text-success';
                    } else if(diag.status === 'fail') {
                        icon = '<i class="fas fa-times-circle text-danger mr-2"></i>';
                        textColor = 'text-danger';
                    } else {
                        icon = '<i class="fas fa-exclamation-triangle text-warning mr-2"></i>';
                        textColor = 'text-warning';
                    }

                    let fixHtml = '';
                    if(diag.action_btn) {
                        fixHtml = `
                            <div class="diag-fix mt-2">
                                <p class="text-muted mb-2"><i class="fas fa-wrench mr-1"></i> ${diag.fix_text}</p>
                                <button class="btn btn-sm btn-outline-danger btn-autofix" data-url="${diag.action_url}">
                                    ${diag.action_btn}
                                </button>
                            </div>
                        `;
                    } else if(diag.fix_text && diag.status !== 'pass') {
                        fixHtml = `<div class="diag-fix text-danger"><strong><i class="fas fa-hand-paper mr-1"></i> Manual Action Required:</strong> <br>${diag.fix_text}</div>`;
                    }

                    list.innerHTML += `
                        <div class="diag-item ${diag.status}">
                            <h6 class="font-weight-bold mb-1 ${textColor}">${icon} ${diag.name} <small class="text-muted float-right">${diag.category}</small></h6>
                            <p class="mb-0 text-muted">${diag.message}</p>
                            ${fixHtml}
                        </div>
                    `;
                });

                // Attach autofix listeners
                document.querySelectorAll('.btn-autofix').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        runAutoFix(this);
                    });
                });

                // Show tracking thank-you banner
                if (shareAnalytics && data.tracking_status === 'sent') {
                    document.getElementById('tracking-thankyou').style.display = 'block';
                }

                // Show version update banner
                if (data.version_status === 'update_available' && data.latest_version) {
                    document.getElementById('current-version').innerText = '{{ config("app.version", "2.9.7") }}';
                    document.getElementById('latest-version').innerText = data.latest_version;
                    document.getElementById('version-update-banner').style.display = 'block';
                }

            } else {
                alert('Failed to retrieve diagnostics.');
            }
        })
        .catch(error => {
            loading.style.display = 'none';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics';
            alert('A server error occurred during diagnostics. Check your Laravel logs.');
        });
    }

    // Helper function to hit the AutoFix endpoints
    function runAutoFix(btnElement) {
        const url = btnElement.getAttribute('data-url');
        const originalText = btnElement.innerHTML;
        
        btnElement.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Fixing...';
        btnElement.disabled = true;

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                btnElement.innerHTML = '<i class="fas fa-check mr-1"></i> Fixed!';
                btnElement.classList.replace('btn-outline-danger', 'btn-success');
                setTimeout(() => {
                    document.getElementById('btn-run-diagnostics').click();
                }, 1000);
            } else {
                alert("Auto-Fix Failed: " + data.message);
                btnElement.innerHTML = originalText;
                btnElement.disabled = false;
            }
        })
        .catch(err => {
            alert("Network Error during Auto-Fix.");
            btnElement.innerHTML = originalText;
            btnElement.disabled = false;
        });
    }
</script>
@stop