@extends('adminlte::page')

@section('title', 'Server Health')

@section('content_header')
    <h1><i class="fas fa-heartbeat text-danger mr-2"></i>Server Health</h1>
@stop

@section('content')
@php
    $isRootAdmin = auth()->user() && auth()->user()->user_type === 'superadmin' && !auth()->user()->is_restricted_admin;

    $statusBadge = function (string $status): array {
        return match ($status) {
            'ok' => ['badge-success', 'fa-check-circle', 'Healthy'],
            'warning' => ['badge-warning', 'fa-exclamation-triangle', 'Warning'],
            'failed', 'crashed' => ['badge-danger', 'fa-times-circle', 'Failing'],
            'skipped' => ['badge-secondary', 'fa-forward', 'Skipped'],
            default => ['badge-secondary', 'fa-question-circle', ucfirst($status)],
        };
    };
@endphp
<div class="container-fluid">

    {{-- ============ Server vital signs ============ --}}
    <div class="row pt-2">
        <div class="col-lg-3 col-6">
            <div class="shc-vital">
                <div class="shc-vital-ico bg-info"><i class="fas fa-microchip"></i></div>
                <div class="shc-vital-body">
                    <div class="shc-vital-label">CPU Load</div>
                    <div class="shc-vital-value">{{ $serverStats['cpuLoad'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shc-vital">
                <div class="shc-vital-ico bg-danger"><i class="fas fa-memory"></i></div>
                <div class="shc-vital-body">
                    <div class="shc-vital-label">RAM Usage</div>
                    @if($serverStats['memoryUsage'] === null)
                        <div class="shc-vital-value text-muted" style="font-size:16px;">Not measurable</div>
                    @else
                        <div class="shc-vital-value">{{ $serverStats['memoryUsage'] }}%</div>
                        <div class="progress shc-vital-bar"><div class="progress-bar bg-danger" style="width: {{ $serverStats['memoryUsage'] }}%"></div></div>
                        <div class="shc-vital-sub">{{ $serverStats['totalRam'] }} total</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shc-vital">
                <div class="shc-vital-ico bg-warning"><i class="fas fa-hdd"></i></div>
                <div class="shc-vital-body">
                    <div class="shc-vital-label">Storage</div>
                    <div class="shc-vital-value">{{ $serverStats['diskUsage'] }}%</div>
                    <div class="progress shc-vital-bar"><div class="progress-bar bg-warning" style="width: {{ $serverStats['diskUsage'] }}%"></div></div>
                    <div class="shc-vital-sub">{{ $serverStats['diskUsed'] }} of {{ $serverStats['diskTotal'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shc-vital">
                <div class="shc-vital-ico bg-primary"><i class="fab fa-php"></i></div>
                <div class="shc-vital-body">
                    <div class="shc-vital-label">PHP Version</div>
                    <div class="shc-vital-value">{{ $serverStats['phpVersion'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Summary strip ============ --}}
    <div class="row pt-2">
        <div class="col-lg-4 col-md-6">
            @php
                $overall = 'unknown';
                if ($checkResults !== null) {
                    $statuses = $checkResults->storedCheckResults->pluck('status');
                    $overall = $statuses->contains(fn ($s) => in_array($s, ['failed', 'crashed'], true))
                        ? 'failing'
                        : ($statuses->contains('warning') ? 'warning' : 'healthy');
                }
            @endphp
            <x-adminlte-info-box title="Self-Tests"
                text="{{ ['healthy' => 'All systems healthy', 'warning' => 'Warnings found', 'failing' => 'Problems detected', 'unknown' => 'Never run yet'][$overall] }}"
                icon="fas fa-stethoscope {{ ['healthy' => 'text-success', 'warning' => 'text-warning', 'failing' => 'text-danger', 'unknown' => 'text-muted'][$overall] }}"
                theme="gradient-light"/>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-adminlte-info-box title="Hosting Compatibility"
                text="{{ $compatibility['summary']['fail'] > 0 ? $compatibility['summary']['fail'] . ' blocking issues' : ($compatibility['summary']['warn'] > 0 ? $compatibility['summary']['warn'] . ' recommendations' : 'Fully compatible') }}"
                icon="fas fa-plug {{ $compatibility['summary']['fail'] > 0 ? 'text-danger' : ($compatibility['summary']['warn'] > 0 ? 'text-warning' : 'text-success') }}"
                theme="gradient-light"/>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-adminlte-info-box title="Log Files"
                text="{{ count($logFiles) }} files ({{ collect($logFiles)->sum('size') > 0 ? round(collect($logFiles)->sum('size') / 1024 / 1024, 1) . ' MB' : 'empty' }})"
                icon="fas fa-file-medical-alt text-info"
                theme="gradient-light"/>
        </div>
    </div>

    {{-- ============ Tabs ============ --}}
    <div class="card">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#tab-overview" role="tab"><i class="fas fa-database mr-1"></i> Overview</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tab-checks" role="tab"><i class="fas fa-stethoscope mr-1"></i> Self-Tests</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tab-compat" role="tab"><i class="fas fa-plug mr-1"></i> Compatibility Matrix</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tab-maintenance" role="tab"><i class="fas fa-tools mr-1"></i> Maintenance</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tab-diagnostics" role="tab"><i class="fas fa-magic mr-1"></i> Diagnostics</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tab-logs" role="tab"><i class="fas fa-file-medical-alt mr-1"></i> Log Explorer</a></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">

                {{-- ============ TAB: Overview (server + database vital signs) ============ --}}
                <div class="tab-pane fade show active" id="tab-overview" role="tabpanel">
                    <div class="row">
                        {{-- MySQL Health & Footprint --}}
                        <div class="col-lg-6">
                            <h6 class="text-uppercase text-muted mb-3" style="letter-spacing:1px;"><i class="fas fa-database text-primary mr-1"></i> Database Health &amp; Footprint</h6>
                            <table class="table table-sm">
                                <tr><td class="text-muted">Engine</td><td class="text-right font-weight-bold">{{ $dbStats['version'] }}</td></tr>
                                <tr><td class="text-muted">Active Database</td><td class="text-right font-weight-bold">{{ $dbStats['name'] }}</td></tr>
                                <tr><td class="text-muted">Total Storage Size</td><td class="text-right"><span class="badge badge-info p-2">{{ $dbStats['size_mb'] }} MB</span></td></tr>
                                <tr><td class="text-muted">Estimated Rows</td><td class="text-right"><span class="badge badge-secondary p-2">≈ {{ number_format((int) $dbStats['total_rows']) }}</span></td></tr>
                                <tr><td class="text-muted">Status</td><td class="text-right">
                                    @if($dbStats['status'] === 'online')<span class="badge badge-success">Online</span>@else<span class="badge badge-danger">Offline</span>@endif
                                </td></tr>
                            </table>
                        </div>

                        {{-- Traffic Capacity Estimator --}}
                        <div class="col-lg-6">
                            <h6 class="text-uppercase text-muted mb-3" style="letter-spacing:1px;"><i class="fas fa-tachometer-alt text-success mr-1"></i> Traffic Capacity Estimator</h6>
                            @if($capacityStats['available'] ?? false)
                                <div class="row text-center mb-2">
                                    <div class="col-6">
                                        <div class="h3 text-success mb-0">{{ number_format($capacityStats['max_rps']) }}</div>
                                        <div class="small text-muted text-uppercase">Max Requests / sec</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="h3 text-info mb-0">{{ number_format($capacityStats['max_concurrent_users']) }}</div>
                                        <div class="small text-muted text-uppercase">Concurrent Users</div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between small"><span>RAM Capacity Pressure</span><span>{{ $capacityStats['current_ram_percent'] }}% used</span></div>
                                <div class="progress" style="height:18px;">
                                    <div class="progress-bar progress-bar-striped {{ $capacityStats['current_ram_percent'] > 85 ? 'bg-danger' : ($capacityStats['current_ram_percent'] > 60 ? 'bg-warning' : 'bg-success') }}"
                                         style="width: {{ $capacityStats['current_ram_percent'] }}%">{{ $capacityStats['load_factor'] }}</div>
                                </div>
                                <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Theoretical guide only — Laravel needs ~{{ $capacityStats['request_cost_mb'] }}MB of memory per action.</small>
                            @else
                                <div class="alert alert-secondary mb-0"><i class="fas fa-info-circle mr-1"></i>RAM is not measurable on this server, so a capacity estimate can't be calculated (this is normal on some shared hosts).</div>
                            @endif
                        </div>
                    </div>

                    {{-- Installed PHP Extensions --}}
                    <h6 class="text-uppercase text-muted mt-4 mb-2" style="letter-spacing:1px;"><i class="fas fa-puzzle-piece mr-1"></i> Installed PHP Extensions ({{ count($serverStats['extensions']) }})</h6>
                    <div>
                        @foreach($serverStats['extensions'] as $ext)
                            <span class="badge badge-light border mb-1" style="font-size:12px;">{{ $ext }}</span>
                        @endforeach
                    </div>
                </div>

                {{-- ============ TAB 1: Self-Tests ============ --}}
                <div class="tab-pane fade" id="tab-checks" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                        <p class="text-muted mb-2 mr-3">
                            Automatic self-tests run every 30 minutes via the scheduler and check the database, cache,
                            disk space, cron scheduler and PHP extensions.
                            @if($checkResults !== null)
                                Last run: <strong>{{ \Carbon\Carbon::parse($checkResults->finishedAt)->diffForHumans() }}</strong>
                            @endif
                        </p>
                        <button type="button" class="btn btn-primary btn-sm mb-2" id="btn-run-checks">
                            <i class="fas fa-play mr-1"></i> Run Now
                        </button>
                    </div>

                    @if ($checkResults === null || $checkResults->storedCheckResults->isEmpty())
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle mr-1"></i>
                            Self-tests have never run on this server. Click <strong>Run Now</strong> above, and make sure
                            your hosting cron is configured (see the scheduler guide on the Server &amp; Updates page) so
                            they keep running automatically.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 130px">Status</th>
                                        <th>Check</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($checkResults->storedCheckResults as $result)
                                        @php [$badgeClass, $badgeIcon, $badgeText] = $statusBadge($result->status); @endphp
                                        <tr>
                                            <td><span class="badge {{ $badgeClass }}"><i class="fas {{ $badgeIcon }} mr-1"></i>{{ $badgeText }}</span></td>
                                            <td class="font-weight-bold">{{ $result->label ?: $result->name }}</td>
                                            <td class="text-muted">{{ $result->notificationMessage ?: ($result->shortSummary ?: 'OK') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- ============ TAB 2: Compatibility Matrix ============ --}}
                <div class="tab-pane fade" id="tab-compat" role="tabpanel">
                    <p class="text-muted">
                        Everything this software needs from your hosting environment, checked live.
                        A <span class="badge badge-danger">Fail</span> row means a feature is broken until fixed;
                        a <span class="badge badge-warning">Warn</span> row is a recommendation.
                        Each row tells you exactly what to ask your hosting provider — no technical knowledge needed.
                    </p>

                    @foreach (collect($compatibility['rows'])->groupBy('group') as $group => $rows)
                        <h6 class="text-uppercase text-muted mt-4 mb-2" style="letter-spacing: 1px;">{{ $group }}</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td style="width: 90px">
                                                @if ($row['status'] === 'pass')
                                                    <span class="badge badge-success">Pass</span>
                                                @elseif ($row['status'] === 'warn')
                                                    <span class="badge badge-warning">Warn</span>
                                                @else
                                                    <span class="badge badge-danger">Fail</span>
                                                @endif
                                            </td>
                                            <td style="width: 220px" class="font-weight-bold">{{ $row['name'] }}</td>
                                            <td class="text-muted small">
                                                Required: {{ $row['required'] }}<br>
                                                Found: <strong>{{ $row['actual'] }}</strong>
                                                @if ($row['fix'] !== '')
                                                    <div class="mt-1 text-dark"><i class="fas fa-wrench text-primary mr-1"></i>{{ $row['fix'] }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>

                {{-- ============ TAB: Maintenance ============ --}}
                <div class="tab-pane fade" id="tab-maintenance" role="tabpanel">
                    <div class="row">
                        {{-- Storage link status --}}
                        <div class="col-lg-6 mb-3">
                            <h6 class="text-uppercase text-muted mb-2" style="letter-spacing:1px;"><i class="fas fa-link mr-1"></i> Media Storage Link</h6>
                            @if($storageIsLinked)
                                <div class="alert alert-success mb-0"><i class="fas fa-check-circle mr-1"></i> <strong>Linked &amp; active.</strong> Uploaded files (logos, photos, documents) are reachable.</div>
                            @else
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Not linked.</strong> Uploaded files will be broken until the storage link is created.
                                </div>
                                <form action="{{ route('superadmin.server-status.storage-link') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-link mr-1"></i> Create Storage Link Now</button>
                                </form>
                            @endif
                        </div>

                        {{-- Quick maintenance actions --}}
                        <div class="col-lg-6 mb-3">
                            <h6 class="text-uppercase text-muted mb-2" style="letter-spacing:1px;"><i class="fas fa-tools mr-1"></i> Quick Maintenance</h6>
                            <p class="small text-muted">Clear caches or force scheduled jobs to run right now.</p>
                            <div class="d-flex flex-wrap" style="gap:8px;">
                                <form action="{{ route('superadmin.server-status.clear-cache') }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm"><i class="fas fa-broom mr-1"></i> Clear View/App Cache</button>
                                </form>
                                <form action="{{ route('superadmin.server-status.clear-config') }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-outline-info btn-sm"><i class="fas fa-cogs mr-1"></i> Clear Config Cache</button>
                                </form>
                                <form action="{{ route('superadmin.server-status.run-scheduler') }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm"><i class="fas fa-clock mr-1"></i> Run Scheduler</button>
                                </form>
                                <form action="{{ route('superadmin.server-status.process-biometric') }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-fingerprint mr-1"></i> Process Biometric Logs</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Cron instructions --}}
                    <h6 class="text-uppercase text-muted mt-2 mb-2" style="letter-spacing:1px;"><i class="fas fa-clock mr-1"></i> Scheduled Tasks (Cron)</h6>
                    <p class="small text-muted mb-1">Add this single cron entry in cPanel so automated tasks (attendance, notifications, subscription checks) keep running:</p>
                    <div class="bg-light p-2 rounded border mb-2" style="font-family:monospace;font-size:.85em;overflow-x:auto;white-space:nowrap;">
                        * * * * * cd {{ base_path() }} &amp;&amp; {{ PHP_BINARY }} artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1
                    </div>
                    <p class="small text-muted mb-1">Shared hosting without SSH cron can use an HTTP cron instead:</p>
                    <div class="bg-light p-2 rounded border" style="font-family:monospace;font-size:.85em;overflow-x:auto;white-space:nowrap;">
                        wget -q -O - "{{ url('/run-scheduler-jobs-8a7b3c9d1e5f') }}" &gt;&gt; /dev/null 2&gt;&amp;1
                    </div>

                    {{-- File permissions & security hardening --}}
                    @php
                        $isWindows = DIRECTORY_SEPARATOR === '\\';
                        // The user PHP runs as right now — on the server this is the
                        // web user (e.g. www), which is what chown should target.
                        $webUser = function_exists('posix_geteuid') && function_exists('posix_getpwuid')
                            ? (posix_getpwuid(posix_geteuid())['name'] ?? 'www')
                            : get_current_user();
                        $envPerms  = @fileperms(base_path('.env'));
                        $envOctal  = $envPerms !== false ? substr(sprintf('%o', $envPerms), -3) : null;
                        $envLocked = $isWindows || $envOctal === '600' || $envOctal === '400';
                        $storageWritable   = is_writable(storage_path());
                        $bootstrapWritable = is_writable(base_path('bootstrap/cache'));
                    @endphp
                    <h6 class="text-uppercase text-muted mt-4 mb-2" style="letter-spacing:1px;"><i class="fas fa-shield-alt mr-1"></i> File Permissions &amp; Security</h6>

                    <div class="d-flex flex-wrap mb-2" style="gap:8px;">
                        <span class="badge badge-{{ $storageWritable ? 'success' : 'danger' }} p-2">
                            <i class="fas fa-{{ $storageWritable ? 'check' : 'times' }} mr-1"></i> storage/ writable
                        </span>
                        <span class="badge badge-{{ $bootstrapWritable ? 'success' : 'danger' }} p-2">
                            <i class="fas fa-{{ $bootstrapWritable ? 'check' : 'times' }} mr-1"></i> bootstrap/cache writable
                        </span>
                        <span class="badge badge-{{ $envLocked ? 'success' : 'warning' }} p-2">
                            <i class="fas fa-{{ $envLocked ? 'lock' : 'lock-open' }} mr-1"></i>
                            .env permissions: {{ $isWindows ? 'n/a (Windows)' : ($envOctal ?? 'unknown') }}{{ !$envLocked && $envOctal ? ' — should be 600' : '' }}
                        </span>
                        <a href="{{ url('/.env') }}" target="_blank" rel="noopener" class="badge badge-info p-2" style="text-decoration:none;"
                           title="Must show 403/404. If you can read the file contents, your web server is exposing secrets — fix immediately and rotate keys.">
                            <i class="fas fa-external-link-alt mr-1"></i> Test /.env is blocked
                        </a>
                    </div>

                    <p class="small text-muted mb-1">
                        Run this once after every install or migration (as <code>root</code> over SSH) — it sets the ownership and the only
                        safe permission set Laravel needs. <strong>Never use 777.</strong>
                    </p>
                    <div class="bg-light p-2 rounded border mb-2 position-relative" style="font-family:monospace;font-size:.85em;overflow-x:auto;">
                        <button type="button" class="btn btn-outline-secondary btn-xs position-absolute" style="top:6px;right:6px;padding:1px 8px;font-size:.8em;"
                                onclick="navigator.clipboard.writeText(document.getElementById('perm-cmds').innerText).then(()=>{this.innerText='Copied!';setTimeout(()=>this.innerText='Copy',1500);})">Copy</button>
<pre id="perm-cmds" class="mb-0" style="white-space:pre;">SITE={{ base_path() }}
chown -R {{ $webUser }}:{{ $webUser }} $SITE
find $SITE -type d -exec chmod 755 {} +
find $SITE -type f -exec chmod 644 {} +
chmod -R 775 $SITE/storage $SITE/bootstrap/cache
chmod 600 $SITE/.env
chmod 755 $SITE/artisan</pre>
                    </div>

                    <ul class="small text-muted mb-0 pl-3">
                        <li>Run artisan commands as the web user (<code>sudo -u {{ $webUser }} php artisan config:cache</code>) — running them as root makes cache files the web user can't refresh.</li>
                        <li>The queue worker (Supervisor) should also run as <code>{{ $webUser }}</code>, not root, or job-created files in <code>storage/</code> get the wrong owner.</li>
                        <li>"Test /.env is blocked" above must show an error page — if you ever see the file's contents, the web server config is exposing secrets: block dotfiles and rotate APP_KEY, DB and API credentials.</li>
                    </ul>

                    {{-- Web server config: private media exclusion --}}
                    <h6 class="text-uppercase text-muted mt-4 mb-2" style="letter-spacing:1px;"><i class="fas fa-server mr-1"></i> Web Server Config — Private Media (Critical)</h6>
                    <div class="d-flex flex-wrap mb-2" style="gap:8px;">
                        <span class="badge badge-secondary p-2"><i class="fas fa-microchip mr-1"></i> Detected server: {{ request()->server('SERVER_SOFTWARE') ?: 'unknown' }}</span>
                        <a href="{{ url('/media/private/__config_test__.png') }}" target="_blank" rel="noopener" class="badge badge-info p-2" style="text-decoration:none;"
                           title="Must show a Laravel error/403 page (styled), NOT a plain web-server 404. A bare Nginx/Apache 404 means private media requests never reach Laravel.">
                            <i class="fas fa-external-link-alt mr-1"></i> Test private-media routing
                        </a>
                    </div>
                    <p class="small text-muted mb-2">
                        Private files (student documents, certificates, ID cards) live in <code>storage/app/private</code> and are served through Laravel
                        via signed <code>/media/private/…</code> URLs — there is no physical file under <code>public/</code>. Standard static-file caching rules
                        (aaPanel, CyberPanel and most default configs) intercept image/PDF extensions and return <strong>404 before Laravel runs</strong>.
                        The exclusion below must sit <strong>above</strong> any static caching rules.
                    </p>

                    <p class="small text-muted mb-1"><strong>Nginx</strong> — add as the <em>first</em> location block (the <code>^~</code> modifier makes it win over regex cache rules):</p>
                    <div class="bg-light p-2 rounded border mb-2 position-relative" style="font-family:monospace;font-size:.85em;overflow-x:auto;">
                        <button type="button" class="btn btn-outline-secondary btn-xs position-absolute" style="top:6px;right:6px;padding:1px 8px;font-size:.8em;"
                                onclick="navigator.clipboard.writeText(document.getElementById('nginx-media-cmds').innerText).then(()=>{this.innerText='Copied!';setTimeout(()=>this.innerText='Copy',1500);})">Copy</button>
<pre id="nginx-media-cmds" class="mb-0" style="white-space:pre;"># 1. CRITICAL: private media must route through Laravel — never served as static files
location ^~ /media/private/ {
    try_files $uri $uri/ /index.php?$query_string;
}

# 2. Main Laravel routing
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

# 3. Static caching MUST come after the exclusion above
location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
    expires 30d;
    access_log off;
}</pre>
                    </div>
                    <p class="small text-muted mb-1"><strong>Laravel Octane</strong> — proxy the block to the Octane port instead:</p>
                    <div class="bg-light p-2 rounded border mb-2 position-relative" style="font-family:monospace;font-size:.85em;overflow-x:auto;">
                        <button type="button" class="btn btn-outline-secondary btn-xs position-absolute" style="top:6px;right:6px;padding:1px 8px;font-size:.8em;"
                                onclick="navigator.clipboard.writeText(document.getElementById('octane-media-cmds').innerText).then(()=>{this.innerText='Copied!';setTimeout(()=>this.innerText='Copy',1500);})">Copy</button>
<pre id="octane-media-cmds" class="mb-0" style="white-space:pre;">location ^~ /media/private/ {
    proxy_pass http://127.0.0.1:8000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}</pre>
                    </div>
                    <p class="small text-muted mb-1"><strong>Apache</strong> — force private media through Laravel at the <em>top</em> of <code>public/.htaccess</code> (before all other rewrite rules):</p>
                    <div class="bg-light p-2 rounded border mb-2 position-relative" style="font-family:monospace;font-size:.85em;overflow-x:auto;">
                        <button type="button" class="btn btn-outline-secondary btn-xs position-absolute" style="top:6px;right:6px;padding:1px 8px;font-size:.8em;"
                                onclick="navigator.clipboard.writeText(document.getElementById('apache-media-cmds').innerText).then(()=>{this.innerText='Copied!';setTimeout(()=>this.innerText='Copy',1500);})">Copy</button>
<pre id="apache-media-cmds" class="mb-0" style="white-space:pre;">RewriteEngine On

# CRITICAL: force private media through Laravel (before all other rules)
RewriteCond %{REQUEST_URI} ^/media/private/
RewriteRule ^ index.php [L]</pre>
                    </div>
                    <ul class="small text-muted mb-0 pl-3">
                        <li>After editing Nginx: <code>sudo nginx -t &amp;&amp; sudo nginx -s reload</code>. After editing Apache: <code>sudo systemctl restart apache2</code> (or <code>httpd</code>).</li>
                        <li>Symptom of a missing exclusion: logos and public images load fine, but student documents / generated ID cards / certificates return 404.</li>
                        <li>"Test private-media routing" above must show a styled Laravel error page — a bare web-server 404 page means requests are being swallowed before reaching the app.</li>
                    </ul>
                </div>

                {{-- ============ TAB: Diagnostics (Smart Troubleshooter) ============ --}}
                <div class="tab-pane fade" id="tab-diagnostics" role="tabpanel">
                    <p class="lead text-muted">Having issues with your installation? Run an instant deep analysis of your server environment, permissions, database, and background processes — with one-click fixes for common problems.</p>
                    <button id="btn-run-diagnostics" class="btn btn-danger shadow-sm">
                        <i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics
                    </button>

                    <div id="diagnostics-loading" class="mt-4" style="display: none;">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                            <p>Analyzing system architecture and configuration...</p>
                        </div>
                    </div>

                    <div id="tracking-thankyou" class="alert alert-success alert-dismissible fade show mt-4" style="display: none;">
                        <strong><i class="fas fa-rocket mr-1"></i> Thanks for contributing!</strong>
                        Your server profile has been added to our optimization database.
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>

                    <div id="version-update-banner" class="alert alert-warning alert-dismissible fade show mt-4" style="display: none;">
                        <strong><i class="fas fa-arrow-circle-up mr-1"></i> Update Available!</strong>
                        You are running <strong>v<span id="current-version"></span></strong>.
                        Latest version is <strong>v<span id="latest-version"></span></strong>.
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>

                    <div id="diagnostics-results-container" class="mt-4" style="display: none;">
                        <h5 class="border-bottom pb-2 mb-3">Diagnostic Results (Generated <span id="diag-timestamp"></span>)</h5>
                        <div id="diagnostics-list"></div>
                    </div>
                </div>

                {{-- ============ TAB 3: Log Explorer ============ --}}
                <div class="tab-pane fade" id="tab-logs" role="tabpanel">
                    <div class="form-row align-items-end mb-3">
                        <div class="form-group col-md-4 mb-2">
                            <label class="small text-muted mb-1">Log file</label>
                            <select class="form-control form-control-sm" id="log-file">
                                @forelse ($logFiles as $file)
                                    <option value="{{ $file['name'] }}">{{ $file['name'] }} — {{ $file['size_human'] }} ({{ $file['modified'] }})</option>
                                @empty
                                    <option value="">No log files found</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="form-group col-md-2 mb-2">
                            <label class="small text-muted mb-1">Level</label>
                            <select class="form-control form-control-sm" id="log-level">
                                <option value="all">All levels</option>
                                <option value="error" selected>Errors</option>
                                <option value="warning">Warnings</option>
                                <option value="info">Info / Debug</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3 mb-2">
                            <label class="small text-muted mb-1">Search (text or Error ID, e.g. ERR-X7Q4R7S2)</label>
                            <input type="text" class="form-control form-control-sm" id="log-search" placeholder="Search...">
                        </div>
                        <div class="form-group col-md-3 mb-2 text-right">
                            <button class="btn btn-primary btn-sm" id="btn-log-load"><i class="fas fa-search mr-1"></i> View</button>
                            <button class="btn btn-outline-secondary btn-sm" id="btn-log-download"><i class="fas fa-download"></i></button>
                            @if ($isRootAdmin)
                                <button class="btn btn-outline-danger btn-sm" id="btn-log-delete" title="Delete this log file"><i class="fas fa-trash"></i></button>
                            @endif
                        </div>
                    </div>

                    <div id="log-status" class="text-muted small mb-2"></div>

                    <div id="log-entries"></div>

                    <div class="text-center mt-3">
                        <button class="btn btn-outline-primary btn-sm d-none" id="btn-log-more">
                            <i class="fas fa-history mr-1"></i> Load older entries
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Diagnostics consent modal (used by the Diagnostics tab) --}}
    <div class="modal fade" id="diagnosticsConsentModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-rocket mr-2"></i>Help Us Build the Perfect Update for Your Server</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong><i class="fas fa-lightbulb mr-1"></i> Why share diagnostics?</strong><br>
                        By sharing anonymous system specs, we can fine-tune future updates specifically for setups like yours — better memory handling, faster queries, and PHP version-specific patches.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-check-circle text-success mr-1"></i> We collect:</h6>
                            <ul class="list-unstyled small">
                                <li class="mb-1">✓ Domain name &amp; ERP version</li>
                                <li class="mb-1">✓ PHP &amp; MySQL version numbers</li>
                                <li class="mb-1">✓ Server RAM / Storage usage</li>
                                <li class="mb-1">✓ Total schools &amp; users (count only)</li>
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
                        <label class="custom-control-label" for="diagConsentCheck"><strong>Yes, share anonymous diagnostics</strong> to help improve performance for my server configuration.</label>
                    </div>
                    <div class="custom-control custom-checkbox mt-2">
                        <input type="checkbox" class="custom-control-input" id="rememberConsent">
                        <label class="custom-control-label text-muted small" for="rememberConsent">Remember my choice and don't ask again on this device</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="btnRunLocalOnly"><i class="fas fa-desktop mr-1"></i> Run Locally Only</button>
                    <button type="button" class="btn btn-primary" id="btnRunWithShare" disabled><i class="fas fa-paper-plane mr-1"></i> Run &amp; Share for Optimization</button>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .shc-vital { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid #eef1f5; border-radius:12px; padding:14px 16px; margin-bottom:15px; box-shadow:0 2px 8px rgba(20,30,50,.04); height:calc(100% - 15px); }
    .shc-vital-ico { width:44px; height:44px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:19px; color:#fff; flex-shrink:0; }
    .shc-vital-body { flex:1; min-width:0; }
    .shc-vital-label { font-size:12.5px; color:#8a95a5; font-weight:500; }
    .shc-vital-value { font-size:22px; font-weight:700; color:#2c3038; line-height:1.15; }
    .shc-vital-bar { height:6px; margin:5px 0 2px; border-radius:4px; }
    .shc-vital-sub { font-size:11px; color:#a0a8b4; }
    .diag-item { border-left: 4px solid #ccc; padding-left: 15px; margin-bottom: 20px; }
    .diag-item.pass { border-left-color: #28a745; }
    .diag-item.fail { border-left-color: #dc3545; }
    .diag-item.warning { border-left-color: #ffc107; }
    .diag-fix { background: #f8f9fa; border: 1px dashed #ccc; padding: 10px; border-radius: 4px; margin-top: 10px; }
    .log-entry { border-left: 3px solid #ccc; padding: .4rem .75rem; margin-bottom: .4rem; background: #f8f9fa; border-radius: 0 4px 4px 0; }
    .log-entry.level-error { border-left-color: #dc3545; }
    .log-entry.level-warning { border-left-color: #ffc107; }
    .log-entry.level-info { border-left-color: #17a2b8; }
    .log-entry .log-message { font-family: monospace; font-size: .85rem; word-break: break-word; }
    .log-entry .log-detail { display: none; font-family: monospace; font-size: .75rem; white-space: pre-wrap; word-break: break-word; max-height: 300px; overflow-y: auto; background: #212529; color: #e9ecef; padding: .5rem; border-radius: 4px; margin-top: .4rem; }
    .log-entry.open .log-detail { display: block; }
    .log-entry .log-toggle { cursor: pointer; }
</style>
@stop

@section('js')
<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const URLS = {
        runChecks: '{{ route('superadmin.health.run-checks') }}',
        logView: '{{ route('superadmin.health.logs.view') }}',
        logDownload: '{{ route('superadmin.health.logs.download') }}',
        logDelete: '{{ route('superadmin.health.logs.delete') }}',
    };

    // Deep-linking: #tab-logs (etc.) in the URL opens that pill tab directly —
    // dashboard cards link straight to the Log Explorer this way.
    if (window.location.hash) {
        const tabLink = document.querySelector('a[data-toggle="pill"][href="' + window.location.hash + '"]');
        if (tabLink) $(tabLink).tab('show');
    }

    // ---------- Self-tests ----------
    const runBtn = document.getElementById('btn-run-checks');
    runBtn.addEventListener('click', function () {
        runBtn.disabled = true;
        runBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Running...';
        fetch(URLS.runChecks, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Self-tests failed to run.');
                    runBtn.disabled = false;
                    runBtn.innerHTML = '<i class="fas fa-play mr-1"></i> Run Now';
                }
            })
            .catch(() => {
                alert('Could not reach the server. Please try again.');
                runBtn.disabled = false;
                runBtn.innerHTML = '<i class="fas fa-play mr-1"></i> Run Now';
            });
    });

    // ---------- Log explorer ----------
    const fileSel = document.getElementById('log-file');
    const levelSel = document.getElementById('log-level');
    const searchInput = document.getElementById('log-search');
    const entriesBox = document.getElementById('log-entries');
    const statusBox = document.getElementById('log-status');
    const moreBtn = document.getElementById('btn-log-more');
    const loadBtn = document.getElementById('btn-log-load');
    const deleteBtn = document.getElementById('btn-log-delete');

    let nextCursor = null;
    let loading = false;

    function esc(s) {
        const div = document.createElement('div');
        div.textContent = s == null ? '' : String(s);
        return div.innerHTML;
    }

    function levelClass(level) {
        if (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'].includes(level)) return 'level-error';
        if (level === 'WARNING') return 'level-warning';
        return 'level-info';
    }

    function badgeClass(level) {
        if (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'].includes(level)) return 'badge-danger';
        if (level === 'WARNING') return 'badge-warning';
        return 'badge-info';
    }

    function renderEntries(entries) {
        entries.forEach(e => {
            const div = document.createElement('div');
            div.className = 'log-entry ' + levelClass(e.level);
            div.innerHTML =
                '<div class="log-toggle d-flex align-items-baseline flex-wrap">' +
                    '<span class="badge ' + badgeClass(e.level) + ' mr-2">' + esc(e.level) + '</span>' +
                    '<span class="text-muted small mr-2">' + esc(e.time) + '</span>' +
                    '<span class="log-message flex-grow-1">' + esc(e.message) + '</span>' +
                '</div>' +
                (e.detail ? '<div class="log-detail">' + esc(e.detail) + '</div>' : '');
            if (e.detail) {
                div.querySelector('.log-toggle').addEventListener('click', () => div.classList.toggle('open'));
            }
            entriesBox.appendChild(div);
        });
    }

    function loadLogs(reset) {
        if (loading || !fileSel.value) return;
        loading = true;
        statusBox.textContent = 'Loading...';

        if (reset) {
            entriesBox.innerHTML = '';
            nextCursor = null;
        }

        const params = new URLSearchParams({
            file: fileSel.value,
            level: levelSel.value,
            q: searchInput.value.trim(),
        });
        if (nextCursor !== null) params.set('cursor', nextCursor);

        fetch(URLS.logView + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                loading = false;
                if (!data.success) {
                    statusBox.textContent = data.message || 'Failed to load the log.';
                    return;
                }
                renderEntries(data.entries);
                nextCursor = data.next_cursor;
                moreBtn.classList.toggle('d-none', nextCursor === null);
                const total = entriesBox.children.length;
                statusBox.textContent = total === 0
                    ? 'No matching entries found in this file.'
                    : total + ' entries shown' + (nextCursor !== null ? ' — older entries available' : ' — end of file reached');
            })
            .catch(() => {
                loading = false;
                statusBox.textContent = 'Could not reach the server.';
            });
    }

    loadBtn.addEventListener('click', () => loadLogs(true));
    moreBtn.addEventListener('click', () => loadLogs(false));
    searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') loadLogs(true); });
    levelSel.addEventListener('change', () => loadLogs(true));
    fileSel.addEventListener('change', () => loadLogs(true));

    document.getElementById('btn-log-download').addEventListener('click', function () {
        if (!fileSel.value) return;
        window.location.href = URLS.logDownload + '?file=' + encodeURIComponent(fileSel.value);
    });

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            if (!fileSel.value) return;
            if (!confirm('Delete "' + fileSel.value + '" permanently? Error history in this file will be lost.')) return;

            fetch(URLS.logDelete, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ file: fileSel.value }),
            })
                .then(r => r.json())
                .then(data => {
                    alert(data.message || (data.success ? 'Deleted.' : 'Delete failed.'));
                    if (data.success) window.location.reload();
                })
                .catch(() => alert('Could not reach the server.'));
        });
    }

    // Auto-load the newest file when the logs tab is first opened
    let logsLoadedOnce = false;
    document.querySelector('a[href="#tab-logs"]').addEventListener('shown.bs.tab', autoload);
    document.querySelector('a[href="#tab-logs"]').addEventListener('click', () => setTimeout(autoload, 200));
    function autoload() {
        if (!logsLoadedOnce && fileSel.value) {
            logsLoadedOnce = true;
            loadLogs(true);
        }
    }
})();
</script>

<script>
// ===================== Smart Deployment Troubleshooter (Diagnostics tab) =====================
(function () {
    var runBtn = document.getElementById('btn-run-diagnostics');
    if (!runBtn) return;
    var CSRF = '{{ csrf_token() }}';
    var DIAG_URL = '{{ route('superadmin.server-status.run-diagnostics') }}';
    var APP_VERSION = '{{ config("app.version", "2.9.7") }}';

    document.getElementById('diagConsentCheck').addEventListener('change', function () {
        document.getElementById('btnRunWithShare').disabled = !this.checked;
    });

    runBtn.addEventListener('click', function () {
        var remembered = localStorage.getItem('diagnosticsConsent');
        if (remembered === 'share') { executeDiagnostics(true); }
        else if (remembered === 'local') { executeDiagnostics(false); }
        else { $('#diagnosticsConsentModal').modal('show'); }
    });

    document.getElementById('btnRunLocalOnly').addEventListener('click', function () {
        if (document.getElementById('rememberConsent').checked) localStorage.setItem('diagnosticsConsent', 'local');
        $('#diagnosticsConsentModal').modal('hide');
        executeDiagnostics(false);
    });

    document.getElementById('btnRunWithShare').addEventListener('click', function () {
        if (document.getElementById('rememberConsent').checked) localStorage.setItem('diagnosticsConsent', 'share');
        $('#diagnosticsConsentModal').modal('hide');
        executeDiagnostics(true);
    });

    function executeDiagnostics(shareAnalytics) {
        var loading = document.getElementById('diagnostics-loading');
        var resultsContainer = document.getElementById('diagnostics-results-container');
        var list = document.getElementById('diagnostics-list');

        runBtn.disabled = true;
        runBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Running...';
        resultsContainer.style.display = 'none';
        list.innerHTML = '';
        loading.style.display = 'block';
        document.getElementById('tracking-thankyou').style.display = 'none';
        document.getElementById('version-update-banner').style.display = 'none';

        fetch(DIAG_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ share_analytics: shareAnalytics, consent_version: '1.0' })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            loading.style.display = 'none';
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics Again';
            if (!data.success) { alert('Failed to retrieve diagnostics.'); return; }

            document.getElementById('diag-timestamp').innerText = data.timestamp;
            resultsContainer.style.display = 'block';

            data.diagnostics.forEach(function (diag) {
                var icon, textColor;
                if (diag.status === 'pass') { icon = '<i class="fas fa-check-circle text-success mr-2"></i>'; textColor = 'text-success'; }
                else if (diag.status === 'fail') { icon = '<i class="fas fa-times-circle text-danger mr-2"></i>'; textColor = 'text-danger'; }
                else { icon = '<i class="fas fa-exclamation-triangle text-warning mr-2"></i>'; textColor = 'text-warning'; }

                var fixHtml = '';
                if (diag.action_btn) {
                    fixHtml = '<div class="diag-fix mt-2"><p class="text-muted mb-2"><i class="fas fa-wrench mr-1"></i> ' + diag.fix_text + '</p>' +
                        '<button class="btn btn-sm btn-outline-danger btn-autofix" data-url="' + diag.action_url + '">' + diag.action_btn + '</button></div>';
                } else if (diag.fix_text && diag.status !== 'pass') {
                    fixHtml = '<div class="diag-fix text-danger"><strong><i class="fas fa-hand-paper mr-1"></i> Manual Action Required:</strong><br>' + diag.fix_text + '</div>';
                }

                list.innerHTML += '<div class="diag-item ' + diag.status + '">' +
                    '<h6 class="font-weight-bold mb-1 ' + textColor + '">' + icon + ' ' + diag.name + ' <small class="text-muted float-right">' + diag.category + '</small></h6>' +
                    '<p class="mb-0 text-muted">' + diag.message + '</p>' + fixHtml + '</div>';
            });

            document.querySelectorAll('.btn-autofix').forEach(function (b) {
                b.addEventListener('click', function () { runAutoFix(this); });
            });

            if (shareAnalytics && data.tracking_status === 'sent') {
                document.getElementById('tracking-thankyou').style.display = 'block';
            }
            if (data.version_status === 'update_available' && data.latest_version) {
                document.getElementById('current-version').innerText = APP_VERSION;
                document.getElementById('latest-version').innerText = data.latest_version;
                document.getElementById('version-update-banner').style.display = 'block';
            }
        })
        .catch(function () {
            loading.style.display = 'none';
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="fas fa-search-dollar mr-2"></i>Run System Diagnostics';
            alert('A server error occurred during diagnostics. Check your Laravel logs.');
        });
    }

    function runAutoFix(btnElement) {
        var url = btnElement.getAttribute('data-url');
        var originalText = btnElement.innerHTML;
        btnElement.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Fixing...';
        btnElement.disabled = true;
        fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                btnElement.innerHTML = '<i class="fas fa-check mr-1"></i> Fixed!';
                btnElement.classList.replace('btn-outline-danger', 'btn-success');
                setTimeout(function () { runBtn.click(); }, 1000);
            } else {
                alert('Auto-Fix Failed: ' + data.message);
                btnElement.innerHTML = originalText;
                btnElement.disabled = false;
            }
        })
        .catch(function () {
            alert('Network Error during Auto-Fix.');
            btnElement.innerHTML = originalText;
            btnElement.disabled = false;
        });
    }
})();
</script>
@stop
