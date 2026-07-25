@extends('adminlte::page')

@section('title', 'Workstation OS')

@push('css')
<style>
    :root {
        --mac-glass: rgba(255, 255, 255, 0.65);
        --mac-glass-dark: rgba(0, 0, 0, 0.5);
        --mac-border: 1px solid rgba(255, 255, 255, 0.4);
        --mac-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.1);
        --dock-bg: rgba(255, 255, 255, 0.4);
    }

    body {
        /* macOS Big Sur Style Abstract Wallpaper */
        background: url('https://images.unsplash.com/photo-1621360841013-c768371e93cf?q=80&w=2540&auto=format&fit=crop') no-repeat center center fixed;
        background-size: cover;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    
    .content-wrapper {
        background: transparent !important;
    }

    /* TOP BAR */
    .mac-top-bar {
        background: rgba(255,255,255,0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        height: 32px;
        position: fixed;
        width: 100%;
        top: 57px; /* Below AdminLTE Navbar */
        z-index: 999;
        display: flex;
        align-items: center;
        padding: 0 20px;
        justify-content: space-between;
        font-size: 13px;
        font-weight: 500;
        color: #333;
        border-bottom: 1px solid rgba(0,0,0,0.05);
    }

    /* DESKTOP AREA */
    .mac-desktop {
        padding-top: 50px; /* Space for top bar */
        padding-bottom: 120px; /* Space for Dock */
        min-height: 80vh;
    }

    /* WIDGETS */
    .mac-widget {
        background: var(--mac-glass);
        backdrop-filter: blur(25px);
        -webkit-backdrop-filter: blur(25px);
        border-radius: 22px;
        border: var(--mac-border);
        box-shadow: var(--mac-shadow);
        padding: 20px;
        margin-bottom: 20px;
        transition: transform 0.2s;
        height: 100%;
    }
    .mac-widget:hover {
        transform: scale(1.01);
    }

    .widget-title {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #555;
        font-weight: 700;
        margin-bottom: 10px;
        display: block;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 700;
        color: #111;
    }

    /* DOCK */
    .mac-dock-container {
        position: fixed;
        bottom: 20px;
        left: 0;
        width: 100%;
        display: flex;
        justify-content: center;
        z-index: 1000;
    }

    .mac-dock {
        background: rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(25px);
        -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 24px;
        padding: 10px 15px;
        display: flex;
        gap: 12px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        align-items: flex-end;
    }

    .dock-item {
        width: 55px;
        height: 55px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        transition: all 0.2s cubic-bezier(0.25, 1, 0.5, 1);
        position: relative;
        cursor: pointer;
        text-decoration: none !important;
        background: linear-gradient(135deg, #444, #222); /* Default */
    }

    .dock-item:hover {
        transform: translateY(-15px) scale(1.2);
        margin: 0 10px; /* Spreading effect */
    }

    /* Small dot for active apps - we'll just show it for all dock items as "Active" */
    .dock-dot {
        position: absolute;
        bottom: -8px; /* Below the icon inside the dock padding */
        width: 4px;
        height: 4px;
        background: #333;
        border-radius: 50%;
        opacity: 0.6;
    }

    /* Tooltip styled like macOS */
    .dock-tooltip {
        position: absolute;
        top: -40px;
        background: rgba(0,0,0,0.7);
        color: white;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 12px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s;
        white-space: nowrap;
    }
    .dock-item:hover .dock-tooltip {
        opacity: 1;
    }
    
    .divider-vertical {
        width: 1px;
        height: 45px;
        background: rgba(0,0,0,0.1);
        margin: 0 5px;
        align-self: center;
    }

    /* LAUNCHPAD (App Library) */
    .launchpad {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        z-index: 2000;
        background: rgba(0,0,0,0.4);
        backdrop-filter: blur(30px);
        -webkit-backdrop-filter: blur(30px);
        display: none; /* JS Toggle */
        flex-direction: column;
        align-items: center;
        padding: 80px 50px 100px 50px;
        overflow-y: auto;
    }

    .launchpad-search {
        background: rgba(255,255,255,0.2);
        border: 1px solid rgba(255,255,255,0.3);
        color: white;
        width: 400px;
        max-width: 90%;
        padding: 12px 20px;
        border-radius: 12px;
        font-size: 18px;
        text-align: center;
        margin-bottom: 40px;
    }
    .launchpad-search::placeholder { color: rgba(255,255,255,0.7); }
    .launchpad-search:focus { outline: none; background: rgba(255,255,255,0.3); }

    .launchpad-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 30px;
        width: 100%;
        max-width: 1100px;
    }

    .lp-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        color: white;
        text-decoration: none !important;
        transition: transform 0.2s;
    }
    .lp-item:hover { transform: scale(1.05); }

    .lp-icon {
        width: 76px;
        height: 76px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        margin-bottom: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .lp-name {
        font-size: 13px;
        font-weight: 500;
        text-shadow: 0 1px 3px rgba(0,0,0,0.5);
    }
</style>
<!-- ChartJS -->
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
@endpush

@include('school.dashboard._theme_switcher')

@section('content')

<!-- Mac Desktop -->
<div class="mac-desktop container-fluid">

    <!-- Top Status Bar Row (Widgets) -->
    <div class="row pt-4">
        
        <!-- Welcome / Search Widget -->
        <div class="col-md-8">
            <div class="mac-widget d-flex align-items-center justify-content-between p-4" style="height: auto;">
                <div>
                    <h2 class="font-weight-bold mb-1">Good {{ date('H') < 12 ? 'Morning' : (date('H') < 18 ? 'Afternoon' : 'Evening') }}, {{ Auth::user()->first_name }}</h2>
                    <p class="text-muted mb-0">You have {{ count($todayEvents ?? []) }} events scheduled for today.</p>
                </div>
                <div class="text-right">
                   <h1 class="display-4 font-weight-bold mb-0">{{ date('g:i') }} <span style="font-size: 1.5rem">{{ date('A') }}</span></h1>
                   <p class="text-muted font-weight-bold">{{ date('l, F j') }}</p>
                </div>
            </div>
        </div>

        <!-- Quick Stats Widget -->
        <div class="col-md-4">
            <div class="row h-100">
                <div class="col-6 mb-3 mb-md-0">
                    <div class="mac-widget d-flex flex-column justify-content-center text-center">
                        <span class="widget-title"><i class="fas fa-user-graduate mr-1"></i> Students</span>
                        <span class="stat-value">{{ $stats['student_count'] ?? 0 }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mac-widget d-flex flex-column justify-content-center text-center">
                        <span class="widget-title"><i class="fas fa-chalkboard-teacher mr-1"></i> Staff</span>
                        <span class="stat-value">{{ $stats['totalStaff'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Main Content Row -->
    <div class="row mt-3">
        
        <!-- Left Column: Charts & Notices -->
        <div class="col-lg-8">
            
            <!-- Revenue Chart -->
            <div class="mac-widget mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="widget-title text-primary"><i class="fas fa-chart-line"></i> Financial Overview</span>
                    <button class="btn btn-sm btn-light rounded-pill px-3">View Report</button>
                </div>
                <div style="height: 250px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Recent Notices List -->
            <div class="mac-widget">
                 <span class="widget-title text-danger mb-3"><i class="fas fa-bell"></i> Notice Board</span>
                 <ul class="list-unstyled mt-2">
                    @forelse($notices->take(4) as $notice)
                        <li class="media mb-3 pb-3 border-bottom border-light">
                            <div class="mr-3 rounded-circle bg-warning d-flex align-items-center justify-content-center text-white" style="width: 40px; height: 40px;">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                            <div class="media-body">
                                <h6 class="mt-0 mb-1 font-weight-bold">{{ $notice->title }}</h6>
                                <p class="text-sm text-muted mb-0">{{ Str::limit(strip_tags($notice->description), 80) }}</p>
                                <small class="text-muted">{{ $notice->created_at->diffForHumans() }}</small>
                            </div>
                        </li>
                    @empty
                        <div class="text-center text-muted py-3">No recent notices</div>
                    @endforelse
                 </ul>
            </div>

        </div>

        <!-- Right Column: Quick Calendar & Active Apps Showcase -->
        <div class="col-lg-4">
            
            <!-- Calendar Widget -->
            <div class="mac-widget mb-4" style="background: rgba(255,255,255,0.85);">
                 <span class="widget-title text-info mb-3"><i class="far fa-calendar-alt"></i> Schedule</span>
                 <div class="calendar-mini mt-2">
                     @forelse($calendarEvents->take(5) ?? [] as $event)
                        <div class="d-flex align-items-center mb-3">
                            <div class="text-center mr-3 bg-light rounded p-2" style="min-width: 50px;">
                                <span class="d-block font-weight-bold text-dark h5 mb-0">{{ \Carbon\Carbon::parse($event->start_date)->format('d') }}</span>
                                <small class="text-uppercase text-muted" style="font-size: 10px;">{{ \Carbon\Carbon::parse($event->start_date)->format('M') }}</small>
                            </div>
                            <div>
                                <h6 class="mb-0 text-dark font-weight-bold">{{ $event->title }}</h6>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($event->start_date)->format('h:i A') }}</small>
                            </div>
                        </div>
                     @empty
                        <div class="text-center py-4 text-muted">
                            <i class="far fa-calendar-check fa-2x mb-2 text-gray-300"></i>
                            <p>No events today</p>
                        </div>
                     @endforelse
                 </div>
            </div>

            <!-- "Smart" active suggestions (Desktop Version) -->
            <div class="mac-widget">
                 <span class="widget-title text-success mb-3"><i class="fas fa-bolt"></i> Recommended for you</span>
                 <div class="d-flex flex-wrap" style="gap: 15px;">
                     @php /* Top 6 smart actions */ @endphp
                     @foreach(($smartActions ?? []) as $action)
                        @if($loop->index < 6)
                             @php
                                $colors = [
                                    'bg-success' => 'linear-gradient(135deg, #10b981, #059669)',
                                    'bg-primary' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
                                    // ... simple fallback
                                ];
                                $bg = $colors[$action['color'] ?? 'bg-primary'] ?? 'linear-gradient(135deg, #3b82f6, #2563eb)';
                             @endphp
                            <a href="{{ route($action['route']) }}" class="track-usage d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 60px; height: 60px; border-radius: 18px; background: {{ $bg }}; font-size: 24px;" title="{{ $action['text'] }}" data-route="{{ $action['route'] }}">
                                <i class="{{ $action['icon'] }}"></i>
                            </a>
                        @endif
                     @endforeach
                 </div>
            </div>

        </div>

    </div>

</div>

<!-- BOTTOM DOCK -->
<div class="mac-dock-container">
    <div class="mac-dock">
        <!-- Finder / Dashboard Home -->
        <a href="{{ route('dashboard') }}" class="dock-item" style="background: linear-gradient(to bottom, #2daae1, #0d82b3);">
            <i class="fas fa-home"></i>
            <span class="dock-tooltip">Home</span>
            <div class="dock-dot"></div>
        </a>
        
        <!-- Top 5 Actions (Dynamic) -->
        @foreach(collect($smartActions)->take(7) as $action)
            @php
                 $bg = $colors[$action['color'] ?? 'bg-primary'] ?? 'linear-gradient(135deg, #6b7280, #4b5563)';
            @endphp
            <a href="{{ route($action['route']) }}" class="dock-item track-usage" style="background: {{ $bg }}" data-route="{{ $action['route'] }}">
                <i class="{{ $action['icon'] }}"></i>
                <span class="dock-tooltip">{{ $action['text'] }}</span>
            </a>
        @endforeach

        <div class="divider-vertical"></div>

        <!-- Launchpad Trigger -->
        <a href="javascript:void(0)" onclick="toggleLaunchpad()" class="dock-item" style="background: linear-gradient(135deg, #ddd, #fff); color: #333;">
            <i class="fas fa-th"></i> <!-- Grid Icon -->
            <span class="dock-tooltip">All Apps</span>
        </a>
    </div>
</div>

<!-- FULLSCREEN LAUNCHPAD ORLAY -->
<div id="launchpad" class="launchpad" onclick="if(event.target === this) toggleLaunchpad()">
    <input type="text" id="lpSearch" class="launchpad-search" placeholder="Search Applications" autofocus>
    
    <div class="launchpad-grid" id="lpGrid">
        @foreach($actionTabs as $moduleName => $actions)
            <!-- We will flatten this for the search grid, or keep sections. Let's flatten visually effectively -->
             @foreach($actions as $action)
                @php
                    $colors = [
                        'bg-success' => 'linear-gradient(135deg, #10b981, #059669)',
                        'bg-primary' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
                        'bg-warning' => 'linear-gradient(135deg, #f59e0b, #d97706)',
                        'bg-info'    => 'linear-gradient(135deg, #06b6d4, #0891b2)',
                        'bg-danger'  => 'linear-gradient(135deg, #ef4444, #dc2626)',
                        'bg-purple'  => 'linear-gradient(135deg, #8b5cf6, #7c3aed)',
                        'bg-orange'  => 'linear-gradient(135deg, #f97316, #ea580c)',
                        'bg-secondary' => 'linear-gradient(135deg, #6b7280, #4b5563)',
                        'bg-navy'    => 'linear-gradient(135deg, #1f2937, #111827)',
                        'bg-teal'    => 'linear-gradient(135deg, #14b8a6, #0d9488)',
                        'bg-maroon'  => 'linear-gradient(135deg, #be123c, #9f1239)',
                        'bg-indigo'  => 'linear-gradient(135deg, #6366f1, #4f46e5)',
                        'bg-olive'   => 'linear-gradient(135deg, #84cc16, #65a30d)',
                    ];
                    $bg = $colors[$action['color'] ?? 'bg-primary'] ?? 'linear-gradient(135deg, #6b7280, #4b5563)';
                @endphp
                <a href="{{ route($action['route']) }}" class="lp-item track-usage" data-name="{{ strtolower($action['text']) }}" data-route="{{ $action['route'] }}">
                    <div class="lp-icon" style="background: {{ $bg }}">
                        <i class="{{ $action['icon'] }}"></i>
                    </div>
                    <span class="lp-name">{{ $action['text'] }}</span>
                </a>
            @endforeach
        @endforeach
    </div>
</div>

@stop

@push('js')
<script>
    // 1. ChartJS Logic
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($chartData['labels'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']) !!},
            datasets: [{
                label: 'Income',
                data: {!! json_encode($chartData['income'] ?? [0,0,0,0,0]) !!},
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }, {
                label: 'Expenses',
                data: {!! json_encode($chartData['expense'] ?? [0,0,0,0,0]) !!},
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            preserveAspectRatio: false,
            plugins: {
                legend: { position: 'top', align: 'end' },
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Launchpad Logic
    function toggleLaunchpad() {
        const lp = document.getElementById('launchpad');
        if (lp.style.display === 'flex') {
            lp.style.display = 'none';
        } else {
            lp.style.display = 'flex';
            document.getElementById('lpSearch').focus();
        }
    }

    // 3. Launchpad Search
    document.getElementById('lpSearch').addEventListener('keyup', function(e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.lp-item').forEach(item => {
            const name = item.getAttribute('data-name');
            if (name.includes(term)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // 4. Tracking
    document.querySelectorAll('.track-usage').forEach(link => {
        link.addEventListener('click', function() {
            const route = this.getAttribute('data-route');
            fetch('{{ route("school.dashboard.log-action") }}', {
                 method: 'POST',
                 headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                 body: JSON.stringify({ route_name: route })
            }).catch(e => {});
        });
    });

</script>
@endpush
