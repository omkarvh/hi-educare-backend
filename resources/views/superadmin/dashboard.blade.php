@extends('adminlte::page')

@section('title', 'Super Admin Dashboard')

@section('plugins.Chartjs', true)

@section('content_header')
@stop

{{--
    Platform Command Center — the superadmin dashboard on the shared Command
    Center (.pw-cw) skin, the same design language as the school-side
    "Command Center (Warm ERP)" dashboard theme. The skin lives in
    public/css/pwcw-dashboard.css and derives its accent from the global tpl
    brand vars, so re-theming --tpl-primary re-themes this page too.
--}}

@push('css')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/pwcw-dashboard.css') }}?v={{ @filemtime(public_path('css/pwcw-dashboard.css')) ?: 1 }}">
@php
    // Platform accent — settable in Theme Engine (admin_platform_accent), deliberately
    // separate from the school-facing --tpl-primary so the platform console reads
    // differently at first glance. Sanitized: only a #rrggbb value is ever emitted.
    $pwsaRaw = \App\Support\AdminUiSettings::get('admin_platform_accent', '#0e7490');
    $pwsaAccent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $pwsaRaw) ? $pwsaRaw : '#0e7490';
@endphp
<style>
    /* Cool slate wash behind the platform console (school dashboards keep warm cream). */
    .content-wrapper { background: #f8fafc; background: color-mix(in srgb, {{ $pwsaAccent }} 4%, #f8fafc); }
</style>
@endpush

@section('content')
@php
    $psym = platform_currency_symbol();

    // Live protocol colour -> shared gradient map (payload colours are AdminLTE-ish names).
    $pwsaGradFor = [
        'success' => 'grad-emerald', 'danger' => 'grad-rose', 'warning' => 'grad-amber',
        'info' => 'grad-sky', 'primary' => 'grad-violet',
    ];

    // ── Platform Hub: curated catalog of every superadmin destination. ──
    // Superadmin routes are fixed (no per-role menu variance), so a static
    // curated list is safe here. 'hub' entries open the Settings drawer via
    // its data-hub-open deep links instead of navigating.
    $pwsaTiles = [
        // Schools & onboarding
        ['route' => 'superadmin.schools.index',            'text' => 'Schools',              'icon' => 'fas fa-university',          'grad' => 'grad-sky',     'cat' => 'schools'],
        ['route' => 'superadmin.schools.create',           'text' => 'Add School',           'icon' => 'fas fa-plus',                'grad' => 'grad-emerald', 'cat' => 'schools'],
        ['route' => 'superadmin.team.index',               'text' => 'Team',                 'icon' => 'fas fa-user-shield',         'grad' => 'grad-violet',  'cat' => 'schools'],
        ['route' => 'superadmin.support.index',            'text' => 'Support Desk',         'icon' => 'fas fa-headset',             'grad' => 'grad-rose',    'cat' => 'schools'],
        ['route' => 'superadmin.onboarding-templates.index','text' => 'Onboarding Templates','icon' => 'fas fa-clipboard-list',      'grad' => 'grad-amber',   'cat' => 'schools'],
        ['route' => 'superadmin.reports.schools',          'text' => 'Schools Report',       'icon' => 'fas fa-table',               'grad' => 'grad-teal',    'cat' => 'schools'],
        ['route' => 'superadmin.reports.attendance',       'text' => 'Attendance Report',    'icon' => 'fas fa-clipboard-check',     'grad' => 'grad-copper',  'cat' => 'schools'],
        // Billing & communications
        ['route' => 'superadmin.plans.index',              'text' => 'Plans',                'icon' => 'fas fa-box',                 'grad' => 'grad-amber',   'cat' => 'billing'],
        ['route' => 'superadmin.orders.index',             'text' => 'Payments',             'icon' => 'fas fa-credit-card',         'grad' => 'grad-emerald', 'cat' => 'billing'],
        ['route' => 'superadmin.gateways.index',           'text' => 'Payment Gateways',     'icon' => 'fas fa-money-check-alt',     'grad' => 'grad-sky',     'cat' => 'billing'],
        ['route' => 'superadmin.comms.wallets.index',      'text' => 'Comms Wallet',         'icon' => 'fas fa-wallet',              'grad' => 'grad-teal',    'cat' => 'billing'],
        ['route' => 'superadmin.comms.rates.index',        'text' => 'Comms Rates',          'icon' => 'fas fa-coins',               'grad' => 'grad-copper',  'cat' => 'billing'],
        ['route' => 'superadmin.sms-gateways.index',       'text' => 'SMS Gateways',         'icon' => 'fas fa-sms',                 'grad' => 'grad-violet',  'cat' => 'billing'],
        ['route' => 'superadmin.reports.fees',             'text' => 'Fees Report',          'icon' => 'fas fa-file-invoice-dollar', 'grad' => 'grad-rose',    'cat' => 'billing'],
        // Website & content
        ['route' => 'superadmin.landingpage.index',        'text' => 'Landing Page',         'icon' => 'fas fa-puzzle-piece',        'grad' => 'grad-violet',  'cat' => 'website'],
        ['route' => 'superadmin.landingpage.templates.index','text' => 'Landing Templates',  'icon' => 'fas fa-palette',             'grad' => 'grad-pink',    'cat' => 'website'],
        ['route' => 'superadmin.pages.index',              'text' => 'Pages',                'icon' => 'fas fa-file-alt',            'grad' => 'grad-sky',     'cat' => 'website'],
        ['route' => 'superadmin.menu.index',               'text' => 'Website Menu',         'icon' => 'fas fa-bars',                'grad' => 'grad-slate',   'cat' => 'website'],
        ['route' => 'superadmin.blog-posts.index',         'text' => 'Blog',                 'icon' => 'fas fa-blog',                'grad' => 'grad-orange',  'cat' => 'website'],
        ['route' => 'superadmin.knowledge-base.articles.index','text' => 'Knowledge Base',   'icon' => 'fas fa-book-open',           'grad' => 'grad-teal',    'cat' => 'website'],
        ['route' => 'superadmin.sitemap.index',            'text' => 'Sitemap',              'icon' => 'fas fa-sitemap',             'grad' => 'grad-lime',    'cat' => 'website'],
        // Templates, apps & AI
        ['route' => 'superadmin.templates.index',          'text' => 'Certificate Templates','icon' => 'fas fa-file-contract',       'grad' => 'grad-amber',   'cat' => 'content'],
        ['route' => 'superadmin.templates.designer',       'text' => 'Canvas Designer',      'icon' => 'fas fa-magic',               'grad' => 'grad-violet',  'cat' => 'content'],
        ['route' => 'superadmin.school-templates.index',   'text' => 'Ready Templates',      'icon' => 'fas fa-copy',                'grad' => 'grad-sky',     'cat' => 'content'],
        ['route' => 'superadmin.app-distribution.index',   'text' => 'App Distribution',     'icon' => 'fas fa-mobile-alt',          'grad' => 'grad-emerald', 'cat' => 'content'],
        ['route' => 'superadmin.ai-analytics.index',       'text' => 'AI Analytics',         'icon' => 'fas fa-brain',               'grad' => 'grad-pink',    'cat' => 'content'],
        ['route' => 'superadmin.face-vectors.index',       'text' => 'Face Vectors',         'icon' => 'fas fa-user-check',          'grad' => 'grad-teal',    'cat' => 'content'],
        ['route' => 'superadmin.nsfw.index',               'text' => 'Content Safety',       'icon' => 'fas fa-shield-alt',          'grad' => 'grad-rose',    'cat' => 'content'],
        ['route' => 'superadmin.theme.index',              'text' => 'Theme Engine',         'icon' => 'fas fa-paint-brush',         'grad' => 'grad-rose',    'cat' => 'content'],
        // Server & health
        ['route' => 'superadmin.health.index',             'text' => 'Server Health',        'icon' => 'fas fa-heartbeat',           'grad' => 'grad-rose',    'cat' => 'server'],
        ['route' => 'superadmin.software-updates.index',   'text' => 'Software Updates',     'icon' => 'fas fa-cloud-download-alt',  'grad' => 'grad-sky',     'cat' => 'server'],
        ['route' => 'superadmin.backup-center.index',      'text' => 'Backup Center',        'icon' => 'fas fa-database',            'grad' => 'grad-emerald', 'cat' => 'server'],
        ['route' => 'superadmin.storage.index',            'text' => 'Storage Center',       'icon' => 'fas fa-hdd',                 'grad' => 'grad-amber',   'cat' => 'server'],
        ['route' => 'superadmin.infra.index',              'text' => 'Infrastructure',       'icon' => 'fas fa-server',              'grad' => 'grad-slate',   'cat' => 'server'],
        ['route' => 'superadmin.cron.index',               'text' => 'Cron Monitor',         'icon' => 'fas fa-clock',               'grad' => 'grad-teal',    'cat' => 'server'],
        ['route' => 'superadmin.api-docs.index',           'text' => 'API Docs',             'icon' => 'fas fa-code',                'grad' => 'grad-violet',  'cat' => 'server'],
        // Platform admin
        ['hub'   => '#settings',                           'text' => 'Settings Hub',         'icon' => 'fas fa-cogs',                'grad' => 'grad-slate',   'cat' => 'admin'],
        ['hub'   => '#settings/appearance',                'text' => 'Appearance',           'icon' => 'fas fa-fill-drip',           'grad' => 'grad-pink',    'cat' => 'admin'],
        ['route' => 'superadmin.master-menu.index',        'text' => 'Master Menus',         'icon' => 'fas fa-stream',              'grad' => 'grad-sky',     'cat' => 'admin'],
        ['route' => 'superadmin.notification-types.index', 'text' => 'Alerts & Notifications','icon' => 'fas fa-bell',               'grad' => 'grad-amber',   'cat' => 'admin'],
        ['route' => 'superadmin.reports.logins',           'text' => 'Login Report',         'icon' => 'fas fa-shield-alt',          'grad' => 'grad-teal',    'cat' => 'admin'],
        ['route' => 'superadmin.reports.engagement',       'text' => 'Engagement Report',    'icon' => 'fas fa-chart-pie',           'grad' => 'grad-violet',  'cat' => 'admin'],
        ['route' => 'superadmin.reports.communications',   'text' => 'Comms Report',         'icon' => 'fas fa-paper-plane',         'grad' => 'grad-emerald', 'cat' => 'admin'],
    ];
    $pwsaCatTabs = ['all' => 'All', 'schools' => 'Schools', 'billing' => 'Billing', 'website' => 'Website', 'content' => 'Content', 'server' => 'Server', 'admin' => 'Admin'];

    // Subscription profile donut (2πr over r=55 ≈ 345).
    $pwsaSubTotal = max(1, $activeSubs + $inactiveSubs);
    $pwsaActivePct = (int) round(($activeSubs / $pwsaSubTotal) * 100);
    $pwsaSubOffset = round(345 * (1 - min($pwsaActivePct, 100) / 100));

    $pwsaRowGrads = ['grad-sky', 'grad-pink', 'grad-amber', 'grad-teal', 'grad-violet', 'grad-emerald'];
    $pwsaInitials = fn ($name) => Str::of(trim($name ?: 'S'))->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
    $pwsaHour = (int) now()->format('G');
    $pwsaGreet = $pwsaHour < 12 ? 'Good Morning' : ($pwsaHour < 17 ? 'Good Afternoon' : 'Good Evening');
@endphp
<div class="pw-cw pw-sa" style="--pwsa-accent: {{ $pwsaAccent }};">
    <!-- Page Header -->
    <div class="page-header anim">
        <div>
            <span class="pwsa-eyebrow"><i class="fas fa-satellite-dish"></i> Platform Console</span>
            <h1>{{ $pwsaGreet }}, {{ Str::of(Auth::user()?->name ?? 'Superadmin')->explode(' ')->first() }} 👋</h1>
            <p>Platform overview — <span id="pwsa-clock">{{ now()->format('l, d F Y · h:i:s A') }}</span></p>
        </div>
        <div class="pwcw-ticker">
            <div class="pwcw-ticker-label"><i class="fas fa-satellite-dish"></i> LIVE FEED</div>
            <div class="pwcw-ticker-track">
                <marquee id="pwsa-ticker" behavior="scroll" direction="left" scrollamount="4" onmouseover="this.stop();" onmouseout="this.start();">
                    @forelse($liveProtocol as $event)
                        <span class="pwcw-ticker-item"><i class="{{ $event['icon'] }}" style="color:var(--accent);margin-right:5px;"></i>{{ $event['title'] }} — {{ $event['desc'] }} <span style="color:var(--text-tertiary);font-weight:500;">({{ $event['time_label'] }})</span></span>
                    @empty
                        <span class="pwcw-ticker-item"><i class="fas fa-info-circle" style="color:var(--info);margin-right:5px;"></i>Monitoring platform health — no recent activity.</span>
                    @endforelse
                </marquee>
            </div>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="stats-row">
        <div class="stat-card anim d1">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-sky);"><i class="fas fa-university"></i></div></div>
            <div class="stat-value" id="pwsa-s1" data-target="{{ (int) $totalSchools }}">0</div>
            <div class="stat-label">Schools on Platform</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,40 C30,35 50,20 80,25 S120,10 150,18 S180,12 200,5" fill="none" stroke="#0284c7" stroke-width="2.5"/><path d="M0,40 C30,35 50,20 80,25 S120,10 150,18 S180,12 200,5 V50 H0Z" fill="url(#pwsag1)"/><defs><linearGradient id="pwsag1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0284c7"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d2">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-emerald);"><i class="fas fa-satellite"></i></div></div>
            <div class="stat-value" id="pwsa-s2" data-target="{{ (int) $activeSubs }}">0</div>
            <div class="stat-label">Active Subscriptions</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,35 C25,30 50,15 80,22 S130,8 160,15 S190,10 200,3" fill="none" stroke="#16a34a" stroke-width="2.5"/><path d="M0,35 C25,30 50,15 80,22 S130,8 160,15 S190,10 200,3 V50 H0Z" fill="url(#pwsag2)"/><defs><linearGradient id="pwsag2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#16a34a"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d3">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-accent);"><i class="fas fa-money-bill-wave"></i></div>
                @if(!is_null($mrrDelta ?? null))
                    <span class="stat-change {{ $mrrDelta >= 0 ? 'up' : 'down' }}"><i class="fas fa-arrow-{{ $mrrDelta >= 0 ? 'up' : 'down' }}"></i> {{ abs($mrrDelta) }}%</span>
                @endif
            </div>
            <div class="stat-value" id="pwsa-s3" data-target="{{ (int) $monthlyRevenue }}" data-prefix="{{ $psym }}">{{ $psym }}0</div>
            <div class="stat-label">Revenue This Month</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,30 C30,25 60,15 90,20 S130,12 160,16 S190,8 200,6" fill="none" stroke-width="2.5" style="stroke:var(--accent)"/><path d="M0,30 C30,25 60,15 90,20 S130,12 160,16 S190,8 200,6 V50 H0Z" fill="url(#pwsag3)"/><defs><linearGradient id="pwsag3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--accent)"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d4">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-violet);"><i class="fas fa-users"></i></div>
                <span class="stat-change up"><span class="pwsa-live-dot"></span>Live</span>
            </div>
            <div class="stat-value" id="pwsa-s4" data-target="{{ (int) $onlineUsers }}">0</div>
            <div class="stat-label">Online Right Now</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,22 C30,28 60,18 90,24 S130,15 160,20 S190,18 200,22" fill="none" stroke="#7c3aed" stroke-width="2.5"/><path d="M0,22 C30,28 60,18 90,24 S130,15 160,20 S190,18 200,22 V50 H0Z" fill="url(#pwsag4)"/><defs><linearGradient id="pwsag4" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d5">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-rose);"><i class="fas fa-file-invoice"></i></div></div>
            <div class="stat-value" id="pwsa-s5" data-target="{{ (int) ($pendingOrdersCount ?? 0) }}">0</div>
            <div class="stat-label">Pending Orders</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,15 C30,22 60,18 90,28 S130,20 160,32 S190,25 200,35" fill="none" stroke="#e11d48" stroke-width="2.5"/><path d="M0,15 C30,22 60,18 90,28 S130,20 160,32 S190,25 200,35 V50 H0Z" fill="url(#pwsag5)"/><defs><linearGradient id="pwsag5" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e11d48"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
    </div>

    <!-- ROW 2: Platform Hub + Live Activity -->
    <div class="grid-2">
        <div class="pwcw-card anim d5">
            <div class="card-hd pwcw-hub-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-th" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Platform Hub</div><div class="card-sub"><strong style="color:var(--accent-dark);">{{ count($pwsaTiles) }}</strong> tools — everything you run the platform with, in one place</div></div>
                <div class="pwcw-hub-controls">
                    <div class="pwcw-search"><i class="fas fa-search"></i><input id="pwsa-hubSearch" type="text" placeholder="Search tools…" aria-label="Search tools"><span class="pwcw-kbd">/</span></div>
                    <div class="pwcw-hubtabs" id="pwsa-hubTabs">
                        @foreach($pwsaCatTabs as $key => $label)
                            <button type="button" class="tab-btn {{ $key === 'all' ? 'active' : '' }}" data-cat="{{ $key }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="card-bd" style="padding:12px;">
                <div class="mods-grid-mega" id="pwsa-hubGrid">
                    @foreach($pwsaTiles as $tile)
                        <a href="{{ isset($tile['hub']) ? $tile['hub'] : route($tile['route']) }}" @isset($tile['hub']) data-hub-open="{{ $tile['hub'] }}" @endisset class="mod-tile" data-name="{{ Str::lower($tile['text']) }}" data-cat="{{ $tile['cat'] }}">
                            <div class="mod-icon" style="background:var(--{{ $tile['grad'] }});"><i class="{{ $tile['icon'] }}"></i></div>
                            <div class="mod-name">{{ $tile['text'] }}</div>
                        </a>
                    @endforeach
                    <div class="mod-name pwcw-hub-noresults" style="grid-column:1/-1;text-align:center;padding:20px;color:var(--text-tertiary);display:none;">No tools match your search.</div>
                </div>
            </div>
        </div>
        <div class="pwcw-card anim d6">
            <div class="card-hd">
                <div><div class="pwcw-card-title">Live Activity</div><div class="card-sub">Registrations, payments & logins</div></div>
                <div class="card-actions"><button type="button" class="pwcw-expand-btn" data-expand title="View all activity"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            </div>
            <div class="activity-feed pwcw-scroll" id="pwsa-activityFeed" style="max-height:520px;">
                @forelse($liveProtocol as $event)
                    @php $eventTime = \Carbon\Carbon::parse($event['time']); @endphp
                    <div class="act-item">
                        <div class="act-icon" style="background:var(--{{ $pwsaGradFor[$event['color']] ?? 'grad-slate' }});"><i class="{{ $event['icon'] }}"></i></div>
                        <div class="act-body">
                            <div class="act-text"><strong>{{ $event['title'] }}</strong></div>
                            <div class="act-meta"><span>{{ $event['desc'] }}</span></div>
                        </div>
                        <div class="act-time" title="{{ $event['time_label'] }}">
                            <span class="act-time-d">{{ $eventTime->format('M d') }}</span>
                            <span class="act-time-t">{{ $eventTime->format('h:i A') }}</span>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:28px 16px;color:var(--text-tertiary);font-size:12px;">No recent activity detected.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Secondary cards flow into one auto-fit grid: whatever renders fills the
         width, so empty datasets never leave holes in the layout. --}}
    <div class="pwcw-flow">
        <div class="pwcw-card anim d6">
            <div class="card-hd"><div><div class="pwcw-card-title">Revenue Overview</div><div class="card-sub">Subscriptions — last 6 months · lifetime {{ $psym }}{{ number_format($totalRevenue) }}</div></div></div>
            <div class="card-bd"><div style="position:relative;width:100%;height:240px;"><canvas id="pwsa-revenueChart"></canvas></div></div>
        </div>

        <div class="pwcw-card anim d7">
            <div class="card-hd"><div><div class="pwcw-card-title">Subscription Profile</div><div class="card-sub">Active vs inactive schools</div></div></div>
            <div class="card-bd">
                <div class="donut-wrap">
                    <div class="donut-chart">
                        <svg viewBox="0 0 130 130"><circle class="donut-bg" cx="65" cy="65" r="55"/><circle class="donut-fill" cx="65" cy="65" r="55" style="stroke:var(--accent);stroke-dashoffset:{{ $pwsaSubOffset }};"/></svg>
                        <div class="donut-center"><div class="donut-val">{{ $pwsaActivePct }}%</div><div class="donut-lbl">Active</div></div>
                    </div>
                    <div class="donut-legend">
                        <div class="dleg-item"><div class="dleg-dot" style="background:var(--accent);"></div><div class="dleg-name">Active</div><div class="dleg-val">{{ number_format($activeSubs) }}</div></div>
                        <div class="dleg-item"><div class="dleg-dot" style="background:#dc2626;"></div><div class="dleg-name">Inactive</div><div class="dleg-val">{{ number_format($inactiveSubs) }}</div></div>
                        <div class="dleg-item"><div class="dleg-dot" style="background:#0284c7;"></div><div class="dleg-name">Total</div><div class="dleg-val">{{ number_format($totalSchools) }}</div></div>
                    </div>
                </div>
                <div style="margin-top:20px;">
                    <div style="font-size:12px;font-weight:600;color:var(--text-tertiary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:10px;">Platform Demographics</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        <div style="padding:12px;border-radius:var(--radius-sm);background:var(--info-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--info);">{{ number_format($totalStudents) }}</div><div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Students</div></div>
                        <div style="padding:12px;border-radius:var(--radius-sm);background:var(--success-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--success);">{{ number_format($totalStaff) }}</div><div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Staff</div></div>
                        <div style="padding:12px;border-radius:var(--radius-sm);background:rgba(124,58,237,0.07);text-align:center;"><div style="font-size:20px;font-weight:800;color:#7c3aed;">{{ number_format($totalUsers) }}</div><div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Users</div></div>
                        <div style="padding:12px;border-radius:var(--radius-sm);background:var(--accent-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--accent-dark);">{{ number_format($totalSchools) }}</div><div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Schools</div></div>
                    </div>
                </div>
            </div>
        </div>

        @if(($pendingOrders ?? collect())->isNotEmpty())
        <div class="pwcw-card anim d7">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-file-invoice" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Pending Orders</div><div class="card-sub">Awaiting verification</div></div>
                <a href="{{ route('superadmin.orders.index') }}" class="tab-btn active">View all</a>
            </div>
            <div class="card-bd pwcw-scroll" style="max-height:340px;padding-top:10px;">
                @foreach($pendingOrders as $i => $order)
                <div class="pwsa-row">
                    <div class="pwsa-av" style="background:var(--{{ $pwsaRowGrads[$i % count($pwsaRowGrads)] }});">{{ $pwsaInitials($order->school?->name) }}</div>
                    <div class="pwsa-row-main">
                        <div class="pwsa-row-name">{{ $order->school?->name ?? 'Unknown school' }}</div>
                        <div class="pwsa-row-sub">{{ $order->plan?->name ?? 'Plan' }} · {{ $order->created_at->format('M d, Y') }}</div>
                    </div>
                    <div class="pwsa-row-end">
                        <span style="font-size:12.5px;font-weight:700;color:var(--text-primary);">{{ $psym }}{{ number_format($order->amount) }}</span>
                        <span class="pwsa-chip" style="background:var(--warning-bg);color:var(--warning);">Pending</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="pwcw-card anim d8">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-trophy" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Largest Schools</div><div class="card-sub">By user count</div></div>
                <div class="card-actions"><a href="{{ route('superadmin.schools.index') }}" class="tab-btn active">View all</a><button type="button" class="pwcw-expand-btn" data-expand title="Expand"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            </div>
            <div class="card-bd pwcw-scroll" style="max-height:340px;padding-top:10px;">
                @forelse($topSchoolsByUser as $i => $school)
                <div class="pwsa-row">
                    <div class="pwsa-av" style="background:var(--{{ $pwsaRowGrads[$i % count($pwsaRowGrads)] }});">{{ $pwsaInitials($school->name) }}</div>
                    <div class="pwsa-row-main">
                        <div class="pwsa-row-name">{{ $school->name }}</div>
                        <div class="pwsa-row-sub">{{ $school->email ?? 'No email' }} · {{ $school->phone ?? 'No phone' }}</div>
                    </div>
                    <span class="pwsa-chip" style="background:var(--accent-bg);color:var(--accent-dark);">{{ number_format($school->users_count) }} users</span>
                </div>
                @empty
                <div style="text-align:center;padding:20px;color:var(--text-tertiary);font-size:12px;">No data available.</div>
                @endforelse
            </div>
        </div>

        <div class="pwcw-card anim d8">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-building" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>New Registrations</div><div class="card-sub">Latest schools to join</div></div>
                <div class="card-actions"><a href="{{ route('superadmin.schools.index') }}" class="tab-btn active">View all</a><button type="button" class="pwcw-expand-btn" data-expand title="Expand"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            </div>
            <div class="card-bd pwcw-scroll" style="max-height:340px;padding-top:10px;">
                @forelse($newestSchools as $i => $school)
                <div class="pwsa-row">
                    <div class="pwsa-av" style="background:var(--{{ $pwsaRowGrads[$i % count($pwsaRowGrads)] }});">{{ $pwsaInitials($school->name) }}</div>
                    <div class="pwsa-row-main">
                        <div class="pwsa-row-name">{{ $school->name }}</div>
                        <div class="pwsa-row-sub">{{ $school->email ?? 'No email' }} · {{ $school->phone ?? 'No phone' }}</div>
                    </div>
                    <div class="pwsa-row-end">
                        <span class="pwsa-chip" style="background:var(--info-bg);color:var(--info);">{{ $school->created_at->format('M d, Y') }}</span>
                        @if($school->created_at->diffInDays(now()) < 3)
                            <span class="pwsa-chip" style="background:var(--success-bg);color:var(--success);">New</span>
                        @endif
                    </div>
                </div>
                @empty
                <div style="text-align:center;padding:20px;color:var(--text-tertiary);font-size:12px;">No data available.</div>
                @endforelse
            </div>
        </div>

        <div class="pwcw-card anim d9">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-hourglass-half" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Expiring Soon</div><div class="card-sub">Renewals coming up</div></div>
                <div class="card-actions"><a href="{{ route('superadmin.schools.index') }}" class="tab-btn active">View all</a><button type="button" class="pwcw-expand-btn" data-expand title="Expand"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            </div>
            <div class="card-bd pwcw-scroll" style="max-height:340px;padding-top:10px;">
                @forelse($expiringSchools as $i => $school)
                    @php $daysLeft = (int) now()->diffInDays($school->subscription_ends_at, false); @endphp
                    <div class="pwsa-row">
                        <div class="pwsa-av" style="background:var(--{{ $pwsaRowGrads[$i % count($pwsaRowGrads)] }});">{{ $pwsaInitials($school->name) }}</div>
                        <div class="pwsa-row-main">
                            <div class="pwsa-row-name">{{ $school->name }}</div>
                            <div class="pwsa-row-sub">{{ $school->email ?? 'No email' }} · {{ $school->phone ?? 'No phone' }}</div>
                        </div>
                        <div class="pwsa-row-end">
                            <span class="pwsa-chip" style="{{ $daysLeft <= 7 ? 'background:var(--danger-bg);color:var(--danger);' : 'background:var(--warning-bg);color:var(--warning);' }}">{{ $school->subscription_ends_at->format('M d, Y') }}</span>
                            <span style="font-size:10px;color:var(--text-tertiary);font-weight:500;">{{ $daysLeft }} days left</span>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:20px;color:var(--text-tertiary);font-size:12px;">No subscriptions expiring.</div>
                @endforelse
            </div>
        </div>

        <div class="pwcw-card anim d9">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-heartbeat" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>System Health</div><div class="card-sub">{{ $dbStats['name'] }}</div></div>
                <a href="{{ route('superadmin.health.index') }}" class="tab-btn active">Health Center</a>
            </div>
            <div class="card-bd">
                <div style="display:flex;gap:8px;margin-bottom:16px;">
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:{{ $dbStats['status'] === 'online' ? 'var(--success-bg)' : 'var(--danger-bg)' }};text-align:center;">
                        <div style="font-size:14px;font-weight:800;color:{{ $dbStats['status'] === 'online' ? 'var(--success)' : 'var(--danger)' }};text-transform:uppercase;">{{ $dbStats['status'] }}</div>
                        <div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">Database</div>
                    </div>
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:var(--content-bg);text-align:center;">
                        <div style="font-size:14px;font-weight:800;color:var(--text-primary);">{{ $dbStats['size_mb'] }} MB</div>
                        <div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">DB Size</div>
                    </div>
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:var(--accent-bg);text-align:center;">
                        <div style="font-size:14px;font-weight:800;color:var(--accent-dark);">{{ $capacityStats['load_factor'] }}</div>
                        <div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">Load</div>
                    </div>
                </div>
                <div class="pwsa-meter-lbl"><span>Disk — {{ $serverStats['diskUsed'] }} of {{ $serverStats['diskTotal'] }}</span><span style="color:var(--accent-dark);">{{ $serverStats['diskUsage'] }}%</span></div>
                <div class="pwsa-meter" style="margin-bottom:14px;"><div style="width:{{ min($serverStats['diskUsage'], 100) }}%;"></div></div>
                <div class="pwsa-meter-lbl"><span>RAM — {{ $serverStats['totalRam'] }} total</span><span style="color:var(--accent-dark);">{{ $serverStats['memoryUsage'] }}%</span></div>
                <div class="pwsa-meter"><div style="width:{{ min($serverStats['memoryUsage'], 100) }}%;"></div></div>
                <div style="margin-top:14px;padding:10px 12px;border-radius:var(--radius-sm);border:1px solid var(--card-border);display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:11px;font-weight:600;color:var(--text-secondary);">Est. concurrent capacity</span>
                    <span style="font-size:12.5px;font-weight:700;color:var(--text-primary);">~{{ number_format(($capacityStats['max_rps'] ?? 0) * 10) }} users</span>
                </div>
            </div>
        </div>

        <div class="pwcw-card anim d9">
            <div class="card-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-bug" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Application Errors</div><div class="card-sub">Latest from the log</div></div>
                <a href="{{ route('superadmin.health.index') }}#tab-logs" class="tab-btn active">Open logs</a>
            </div>
            <div class="card-bd pwcw-scroll" style="max-height:340px;">
                @forelse($recentErrors as $error)
                    <div class="pwsa-err-item">
                        <strong style="color:var(--danger);display:block;margin-bottom:2px;">{{ \Carbon\Carbon::parse($error['time'])->diffForHumans() }}</strong>
                        <span style="font-weight:600;color:var(--text-primary);">{{ $error['type'] }}</span><br>
                        <span style="color:var(--text-secondary);">{{ $error['message'] }}</span>
                    </div>
                @empty
                    <div style="text-align:center;padding:28px 12px;">
                        <div style="width:48px;height:48px;border-radius:50%;background:var(--success-bg);display:flex;align-items:center;justify-content:center;margin:0 auto 10px;"><i class="fas fa-check-circle" style="font-size:22px;color:var(--success);"></i></div>
                        <div style="font-size:13px;font-weight:700;color:var(--success);">System is healthy</div>
                        <div style="font-size:11px;color:var(--text-tertiary);margin-top:3px;">No recent application errors found in the log.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Generic card detail modal: any card with a [data-expand] header button opens
     here — its content is cloned in and shown full-size, height caps removed. --}}
