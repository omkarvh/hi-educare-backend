@extends('adminlte::page')

@section('title', 'Command Center')

@section('content_header')
@stop

@include('school.dashboard._theme_switcher')

@section('content')
<div class="analytics-dashboard">
    <!-- Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 neon-border-bottom pb-3">
        <div>
            <h1 class="neon-text-blue" style="font-family: 'Orbitron', sans-serif; letter-spacing: 2px;">COMMAND CENTER</h1>
            <p class="text-muted mb-0">SYSTEM STATUS: <span class="text-success blink-soft">ONLINE</span></p>
        </div>
        <div class="text-right">
            <div id="digital-clock" class="digital-clock neon-text-pink">00:00:00</div>
            <div class="text-muted text-xs">{{ now()->format('D, M d Y') }}</div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="row">
        <!-- LEFT COLUMN: Key Metrics -->
        <div class="col-lg-3">
            @if(Auth::user()->hasRole('school_admin'))
            <!-- Active Users Card -->
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Active Users</h6>
                    <h2 class="neon-text-cyan display-4" id="live-users">---</h2>
                    <div class="progress mt-3" style="height: 4px; background: #1a1a1a;">
                        <div class="progress-bar bg-cyan" style="width: 75%"></div>
                    </div>
                </div>
            </div>

            <!-- Fees Today -->
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Collected Today</h6>
                    <h2 class="neon-text-pink display-4" id="live-fees">---</h2>
                     <div class="text-xs text-muted mt-2"><span class="blink-soft text-success">●</span> LIVE</div>
                </div>
            </div>

            <!-- Student Attendance -->
            <div class="cyber-card">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase letter-spacing-1 text-center mb-3">Attendance Rate</h6>
                    <div class="position-relative d-flex justify-content-center">
                        <canvas id="attendanceDonut" width="150" height="150"></canvas>
                        <div class="absolute-center">
                            <h3 class="neon-text-purple mb-0" id="live-attendance">--%</h3>
                        </div>
                    </div>
                </div>
            </div>

            @elseif(Auth::user()->hasRole('teacher'))
            {{-- TEACHER METRICS --}}
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">My Students</h6>
                    <h2 class="neon-text-cyan display-4">{{ $stats['total_students']['value'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Pending Homework</h6>
                    <h2 class="neon-text-pink display-4">{{ $stats['pending_homework']['value'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">@terms('subject')</h6>
                    <h2 class="neon-text-purple display-4">{{ $stats['assigned_subjects']['value'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="cyber-card">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Leave Requests</h6>
                    <h2 class="neon-text-cyan display-4">{{ $stats['pending_leaves']['value'] ?? 0 }}</h2>
                </div>
            </div>

            @elseif(Auth::user()->hasRole('accountant'))
            {{-- ACCOUNTANT METRICS --}}
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Collected Today</h6>
                    <h2 class="neon-text-cyan" style="font-size: 1.8rem;">{{ $stats['fees_collected_today']['value'] ?? '₹0' }}</h2>
                </div>
            </div>
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Outstanding (All Years)</h6>
                    <h2 class="neon-text-pink" style="font-size: 1.8rem;">{{ $stats['fees_due']['value'] ?? '₹0' }}</h2>
                </div>
            </div>
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Income This Month</h6>
                    <h2 class="neon-text-purple" style="font-size: 1.8rem;">{{ $stats['income_this_month']['value'] ?? '₹0' }}</h2>
                </div>
            </div>
            <div class="cyber-card">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Expenses</h6>
                    <h2 class="neon-text-cyan" style="font-size: 1.8rem;">{{ $stats['expense_this_month']['value'] ?? '₹0' }}</h2>
                </div>
            </div>

            @else
            {{-- GENERIC FALLBACK --}}
            <div class="cyber-card mb-4">
                <div class="card-body text-center">
                    <h6 class="text-muted text-uppercase letter-spacing-1">Welcome</h6>
                    <p class="text-muted">Use the quick actions to navigate.</p>
                </div>
            </div>
            @endif
        </div>

        <!-- CENTER COLUMN: Main Charts & Data -->
        <div class="col-lg-6">
            @if(Auth::user()->hasRole('school_admin'))
            <!-- Global Map / Main Chart Area -->
            <div class="cyber-card mb-4" style="height: 400px;">
                <div class="card-header border-0 bg-transparent d-flex justify-content-between">
                    <h5 class="neon-text-blue"><i class="fas fa-chart-area mr-2"></i> FINANCIAL FLOW</h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-cyan active">Day</button>
                        <button class="btn btn-outline-cyan">Week</button>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="mainFinanceChart" style="height: 100%; width: 100%;"></canvas>
                </div>
            </div>
            @endif

            <!-- Quick Action Grid (Hexagon Style) -->
            <div class="row">
                @foreach($smartActions ?? [] as $action)
                <div class="col-md-3 col-6 mb-3">
                    <a href="{{ route($action['route']) }}" class="hex-btn">
                        <i class="{{ $action['icon'] }}"></i>
                        <span>{{ Str::limit($action['text'], 10) }}</span>
                    </a>
                </div>
                @endforeach
                 <!-- Fallback if smartActions empty -->
                 @if(empty($smartActions))
                 <div class="col-12 text-center text-muted">Initialize Usage to see Actions</div>
                 @endif
            </div>

            <!-- Staff Profile (Non-Admin Staff) -->
            @if(Auth::user()->hasAnyRole('teacher', 'accountant', 'librarian', 'receptionist'))
            @isset($staff)
            <div class="cyber-card mt-4">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase letter-spacing-1 mb-3"><i class="fas fa-user-circle mr-2"></i> MY PROFILE</h6>
                    <div class="d-flex align-items-center">
                        <img class="rounded-circle mr-3" style="width: 60px; height: 60px; object-fit: cover; border: 2px solid var(--neon-cyan);"
                             src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://ui-avatars.com/api/?name=' . urlencode(substr($staff->user->name, 0, 1)) . '&background=111217&color=00f3ff&size=128&bold=true&format=svg' }}"
                             alt="{{ $staff->user->name }}">
                        <div>
                            <h5 class="neon-text-cyan mb-0">{{ $staff->user->name }}</h5>
                            <p class="text-muted mb-0">{{ $staff->designation }}</p>
                        </div>
                    </div>
                    @isset($latestPayslip)
                    <div class="mt-3 pt-3" style="border-top: 1px solid rgba(0, 243, 255, 0.1);">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Latest Salary</span>
                            <span class="neon-text-cyan">{{ config('school.currency_symbol') }}{{ number_format($latestPayslip->net_salary, 2) }}</span>
                        </div>
                        <a href="{{ route('school.payslip.show', $latestPayslip->id) }}" class="btn btn-outline-cyan btn-block btn-sm mt-2" target="_blank">View Payslip</a>
                    </div>
                    @endisset
                </div>
            </div>
            @endisset
            @endif
        </div>

        <!-- RIGHT COLUMN: System Logs & Server Stats -->
        <div class="col-lg-3">
            @if(Auth::user()->hasRole('school_admin'))
            <!-- Server Load -->
            <div class="cyber-card mb-4">
                <div class="card-header border-0 bg-transparent">
                    <h6 class="text-muted mb-0">SERVER LOAD</h6>
                </div>
                <div class="card-body pt-0">
                    <div class="d-flex justify-content-between mb-1">
                        <span>CPU</span>
                        <span class="text-cyan" id="cpu-val">--%</span>
                    </div>
                    <div class="progress mb-3" style="height: 6px;">
                        <div class="progress-bar bg-cyan" id="cpu-bar" style="width: 45%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-1">
                        <span>MEMORY</span>
                        <span class="text-pink">62%</span>
                    </div>
                    <div class="progress mb-3" style="height: 6px;">
                        <div class="progress-bar bg-pink" style="width: 62%"></div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Live Logs (Universal) -->
            <div class="cyber-card" style="height: 480px; overflow: hidden;">
                <div class="card-header border-0 bg-transparent">
                    <h6 class="text-muted mb-0"><i class="fas fa-terminal mr-2"></i> SYSTEM LOGS</h6>
                </div>
                <div class="card-body p-0">
                    <div class="terminal-window" id="log-stream">
                        <div class="log-line"><span class="text-success">[SUCCESS]</span> System Initialized...</div>
                        <div class="log-line"><span class="text-info">[INFO]</span> Connected to Data Stream...</div>
                        <div class="log-line"><span class="text-warning">[WARN]</span> Latency Check: 24ms</div>
                        <!-- JS will append here -->
                    </div>
                </div>
            </div>

            <!-- Notice Board (Universal) -->
            <div class="cyber-card mt-4">
                <div class="card-header border-0 bg-transparent">
                    <h6 class="text-muted mb-0"><i class="fas fa-bullhorn mr-2"></i> NOTICES</h6>
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    @forelse($notices ?? [] as $notice)
                    <div class="mb-3 pb-2" style="border-bottom: 1px solid rgba(0, 243, 255, 0.1);">
                        <h6 class="neon-text-cyan mb-1" style="font-size: 0.85rem;">{{ $notice->title }}</h6>
                        <p class="text-muted mb-0" style="font-size: 0.75rem;">{!! Str::limit(strip_tags($notice->content), 60) !!}</p>
                    </div>
                    @empty
                    <p class="text-muted text-center mb-0">No new notices.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('css')
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
<style>
    :root {
        --bg-dark: #0a0b10;
        --card-bg: #111217;
        --neon-blue: #00f3ff;
        --neon-pink: #ff0055;
        --neon-purple: #bc13fe;
        --neon-cyan: #0ff;
        --text-main: #e0e0e0;
    }

    /* OVERRIDE ADMINLTE DEFAULTS */
    .content-wrapper {
        background-color: var(--bg-dark) !important;
        color: var(--text-main);
    }
    .main-header, .main-sidebar {
        border-bottom: 1px solid rgba(0, 243, 255, 0.1);
    }

    /* TYPOGRAPHY */
    body {
        font-family: 'Share Tech Mono', monospace; /* Tech feel */
    }
    h1, h2, h3, h4 {
        font-family: 'Orbitron', sans-serif; /* Futuristic headers */
    }

    /* UTILS */
    .neon-text-blue { color: var(--neon-blue); text-shadow: 0 0 10px rgba(0, 243, 255, 0.5); }
    .neon-text-pink { color: var(--neon-pink); text-shadow: 0 0 10px rgba(255, 0, 85, 0.5); }
    .neon-text-cyan { color: var(--neon-cyan); text-shadow: 0 0 10px var(--neon-cyan); }
    .neon-text-purple { color: var(--neon-purple); text-shadow: 0 0 10px var(--neon-purple); }
    
    .text-cyan { color: var(--neon-cyan); }
    .text-pink { color: var(--neon-pink); }
    
    .bg-cyan { background-color: var(--neon-cyan); box-shadow: 0 0 10px var(--neon-cyan); }
    .bg-pink { background-color: var(--neon-pink); box-shadow: 0 0 10px var(--neon-pink); }

    .blink-soft { animation: blink 2s infinite; }
    @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }

    /* COMPONENTS */
    .cyber-card {
        background: var(--card-bg);
        border: 1px solid rgba(0, 243, 255, 0.1);
        border-radius: 5px;
        position: relative;
        overflow: hidden;
        transition: all 0.3s;
    }
    .cyber-card:hover {
        border-color: rgba(0, 243, 255, 0.4);
        box-shadow: 0 0 15px rgba(0, 243, 255, 0.1);
    }
    .cyber-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 100%; height: 2px;
        background: linear-gradient(90deg, transparent, var(--neon-blue), transparent);
        opacity: 0.5;
    }

    .digital-clock {
        font-size: 2.5rem;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 3px;
    }

    .terminal-window {
        background: black;
        padding: 15px;
        height: 100%;
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        overflow-y: hidden;
    }
    .log-line {
        margin-bottom: 5px;
        border-bottom: 1px solid #1a1a1a;
        padding-bottom: 2px;
    }

    /* ACTION HEX */
    .hex-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: rgba(0, 243, 255, 0.05);
        border: 1px solid var(--neon-blue);
        color: var(--neon-blue);
        padding: 15px;
        text-align: center;
        transition: all 0.3s;
        height: 100px;
        clip-path: polygon(10% 0, 100% 0, 100% 90%, 90% 100%, 0 100%, 0 10%);
    }
    .hex-btn:hover {
        background: var(--neon-blue);
        color: black;
        text-decoration: none;
        box-shadow: 0 0 20px var(--neon-blue);
    }
    .hex-btn i { font-size: 1.5rem; margin-bottom: 5px; }

    .absolute-center {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
    }

    .btn-outline-cyan {
        color: var(--neon-cyan);
        border-color: var(--neon-cyan);
    }
    .btn-outline-cyan:hover, .btn-outline-cyan.active {
        background-color: var(--neon-cyan);
        color: black;
        box-shadow: 0 0 10px var(--neon-cyan);
    }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // 1. Digital Clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour12: false });
            $('#digital-clock').text(timeString);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // 2. Poll Real-Time Data (Every 10s)
        function fetchLiveStats() {
            $.ajax({
                url: "{{ route('school.dashboard.realtime-stats') }}", 
                method: 'GET',
                success: function(data) {
                    // Only update elements if they exist (role-dependent)
                    var usersEl = $('#live-users');
                    if (usersEl.length) usersEl.text(data.active_users);
                    
                    var feesEl = $('#live-fees');
                    if (feesEl.length) feesEl.text(data.fees_today);
                    
                    var attEl = $('#live-attendance');
                    if (attEl.length) attEl.text(data.attendance_percent + '%');
                    
                    var cpuEl = $('#cpu-val');
                    if (cpuEl.length) {
                        cpuEl.text(data.cpu_load);
                        $('#cpu-bar').css('width', data.cpu_load);
                    }
                    
                    // Add logs from server
                    if(data.logs && data.logs.length > 0) {
                        $('#log-stream').empty();
                        data.logs.forEach(log => {
                             const colorClass = log.type === 'success' ? 'text-success' : 'text-info';
                             const logMsg = `<div class="log-line"><span class="text-secondary">[${log.time}]</span> <span class="${colorClass}">${log.msg}</span></div>`;
                             $('#log-stream').append(logMsg);
                        });
                    }
                },
                error: function(err) {
                    console.error("Live Stream Disconnected", err);
                }
            });
        }
        setInterval(fetchLiveStats, 10000); // 10s polling
        fetchLiveStats(); // Initial call

        // 3. Init Charts (Chart.js) — Only if canvas elements exist (admin-only)
        var attendanceCanvas = document.getElementById('attendanceDonut');
        if (attendanceCanvas) {
            const ctx = attendanceCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Absent'],
                    datasets: [{
                        data: [85, 15],
                        backgroundColor: ['#bc13fe', '#1a1a1a'],
                        borderWidth: 0
                    }]
                },
                options: { cutout: '80%', plugins: { legend: { display: false } } }
            });
        }
        
        var financeCanvas = document.getElementById('mainFinanceChart');
        if (financeCanvas) {
            const ctx2 = financeCanvas.getContext('2d');
            const dataLabels = @json($feeChartLabels ?? []);
            const dataValues = @json($feeChartData ?? []);
            
            // Gradient
            const gradient = ctx2.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(0, 243, 255, 0.5)');
            gradient.addColorStop(1, 'rgba(0, 243, 255, 0)');

            new Chart(ctx2, {
                type: 'line',
                data: {
                    labels: dataLabels,
                    datasets: [{
                        label: 'Income Flow',
                        data: dataValues,
                        borderColor: '#00f3ff',
                        backgroundColor: gradient,
                        borderWidth: 2,
                        pointBackgroundColor: '#00f3ff',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#666' } },
                        x: { grid: { display: false }, ticks: { color: '#666' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
</script>
@stop