<div class="pw-cw-modal-overlay" id="pwsa-detailModal">
    <div class="pw-cw-modal-content" style="max-width:720px;">
        <button id="pwsa-detailClose" style="position:absolute; top:20px; right:20px; background:#faf6f1; border:1px solid #f0e6d9; width:32px; height:32px; border-radius:8px; font-size:16px; cursor:pointer; color:#a29386; display:flex; align-items:center; justify-content:center; transition:all 0.2s;"><i class="fas fa-times"></i></button>
        <h2 style="margin-bottom:14px; font-size:20px; color:#2d1f10;"><i class="fas fa-up-right-and-down-left-from-center" style="color:var(--tpl-primary, #d97706); margin-right:8px; font-size:16px;"></i><span id="pwsa-detailTitle">Details</span></h2>
        <div class="pw-cw">
            <div id="pwsa-detailBody" class="pw-cw-detail-body"></div>
        </div>
    </div>
</div>
@stop

@push('js')
<script>
(function() {
    // ── Live clock in the header sub-line ──
    var clock = document.getElementById('pwsa-clock');
    if (clock) setInterval(function() {
        var d = new Date();
        clock.textContent = d.toLocaleDateString('en-US', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }) + ' · ' + d.toLocaleTimeString('en-US');
    }, 1000);

    // ── KPI count-up ──
    function countUp(el, dur) {
        if (!el) return;
        var target = parseFloat(el.getAttribute('data-target')) || 0;
        var prefix = el.getAttribute('data-prefix') || '';
        var suffix = el.getAttribute('data-suffix') || '';
        var start = performance.now();
        dur = dur || 1600;
        function tick(now) {
            var p = Math.min((now - start) / dur, 1);
            var e = 1 - Math.pow(1 - p, 4);
            el.textContent = prefix + Math.round(target * e).toLocaleString('en-IN') + suffix;
            if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }
    setTimeout(function() {
        ['pwsa-s1','pwsa-s2','pwsa-s3','pwsa-s4','pwsa-s5'].forEach(function(id) {
            countUp(document.getElementById(id));
        });
    }, 250);

    // ── Revenue area chart (Chart.js 2, bundled by AdminLTE) ──
    // Accent comes from the live CSS var so the chart follows panel branding.
    var root = document.querySelector('.pw-cw');
    var accent = (root ? getComputedStyle(root).getPropertyValue('--accent') : '').trim() || '#4f46e5';
    function accentAlpha(alpha) {
        var m = /^#?([0-9a-f]{6})$/i.exec(accent.replace('#', '').length === 6 ? accent : '');
        if (!m) return 'rgba(79,70,229,' + alpha + ')';
        var n = parseInt(m[1], 16);
        return 'rgba(' + (n >> 16) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + alpha + ')';
    }
    // Controller emits the series oldest -> latest; plot it in that order.
    var revTrend = @json($revenueTrend);
    var ctxRev = document.getElementById('pwsa-revenueChart');
    if (ctxRev && window.Chart) {
        ctxRev = ctxRev.getContext('2d');
        var gradRev = ctxRev.createLinearGradient(0, 0, 0, 240);
        gradRev.addColorStop(0, accentAlpha(0.35));
        gradRev.addColorStop(1, accentAlpha(0));
        new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: revTrend.map(function(i) { return i.month; }),
                datasets: [{
                    label: 'Revenue ({{ $psym }})',
                    backgroundColor: gradRev,
                    borderColor: accent,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: accent,
                    pointHoverRadius: 6,
                    data: revTrend.map(function(i) { return i.amount; })
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: {
                    mode: 'index', intersect: false, backgroundColor: '#2d1f10', cornerRadius: 8,
                    callbacks: { label: function(t) { return '{{ $psym }} ' + t.yLabel.toLocaleString('en-IN'); } }
                },
                scales: {
                    xAxes: [{ gridLines: { display: false, drawBorder: false }, ticks: { fontFamily: "'Plus Jakarta Sans', sans-serif", fontSize: 11 } }],
                    yAxes: [{ gridLines: { color: 'rgba(0,0,0,0.04)', drawBorder: false }, ticks: { fontFamily: "'Plus Jakarta Sans', sans-serif", fontSize: 11 } }]
                }
            }
        });
    }

    // ── Platform Hub: search + category tabs ──
    var hubGrid = document.getElementById('pwsa-hubGrid');
    var hubSearch = document.getElementById('pwsa-hubSearch');
    var hubTabs = document.getElementById('pwsa-hubTabs');
    var activeCat = 'all';
    function filterHub() {
        if (!hubGrid) return;
        var q = (hubSearch && hubSearch.value.trim().toLowerCase()) || '';
        var shown = 0;
        hubGrid.querySelectorAll('.mod-tile').forEach(function(t) {
            var name = t.getAttribute('data-name') || '';
            var cat = t.getAttribute('data-cat') || '';
            var vis = (activeCat === 'all' || cat === activeCat) && (!q || name.indexOf(q) !== -1);
            t.style.display = vis ? '' : 'none';
            if (vis) shown++;
        });
        var nr = hubGrid.querySelector('.pwcw-hub-noresults');
        if (nr) nr.style.display = shown === 0 ? '' : 'none';
    }
    if (hubSearch) hubSearch.addEventListener('input', filterHub);
    if (hubTabs) hubTabs.addEventListener('click', function(e) {
        var b = e.target.closest('.tab-btn'); if (!b) return;
        activeCat = b.getAttribute('data-cat') || 'all';
        hubTabs.querySelectorAll('.tab-btn').forEach(function(x) { x.classList.remove('active'); });
        b.classList.add('active');
        filterHub();
    });

    // ── Generic card detail modal ([data-expand] header buttons) ──
    var detailModal = document.getElementById('pwsa-detailModal');
    var detailBody = document.getElementById('pwsa-detailBody');
    var detailTitle = document.getElementById('pwsa-detailTitle');
    var detailClose = document.getElementById('pwsa-detailClose');
    function showDetail(title, html) {
        if (!detailModal || !detailBody) return;
        detailTitle.textContent = title || 'Details';
        detailBody.innerHTML = html || '';
        detailBody.querySelectorAll('[style*="max-height"]').forEach(function(el) { el.style.maxHeight = 'none'; });
        detailModal.style.display = 'flex';
        detailModal.scrollTop = 0; detailBody.scrollTop = 0;
    }
    function closeDetail() { if (detailModal) detailModal.style.display = 'none'; }
    document.querySelectorAll('[data-expand]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            var card = btn.closest('.pwcw-card');
            if (!card) return;
            var t = card.querySelector('.pwcw-card-title');
            var tmp = document.createElement('div');
            Array.prototype.forEach.call(card.children, function(ch) {
                if (ch.classList && ch.classList.contains('card-hd')) return;
                tmp.appendChild(ch.cloneNode(true));
            });
            showDetail(t ? t.textContent.trim() : 'Details', tmp.innerHTML);
        });
    });
    if (detailClose) detailClose.addEventListener('click', closeDetail);
    if (detailModal) detailModal.addEventListener('click', function(e) { if (e.target === detailModal) closeDetail(); });

    // ── Keyboard: "/" or Ctrl/Cmd+K focus hub search; Esc clears/closes ──
    document.addEventListener('keydown', function(e) {
        var typing = /^(INPUT|TEXTAREA)$/.test(document.activeElement && document.activeElement.tagName);
        if (e.key === '/' && !typing && hubSearch) { e.preventDefault(); hubSearch.focus(); }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && hubSearch) { e.preventDefault(); hubSearch.focus(); }
        if (e.key === 'Escape') {
            if (detailModal && detailModal.style.display === 'flex') { closeDetail(); }
            else if (document.activeElement === hubSearch) { hubSearch.value = ''; filterHub(); hubSearch.blur(); }
        }
    });

    // ── Live refresh: ticker + activity feed + online count, every 30s ──
    var gradFor = { success: 'grad-emerald', danger: 'grad-rose', warning: 'grad-amber', info: 'grad-sky', primary: 'grad-violet' };
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function refreshLiveActivity() {
        $.getJSON("{{ route('superadmin.dashboard.live-activity') }}", function(res) {
            if (!res || res.status !== 'success') return;
            var online = document.getElementById('pwsa-s4');
            if (online) online.textContent = Number(res.onlineUsers || 0).toLocaleString('en-IN');

            var events = res.liveProtocol || [];
            var tickerHtml = '', feedHtml = '';
            events.forEach(function(ev) {
                var grad = gradFor[ev.color] || 'grad-slate';
                var parts = String(ev.time_label || '').split(' - ');
                tickerHtml += '<span class="pwcw-ticker-item"><i class="' + esc(ev.icon) + '" style="color:var(--accent);margin-right:5px;"></i>'
                    + esc(ev.title) + ' — ' + esc(ev.desc)
                    + ' <span style="color:var(--text-tertiary);font-weight:500;">(' + esc(ev.time_label) + ')</span></span>';
                feedHtml += '<div class="act-item">'
                    + '<div class="act-icon" style="background:var(--' + grad + ');"><i class="' + esc(ev.icon) + '"></i></div>'
                    + '<div class="act-body"><div class="act-text"><strong>' + esc(ev.title) + '</strong></div>'
                    + '<div class="act-meta"><span>' + esc(ev.desc) + '</span></div></div>'
                    + '<div class="act-time" title="' + esc(ev.time_label) + '">'
                    + '<span class="act-time-d">' + esc((parts[0] || '').replace(/, \d{4}$/, '')) + '</span>'
                    + '<span class="act-time-t">' + esc(parts[1] || '') + '</span></div></div>';
            });
            if (!events.length) {
                feedHtml = '<div style="text-align:center;padding:28px 16px;color:var(--text-tertiary);font-size:12px;">No recent activity detected.</div>';
            }
            var ticker = document.getElementById('pwsa-ticker');
            if (ticker && tickerHtml) ticker.innerHTML = tickerHtml;
            var feed = document.getElementById('pwsa-activityFeed');
            if (feed) feed.innerHTML = feedHtml;
        });
    }
    setInterval(refreshLiveActivity, 30000);
})();
</script>
@endpush

@section('footer')
    @include('partials.footer')
@stop
