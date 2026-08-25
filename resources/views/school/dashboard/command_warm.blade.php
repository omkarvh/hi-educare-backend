@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
@stop

@include('school.dashboard._theme_switcher')

{{--
    Command Center (Warm ERP) dashboard theme.

    A pixel port of public/feature-showcase.html, rendered INSIDE the panel
    (the AdminLTE sidebar + topbar stay). Everything below is scoped under the
    single .pw-cw root wrapper, and the five class names that collide with
    AdminLTE (card, card-title, btn, btn-outline, btn-primary) are renamed to
    pwcw-*. All keyframes are uniquely prefixed. The @push('css') block only
    emits when THIS view renders, so restyling .content-wrapper here is safe and
    does not leak to other pages.

    Phase 1: static mock data (pixel-match verification). Live data is wired in
    later phases.
--}}

@push('css')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
{{-- Skin extracted to a shared file so the superadmin Platform Command Center reuses it. --}}
<link rel="stylesheet" href="{{ asset('css/pwcw-dashboard.css') }}?v={{ @filemtime(public_path('css/pwcw-dashboard.css')) ?: 1 }}">
@endpush

@section('content')
@php
    // Currency symbol from school config (falls back to ₹).
    $curr = config('school.currency_symbol', '₹');

    // Map the AdminLTE bg-* colours carried by the role-menu catalog onto the
    // warm gradient palette used by this theme.
    $pwcwGradMap = [
        'bg-success' => 'grad-emerald', 'bg-primary' => 'grad-sky',   'bg-info' => 'grad-teal',
        'bg-warning' => 'grad-amber',   'bg-danger' => 'grad-rose',    'bg-purple' => 'grad-violet',
        'bg-orange' => 'grad-orange',   'bg-teal' => 'grad-teal',      'bg-maroon' => 'grad-brown',
        'bg-indigo' => 'grad-violet',   'bg-olive' => 'grad-lime',     'bg-navy' => 'grad-slate',
        'bg-secondary' => 'grad-slate', 'bg-pink' => 'grad-pink',      'bg-lightblue' => 'grad-sky',
        'bg-dark' => 'grad-slate',      'bg-copper' => 'grad-copper',
    ];
    $pwcwGradCycle = ['grad-emerald','grad-sky','grad-violet','grad-amber','grad-rose','grad-teal','grad-orange','grad-brown','grad-lime','grad-pink','grad-copper','grad-slate'];

    // Map a role-menu section name onto one of the six Ecosystem Hub suites.
    $pwcwCatFor = function ($section) {
        $s = \Illuminate\Support\Str::lower($section);
        if (\Illuminate\Support\Str::contains($s, ['fee','finance','account','payment','subscription','tally'])) return 'finance';
        if (\Illuminate\Support\Str::contains($s, ['academ','exam','certificate','cbc','question','marksheet','report card'])) return 'academics';
        if (\Illuminate\Support\Str::contains($s, ['student','study'])) return 'students';
        if (\Illuminate\Support\Str::contains($s, ['front office','transport','librar','hostel','inventory','clinic','health','cafeteria','gps','visitor'])) return 'operations';
        if (\Illuminate\Support\Str::contains($s, ['ptm','lesson','osm','assessment','qr','live class','alumni','placement','face','biometric','evaluation','remark'])) return 'engagement';
        return 'admin';
    };

    // Curated priority (normalized label => rank) to float marquee modules to
    // the front of each suite. Unmatched tiles keep menu order behind them, so
    // rows always fill from real (permission-filtered) data.
    //
    // IMPORTANT: keys must exactly match the live menu-item names (lower-cased).
    // A stale/misspelled key silently fails to rank, so the tile drops to menu
    // order and gets buried in "More" — which is what previously hid Reports,
    // Certificates, Apps Center, Biometric, Website Builder, etc.
    $pwcwPriority = [
        // FINANCE (row 1) — unchanged
        'fees dashboard'=>1,'collect fees'=>2,'search due fees'=>3,'online transactions'=>4,'fee challans'=>5,'accounts dashboard'=>6,'all transactions'=>7,'assign fees'=>8,
        // ACADEMICS (row 2) — unchanged daily set
        'academic dashboard'=>1,'class timetable'=>2,'exam dashboard'=>3,'schedule & marks setup'=>4,'manage offline exams'=>5,'promote students'=>6,'teacher remarks'=>7,'exam types'=>8,
        // STUDENTS (row 3) — unchanged
        'student dashboard'=>1,'student admission'=>2,'student attendance'=>3,'student list'=>4,'health records'=>5,'behavior records'=>6,'parents & guardians'=>7,
        // OPERATIONS — trimmed to the 3 keepers (quota 3); Admission Enquiries,
        // Complaints, Postal Records, Issue/Return Book drop to "More".
        'front office dashboard'=>1,'visitor book'=>2,'library dashboard'=>3,'admission enquiries'=>4,'complaints'=>5,'postal records'=>6,'issue/return book'=>7,
        // ENGAGEMENT / TEACHING (row 5) — ONE PTM tile, then the other teaching
        // suites (Lesson Planner, Assessment, OSM, Live Classes). The remaining
        // PTM tiles (schedule/guide/remarks/follow-ups/reports) drop to "More".
        'qr attendance'=>1,'ptm dashboard'=>2,'lesson planner dashboard'=>3,'assessment dashboard'=>4,'osm dashboard'=>5,'manage live classes'=>6,'lesson plans'=>7,'assessments'=>8,
        // SYSTEM & SETTINGS (trailing suite) — the "admin essentials" row(s):
        // settings, roles, audit, website, notifications, gateway + the
        // high-value tools that were previously buried (reports, certificates,
        // apps center, biometric).
        'school settings'=>1,'roles & permissions'=>2,'reports & analytics'=>3,'certificate templates'=>4,'website builder'=>5,'payment gateway'=>6,'notification settings'=>7,'audit trail'=>8,'apps center'=>9,'biometric devices'=>10,'hr dashboard'=>11,'subscription'=>12,
    ];

    // Force a few cross-cutting tools into the trailing System/Admin suite so
    // they surface as featured tiles regardless of which sidebar group they live
    // under (Certificates lives under academics; Reports/Apps/Website/Biometric
    // already fall to admin but are pinned here for clarity).
    $pwcwCatOverride = [
        'certificate templates' => 'admin',
        'reports & analytics'   => 'admin',
        'apps center'           => 'admin',
        'biometric devices'     => 'admin',
        'website builder'       => 'admin',
    ];

    // Flatten the permission-filtered role-menu catalog ($actionTabs) into a
    // single tile list — this IS the Ecosystem Hub grid, so it stays in sync
    // with the sidebar + enabled modules.
    $pwcwTiles = [];
    $pwcwI = 0;
    foreach (($actionTabs ?? []) as $section => $items) {
        $sectionCat = $pwcwCatFor($section);
        foreach ($items as $it) {
            $color = $it['color'] ?? '';
            $grad = $pwcwGradMap[$color] ?? $pwcwGradCycle[$pwcwI % count($pwcwGradCycle)];
            $norm = \Illuminate\Support\Str::lower(trim($it['text'] ?? ''));
            $cat = $pwcwCatOverride[$norm] ?? $sectionCat;
            $pwcwTiles[] = [
                'id'    => $pwcwI,
                'route' => $it['route'] ?? null,
                'text'  => $it['text'] ?? '',
                'icon'  => $it['icon'] ?? 'fas fa-th-large',
                'grad'  => $grad,
                'cat'   => $cat,
                'rank'  => $pwcwPriority[$norm] ?? 999,
            ];
            $pwcwI++;
        }
    }

    // Featured set: up to a per-suite quota (6 rows × 7 cols ≈ 41 tiles), suites
    // in fixed order, marquee modules first within each. Everything else lives
    // in the "More" popup.
    $pwcwByCat = [];
    foreach ($pwcwTiles as $t) { $pwcwByCat[$t['cat']][] = $t; }
    // Tuned so the featured grid lands on EXACTLY 6 rows of 7 (41 tiles + the
    // "More" tile = 42). Finance/Academics/Students stay full (7); Operations is
    // trimmed to 3 and Engagement to 6 per the admin's curation; the trailing
    // System & Settings suite carries the remaining 11 (HR Dashboard last).
    $pwcwQuota = ['finance'=>7,'academics'=>7,'students'=>7,'operations'=>3,'engagement'=>6,'admin'=>11];
    $pwcwFeatured = [];
    foreach (['finance','academics','students','operations','engagement','admin'] as $cat) {
        $list = $pwcwByCat[$cat] ?? [];
        usort($list, fn($a, $b) => $a['rank'] <=> $b['rank']); // stable on PHP 8+
        foreach (array_slice($list, 0, $pwcwQuota[$cat]) as $t) { $pwcwFeatured[] = $t; }
    }
    $pwcwFeaturedIds = array_flip(array_column($pwcwFeatured, 'id'));

    $pwcwCatTabs = ['all'=>'All','finance'=>'Finance','academics'=>'Academics','students'=>'Students','operations'=>'Operations','engagement'=>'Engagement','admin'=>'Admin'];

    // Attendance donut: offset over the 345 (2πr) circumference.
    $pwcwAttPct = (int) ($stats['studentAttendancePercentage'] ?? 0);
    $pwcwAttOffset = round(345 * (1 - min($pwcwAttPct, 100) / 100));
    $pwcwPresent = (int) ($stats['present_today'] ?? 0);
    $pwcwEnrolled = (int) ($stats['enrolled_count'] ?? 0);
    $pwcwAbsent = max(0, $pwcwEnrolled - $pwcwPresent);

    // Fee bar chart series (last 15 days, collected) — real payload data.
    $pwcwFeeLabels = $feeChartLabels ?? [];
    $pwcwFeeData = $feeChartData ?? [];
@endphp
<div class="pw-cw">
    <!-- Page Header -->
    <div class="page-header anim">
        <div>
            @php $pwcwHour = (int) now()->format('G'); $pwcwGreet = $pwcwHour < 12 ? 'Good Morning' : ($pwcwHour < 17 ? 'Good Afternoon' : 'Good Evening'); @endphp
            <h1>{{ $pwcwGreet }}, {{ Str::of(Auth::user()?->name ?? 'Admin')->explode(' ')->first() }} 👋</h1>
            @if($sessionScope['active'] ?? false)
                <p>Showing {{ $school->name ?? 'your school' }} for session <strong>{{ $sessionScope['label'] }}</strong> — figures cover that year, not today</p>
            @else
                <p>Here's what's happening at {{ $school->name ?? 'your school' }} today — {{ now()->format('l, d F Y') }}</p>
            @endif
        </div>
        <div class="pwcw-ticker">
            <div class="pwcw-ticker-label"><i class="fas fa-bullhorn"></i> UPDATES</div>
            <div class="pwcw-ticker-track">
                <marquee behavior="scroll" direction="left" scrollamount="4" onmouseover="this.stop();" onmouseout="this.start();">
                    @php $pwcwHasTicker = false; @endphp
                    @foreach(($notices ?? collect())->take(5) as $notice)
                        @php $pwcwHasTicker = true; @endphp
                        <span class="pwcw-ticker-item"><i class="fas fa-exclamation-circle" style="color:var(--danger);margin-right:5px;"></i>{{ $notice->title }} <span style="color:var(--text-tertiary);font-weight:500;">({{ ($notice->published_at ?? $notice->created_at)?->format('M d') }})</span></span>
                    @endforeach
                    @foreach(($calendarEvents ?? collect())->take(5) as $event)
                        @php $pwcwHasTicker = true; @endphp
                        <span class="pwcw-ticker-item"><i class="far fa-calendar-alt" style="color:var(--success);margin-right:5px;"></i>{{ $event->title }} <span style="color:var(--text-tertiary);font-weight:500;">({{ \Carbon\Carbon::parse($event->start_date)->format('M d') }})</span></span>
                    @endforeach
                    @unless($pwcwHasTicker)
                        <span class="pwcw-ticker-item"><i class="fas fa-info-circle" style="color:var(--info);margin-right:5px;"></i>Welcome to {{ $school->name ?? 'your dashboard' }} — everything is running smoothly.</span>
                    @endunless
                </marquee>
            </div>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="stats-row">
        <div class="stat-card anim d1">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-sky);"><i class="fas fa-user-graduate"></i></div></div>
            <div class="stat-value" id="pwcw-s1" data-target="{{ (int) ($stats['student_count'] ?? 0) }}">0</div>
            <div class="stat-label">{{ ($sessionScope['active'] ?? false) ? 'Students ' . $sessionScope['period'] : 'Total Students' }}</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,40 C30,35 50,20 80,25 S120,10 150,18 S180,12 200,5" fill="none" stroke="#0284c7" stroke-width="2.5"/><path d="M0,40 C30,35 50,20 80,25 S120,10 150,18 S180,12 200,5 V50 H0Z" fill="url(#pwcwsg1)"/><defs><linearGradient id="pwcwsg1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0284c7"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d2">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-emerald);"><i class="fas fa-money-bill-wave"></i></div>
                @php $pwcwFeesTrend = $pwcwTrends['fees'] ?? null; @endphp
                @if(!is_null($pwcwFeesTrend))
                    <span class="stat-change {{ $pwcwFeesTrend >= 0 ? 'up' : 'down' }}"><i class="fas fa-arrow-{{ $pwcwFeesTrend >= 0 ? 'up' : 'down' }}"></i> {{ abs($pwcwFeesTrend) }}%</span>
                @endif
            </div>
            <div class="stat-value" id="pwcw-s2" data-target="{{ (int) ($stats['collected_this_month'] ?? 0) }}" data-prefix="{{ $curr }}">{{ $curr }}0</div>
            <div class="stat-label">{{ $stats['collectedLabel'] ?? 'Fees Collected' }}</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,35 C25,30 50,15 80,22 S130,8 160,15 S190,10 200,3" fill="none" stroke="#16a34a" stroke-width="2.5"/><path d="M0,35 C25,30 50,15 80,22 S130,8 160,15 S190,10 200,3 V50 H0Z" fill="url(#pwcwsg2)"/><defs><linearGradient id="pwcwsg2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#16a34a"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d3">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-accent);"><i class="fas fa-clipboard-check"></i></div></div>
            <div class="stat-value" id="pwcw-s3" data-target="{{ (int) ($stats['studentAttendancePercentage'] ?? 0) }}" data-suffix="%">0%</div>
            <div class="stat-label">{{ ($sessionScope['active'] ?? false) ? 'Attendance ' . $sessionScope['period'] : 'Attendance Today' }}</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,30 C30,25 60,15 90,20 S130,12 160,16 S190,8 200,6" fill="none" stroke-width="2.5" style="stroke:var(--accent)"/><path d="M0,30 C30,25 60,15 90,20 S130,12 160,16 S190,8 200,6 V50 H0Z" fill="url(#pwcwsg3)"/><defs><linearGradient id="pwcwsg3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--accent)"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d4">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-violet);"><i class="fas fa-chalkboard-teacher"></i></div></div>
            <div class="stat-value" id="pwcw-s4" data-target="{{ (int) ($stats['totalStaff'] ?? 0) }}">0</div>
            <div class="stat-label">Active Staff</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,22 C30,28 60,18 90,24 S130,15 160,20 S190,18 200,22" fill="none" stroke="#7c3aed" stroke-width="2.5"/><path d="M0,22 C30,28 60,18 90,24 S130,15 160,20 S190,18 200,22 V50 H0Z" fill="url(#pwcwsg4)"/><defs><linearGradient id="pwcwsg4" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
        <div class="stat-card anim d5">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-rose);"><i class="fas fa-exclamation-circle"></i></div></div>
            <div class="stat-value" id="pwcw-s5" data-target="{{ (int) ($stats['total_fees_due_raw'] ?? 0) }}" data-prefix="{{ $curr }}">{{ $curr }}0</div>
            <div class="stat-label">Pending Dues (All Years)</div>
            <svg class="stat-sparkline" viewBox="0 0 200 50" preserveAspectRatio="none"><path d="M0,15 C30,22 60,18 90,28 S130,20 160,32 S190,25 200,35" fill="none" stroke="#e11d48" stroke-width="2.5"/><path d="M0,15 C30,22 60,18 90,28 S130,20 160,32 S190,25 200,35 V50 H0Z" fill="url(#pwcwsg5)"/><defs><linearGradient id="pwcwsg5" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e11d48"/><stop offset="1" stop-color="transparent"/></linearGradient></defs></svg>
        </div>
    </div>

    <!-- ROW 2: Ecosystem Hub + Live Activity -->
    <div class="grid-2">
        <div class="pwcw-card anim d5">
            <div class="card-hd pwcw-hub-hd">
                <div><div class="pwcw-card-title"><i class="fas fa-th" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Ecosystem Hub</div><div class="card-sub"><strong style="color:var(--accent-dark);">{{ count($pwcwTiles) }}</strong> modules — everything your school runs, in one place</div></div>
                <div class="pwcw-hub-controls">
                    <div class="pwcw-search"><i class="fas fa-search"></i><input id="pwcw-hubSearch" type="text" placeholder="Search modules…" aria-label="Search modules"><span class="pwcw-kbd">/</span></div>
                    <div class="pwcw-hubtabs" id="pwcw-hubTabs">
                        @foreach($pwcwCatTabs as $key => $label)
                            <button type="button" class="tab-btn {{ $key === 'all' ? 'active' : '' }}" data-cat="{{ $key }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="card-bd" style="padding:12px;">
                <div class="mods-grid-mega" id="pwcw-hubGrid">
                    @forelse($pwcwFeatured as $tile)
                        <a href="{{ $tile['route'] && \Illuminate\Support\Facades\Route::has($tile['route']) ? route($tile['route']) : '#' }}" class="mod-tile" data-name="{{ Str::lower($tile['text']) }}" data-cat="{{ $tile['cat'] }}">
                            <div class="mod-icon" style="background:var(--{{ $tile['grad'] }});"><i class="{{ $tile['icon'] }}"></i></div>
                            <div class="mod-name">{{ $tile['text'] }}</div>
                        </a>
                    @empty
                        <div class="mod-name" style="grid-column:1/-1;text-align:center;padding:16px;color:var(--text-tertiary);">No modules available.</div>
                    @endforelse
                    {{-- Non-featured tiles: present but hidden, so search can surface them in place. --}}
                    @foreach($pwcwTiles as $tile)
                        @continue(isset($pwcwFeaturedIds[$tile['id']]))
                        <a href="{{ $tile['route'] && \Illuminate\Support\Facades\Route::has($tile['route']) ? route($tile['route']) : '#' }}" class="mod-tile pwcw-extra" data-name="{{ Str::lower($tile['text']) }}" data-cat="{{ $tile['cat'] }}" style="display:none;">
                            <div class="mod-icon" style="background:var(--{{ $tile['grad'] }});"><i class="{{ $tile['icon'] }}"></i></div>
                            <div class="mod-name">{{ $tile['text'] }}</div>
                        </a>
                    @endforeach
                    @if(count($pwcwTiles) > count($pwcwFeatured))
                    <div class="mod-tile more-btn" id="pwcw-moreModsBtn" style="border: 2px dashed var(--accent); background: var(--accent-soft);">
                        <div class="mod-icon" style="background:var(--accent);color:#fff;border-radius:50%;"><i class="fas fa-plus"></i></div>
                        <div class="mod-name" style="color:var(--accent-dark);">More</div>
                    </div>
                    @endif
                    <div class="mod-name pwcw-hub-noresults" style="grid-column:1/-1;text-align:center;padding:20px;color:var(--text-tertiary);display:none;">No modules match your search.</div>
                </div>
            </div>
        </div>
        <div class="pwcw-card anim d6">
            <div class="card-hd">
                <div><div class="pwcw-card-title">Live Activity</div><div class="card-sub">Real-time updates</div></div>
                <div class="card-actions"><div class="tab-btn active">All</div><div class="tab-btn">Fees</div><button type="button" class="pwcw-expand-btn" data-expand title="View all activity"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            </div>
            <div class="activity-feed pwcw-scroll" style="max-height:420px;">
                @forelse(($pwcwActivity ?? collect()) as $act)
                    <div class="act-item" @isset($act['detail']) data-act-open role="button" tabindex="0" title="Click to view details" @endisset>
                        <div class="act-icon" style="background:var(--{{ $act['grad'] }});"><i class="{{ $act['icon'] }}"></i></div>
                        <div class="act-body">
                            <div class="act-text">{!! $act['text'] !!}</div>
                            <div class="act-meta"><span>{{ $act['ago'] }}</span><span class="act-tag" style="background:{{ $act['tag_bg'] }};color:{{ $act['tag_color'] }};">{{ $act['tag'] }}</span></div>
                        </div>
                        @isset($act['stamp_time'])
                        <div class="act-time" title="{{ $act['stamp_full'] ?? '' }}">
                            <span class="act-time-d">{{ $act['stamp_date'] }}</span>
                            <span class="act-time-t">{{ $act['stamp_time'] }}</span>
                        </div>
                        @endisset
                        @isset($act['detail'])
                        {{-- Hidden full-detail block; cloned into #pwcw-detailModal on click. --}}
                        <div class="pwcw-act-detail" style="display:none;" data-title="{{ $act['detail']['kind'] ?? 'Details' }}">
                            <div class="pwcw-dtl-head">
                                <div class="pwcw-dtl-icon" style="background:var(--{{ $act['grad'] }});"><i class="{{ $act['icon'] }}"></i></div>
                                <div><div class="pwcw-dtl-title">{{ $act['detail']['title'] ?? $act['detail']['kind'] }}</div><div class="pwcw-dtl-kind">{{ $act['detail']['kind'] ?? '' }}</div></div>
                            </div>
                            @if(!empty($act['detail']['rows']))
                            <div class="pwcw-dtl-rows">
                                @foreach($act['detail']['rows'] as $k => $v)
                                <div class="pwcw-drow"><span class="pwcw-dk">{{ $k }}</span><span class="pwcw-dv">{{ $v }}</span></div>
                                @endforeach
                            </div>
                            @endif
                            @if(!empty($act['detail']['html']))
                            <div class="pwcw-dtl-body">{!! $act['detail']['html'] !!}</div>
                            @elseif(!empty($act['detail']['note']))
                            <div class="pwcw-dtl-body">{{ $act['detail']['note'] }}</div>
                            @endif
                        </div>
                        @endisset
                    </div>
                @empty
                    <div style="text-align:center;padding:28px 16px;color:var(--text-tertiary);font-size:12px;">No recent activity yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Secondary widgets flow into ONE auto-fit grid so cards gated out per role
         (dues, timetable, transport, fee chart, exams, admissions…) never leave
         empty columns — whatever renders always fills the row width. --}}
    <div class="pwcw-flow">
        <div class="pwcw-card anim d6">
            <div class="card-hd"><div><div class="pwcw-card-title">Today's Attendance</div><div class="card-sub">Students — {{ now()->format('d M') }}</div></div></div>
            <div class="card-bd">
                <div class="donut-wrap">
                    <div class="donut-chart">
                        <svg viewBox="0 0 130 130"><circle class="donut-bg" cx="65" cy="65" r="55"/><circle class="donut-fill" cx="65" cy="65" r="55" style="stroke:var(--accent);stroke-dashoffset:{{ $pwcwAttOffset }};"/></svg>
                        <div class="donut-center"><div class="donut-val">{{ $pwcwAttPct }}%</div><div class="donut-lbl">Present</div></div>
                    </div>
                    <div class="donut-legend">
                        <div class="dleg-item"><div class="dleg-dot" style="background:var(--accent);"></div><div class="dleg-name">Present</div><div class="dleg-val">{{ number_format($pwcwPresent) }}</div></div>
                        <div class="dleg-item"><div class="dleg-dot" style="background:#dc2626;"></div><div class="dleg-name">Absent</div><div class="dleg-val">{{ number_format($pwcwAbsent) }}</div></div>
                        <div class="dleg-item"><div class="dleg-dot" style="background:#0284c7;"></div><div class="dleg-name">Enrolled</div><div class="dleg-val">{{ number_format($pwcwEnrolled) }}</div></div>
                    </div>
                </div>
                @if(!empty($pwcwClassAttendance))
                <div style="margin-top:24px;">
                    <div style="font-size:12px;font-weight:600;color:var(--text-tertiary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">Class-wise Breakdown</div>
                    <div class="pwcw-scroll" style="max-height:168px;">
                    @foreach($pwcwClassAttendance as $row)
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; @if(!$loop->last)border-bottom:1px dashed var(--card-border);@endif">
                            <div style="font-size:13px; font-weight:600; color:var(--text-secondary);">{{ $row['label'] }}</div>
                            <div style="display:flex; gap:16px; font-size:12.5px;">
                                <span style="color:var(--success); font-weight:500;"><i class="fas fa-check-circle" style="margin-right:4px;"></i>{{ $row['present'] }}%</span>
                                <span style="color:var(--danger); font-weight:500;"><i class="fas fa-times-circle" style="margin-right:4px;"></i>{{ $row['absent'] }}</span>
                            </div>
                        </div>
                    @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        @if(!is_null($pwcwDues))
        <div class="pwcw-card anim d7">
            <div class="card-hd"><div><div class="pwcw-card-title">Pending Fee Dues</div><div class="card-sub">Top overdue</div></div></div>
            <div class="card-bd pwcw-scroll" style="padding-top:10px;max-height:360px;">
                <table class="due-table">
                    <thead><tr><th>Student</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                        @php $pwcwDueGrads = ['grad-sky','grad-pink','grad-amber','grad-teal','grad-violet']; @endphp
                        @forelse($pwcwDues as $i => $fee)
                            @php
                                $st = $fee->student;
                                $nm = $st ? trim(($st->first_name ?? '') . ' ' . ($st->last_name ?? '')) : 'Student';
                                $cls = trim(($st?->currentSession?->schoolClass->name ?? '') . ' ' . ($st?->currentSession?->section->name ?? ''));
                                $overdue = (float) ($fee->paid_amount ?? 0) <= 0;
                            @endphp
                            <tr>
                                <td><div class="due-student"><div class="due-av" style="background:var(--{{ $pwcwDueGrads[$i % count($pwcwDueGrads)] }});">{{ Str::of($nm)->explode(' ')->take(2)->map(fn($w)=>Str::substr($w,0,1))->implode('') }}</div><div><div class="due-name">{{ $nm }}</div><div class="due-cls">{{ $cls ?: '—' }}</div></div></div></td>
                                <td class="due-amt">{{ $curr }}{{ number_format($fee->due_amount) }}</td>
                                <td><span class="due-status {{ $overdue ? 'overdue' : 'pending' }}">{{ $overdue ? 'Overdue' : 'Pending' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-tertiary);">No pending dues 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if(!is_null($pwcwTimetable))
        <div class="pwcw-card anim d8">
            <div class="card-hd"><div><div class="pwcw-card-title">Today's Timetable</div><div class="card-sub">{{ $pwcwTimetableLabel ?? now()->format('l') }}</div></div></div>
            <div class="card-bd" style="padding:12px 14px;">
                <div class="tt-list pwcw-scroll" style="max-height:340px;">
                    @php $pwcwSubColors = ['var(--info)','#7c3aed','var(--accent-dark)','#16a34a','#e11d48','#0d9488','#be185d']; @endphp
                    @forelse($pwcwTimetable as $i => $t)
                        @php
                            $ttStart = $t->timeSlot?->start_time ? \Carbon\Carbon::parse($t->timeSlot->start_time)->format('H:i') : '--';
                            $ttTeacher = $t->relationLoaded('teacher') ? ($t->teacher?->user?->name) : null;
                            $ttClass = trim(($t->section?->schoolClass?->name ?? '') . ' ' . ($t->section?->name ?? ''));
                            $ttSub = $ttTeacher ?: ($ttClass ?: '—');
                            $ttNow = $t->pwcw_is_now ?? ($t->timeSlot && $t->timeSlot->start_time <= now()->format('H:i:s') && $t->timeSlot->end_time >= now()->format('H:i:s'));
                        @endphp
                        <div class="tt-item {{ $ttNow ? 'now' : '' }}">
                            <div class="tt-time">{{ $ttStart }}</div>
                            <div style="flex:1;"><div class="tt-subject" style="color:{{ $ttNow ? 'var(--accent-dark)' : $pwcwSubColors[$i % count($pwcwSubColors)] }};">{{ $t->subject?->name ?? 'Period' }}</div><div class="tt-teacher">{{ $ttSub }}</div></div>
                            @if($ttNow)<span class="tt-now-badge">Now</span>@endif
                        </div>
                    @empty
                        <div style="text-align:center;padding:24px 16px;color:var(--text-tertiary);font-size:12px;">No periods scheduled today.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title">Upcoming Events</div><div class="card-sub">This week</div></div></div>
            <div class="card-bd" style="padding:14px;">
                <div class="event-list pwcw-scroll" style="max-height:340px;">
                    @forelse(($calendarEvents ?? collect())->take(12) as $event)
                        <div class="event-item">
                            <div class="event-date"><div class="event-day">{{ \Carbon\Carbon::parse($event->start_date)->format('d') }}</div><div class="event-mon">{{ \Carbon\Carbon::parse($event->start_date)->format('M') }}</div></div>
                            <div class="event-info"><div class="event-title">{{ $event->title }}</div><div class="event-sub">{{ Str::limit(strip_tags($event->description ?? ''), 40) ?: \Carbon\Carbon::parse($event->start_date)->format('l') }}</div></div>
                            @if(!empty($event->type))<span class="event-type" style="background:var(--accent-bg);color:var(--accent-dark);">{{ ucfirst($event->type) }}</span>@endif
                        </div>
                    @empty
                        <div style="text-align:center;padding:16px;color:var(--text-tertiary);font-size:12px;">No upcoming events.</div>
                    @endforelse
                </div>
            </div>
        </div>

        @if(!is_null($pwcwBuses))
        <div class="pwcw-card anim d7">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-bus" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Transport Status</div><div class="card-sub">Fleet overview</div></div></div>
            <div class="card-bd" style="padding:14px;">
                <div class="bus-list pwcw-scroll" style="max-height:300px;">
                    @php $pwcwBusGrads = ['grad-emerald','grad-amber','grad-sky','grad-rose','grad-teal']; @endphp
                    @forelse($pwcwBuses as $i => $v)
                        @php
                            $routeLabel = $v->transportRoutes->pluck('name')->filter()->implode(' · ');
                            $students = $v->transportRoutes->sum('students_count');
                            if ($v->is_trip_active) { $stTxt='On Trip'; $stC='var(--success)'; $stBg='var(--success-bg)'; }
                            elseif ($v->tracking_enabled) { $stTxt='Idle'; $stC='var(--accent)'; $stBg='var(--accent-bg)'; }
                            else { $stTxt='Offline'; $stC='var(--text-tertiary)'; $stBg='var(--content-bg)'; }
                        @endphp
                        <div class="bus-item">
                            <div class="bus-icon" style="background:var(--{{ $pwcwBusGrads[$i % count($pwcwBusGrads)] }});"><i class="fas fa-bus"></i></div>
                            <div class="bus-info"><div class="bus-name">{{ $v->vehicle_number ?? 'Vehicle' }}</div><div class="bus-route">{{ $routeLabel ?: ($v->driver_name ?? 'No route') }}@if($students) — {{ $students }} students @endif</div></div>
                            <div class="bus-status" style="background:{{ $stBg }};color:{{ $stC }};"><div class="pulse-dot" style="background:{{ $stC }};"></div> {{ $stTxt }}</div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:24px 16px;color:var(--text-tertiary);font-size:12px;">No vehicles configured.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        {{-- Finance-only card: fee chart data is populated solely on the admin
             (finance) path, so non-finance roles never render this empty box. --}}
        @if(!empty($pwcwFeeData))
        <div class="pwcw-card anim d8">
            <div class="card-hd"><div><div class="pwcw-card-title">Fee Collection Overview</div><div class="card-sub">Daily collections — last 15 days</div></div></div>
            <div class="card-bd"><div class="bar-chart" id="pwcw-barChart"></div></div>
            <div class="chart-legend"><div class="legend-item"><div class="legend-dot" style="background:var(--accent);"></div> Collected ({{ $curr }})</div></div>
        </div>
        @endif

        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-bullhorn" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Announcements</div><div class="card-sub">Latest notices</div></div><button type="button" class="pwcw-expand-btn" data-expand title="View all notices"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            <div class="card-bd" style="padding:14px;">
                @php $pwcwStaffGrads = ['grad-amber','grad-sky','grad-rose','grad-emerald','grad-violet','grad-teal']; @endphp
                <div class="pwcw-scroll" style="max-height:300px;">
                @forelse(($notices ?? collect())->take(8) as $notice)
                    <div class="announce-item">
                        <div class="announce-title">{{ $notice->title }}</div>
                        <div class="announce-text">{{ Str::limit(strip_tags($notice->content), 130) }}</div>
                        <div class="announce-footer">
                            <i class="far fa-clock"></i> {{ ($notice->published_at ?? $notice->created_at)?->diffForHumans() }}
                            @if(!empty($notice->priority) && $notice->priority !== 'normal')
                                <span class="act-tag" style="margin-left:4px;background:var(--accent-bg);color:var(--accent-dark);">{{ ucfirst($notice->priority) }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:16px;color:var(--text-tertiary);font-size:12px;">No announcements yet.</div>
                @endforelse
                </div>

                @if(($staffOnLeaveTodayList ?? collect())->isNotEmpty())
                <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--card-border);">
                    <div style="font-size:12px;font-weight:700;color:var(--text-primary);margin-bottom:8px;"><i class="fas fa-user-clock" style="margin-right:5px;color:var(--accent);font-size:11px;"></i>Staff on Leave Today ({{ $staffOnLeaveTodayList->count() }})</div>
                    <div class="staff-row">
                        @foreach($staffOnLeaveTodayList->take(6) as $i => $att)
                            @php $pwcwName = $att->staff?->user?->name ?? $att->staff?->name ?? 'Staff'; @endphp
                            <div class="staff-chip"><div class="staff-av" style="background:var(--{{ $pwcwStaffGrads[$i % count($pwcwStaffGrads)] }});">{{ Str::of($pwcwName)->explode(' ')->take(2)->map(fn($w) => Str::substr($w, 0, 1))->implode('') }}</div> {{ Str::of($pwcwName)->explode(' ')->first() }}</div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        @if(!is_null($pwcwExams))
        <div class="pwcw-card anim d8">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-file-alt" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Upcoming Exams</div><div class="card-sub">Next scheduled papers</div></div></div>
            <div class="card-bd" style="padding:14px;">
                <div class="exam-list pwcw-scroll" style="max-height:300px;">
                    @php $pwcwExamGrads = ['grad-sky','grad-violet','grad-emerald','grad-amber','grad-rose']; $pwcwExamIcons = ['fa-square-root-alt','fa-book','fa-flask','fa-globe-asia','fa-pen-nib']; @endphp
                    @forelse($pwcwExams as $i => $ex)
                        <div class="exam-item">
                            <div style="width:32px;height:32px;border-radius:8px;background:var(--{{ $pwcwExamGrads[$i % count($pwcwExamGrads)] }});display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;flex-shrink:0;"><i class="fas {{ $pwcwExamIcons[$i % count($pwcwExamIcons)] }}"></i></div>
                            <div style="flex:1;"><div class="exam-subject">{{ $ex->subject?->name ?? ($ex->exam?->name ?? 'Exam') }}</div><div class="exam-class">{{ $ex->schoolClass?->name ?? 'All Classes' }}@if($ex->exam?->name) — {{ $ex->exam->name }}@endif</div></div>
                            <div class="exam-date-text">{{ \Carbon\Carbon::parse($ex->exam_date)->format('d M') }}</div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:24px 16px;color:var(--text-tertiary);font-size:12px;">No upcoming exams.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        @if(!is_null($pwcwAdmissions))
        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-user-plus" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Admissions</div><div class="card-sub">Enquiry summary</div></div></div>
            <div class="card-bd">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div style="padding:14px;border-radius:var(--radius-sm);background:var(--success-bg);text-align:center;"><div style="font-size:24px;font-weight:800;color:var(--success);">{{ $pwcwAdmissions['admitted'] }}</div><div style="font-size:10.5px;color:var(--text-tertiary);font-weight:500;">Admitted</div></div>
                    <div style="padding:14px;border-radius:var(--radius-sm);background:var(--accent-bg);text-align:center;"><div style="font-size:24px;font-weight:800;color:var(--accent-dark);">{{ $pwcwAdmissions['pending'] }}</div><div style="font-size:10.5px;color:var(--text-tertiary);font-weight:500;">Pending</div></div>
                    <div style="padding:14px;border-radius:var(--radius-sm);background:var(--info-bg);text-align:center;"><div style="font-size:24px;font-weight:800;color:var(--info);">{{ $pwcwAdmissions['interested'] }}</div><div style="font-size:10.5px;color:var(--text-tertiary);font-weight:500;">Interested</div></div>
                    <div style="padding:14px;border-radius:var(--radius-sm);background:var(--danger-bg);text-align:center;"><div style="font-size:24px;font-weight:800;color:var(--danger);">{{ $pwcwAdmissions['rejected'] }}</div><div style="font-size:10.5px;color:var(--text-tertiary);font-weight:500;">Rejected</div></div>
                </div>
                @if(($pwcwAdmissions['capacity'] ?? 0) > 0)
                <div style="margin-top:14px;padding:12px;border-radius:var(--radius-sm);border:1px solid var(--card-border);">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;"><span style="font-size:11px;font-weight:600;color:var(--text-secondary);">Seat Capacity</span><span style="font-size:11px;font-weight:700;color:var(--accent-dark);">{{ $pwcwAdmissions['capacity'] }}%</span></div>
                    <div style="height:6px;background:#f5ede4;border-radius:3px;overflow:hidden;"><div style="height:100%;width:{{ min($pwcwAdmissions['capacity'], 100) }}%;background:var(--grad-accent);border-radius:3px;"></div></div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-birthday-cake" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Today's Birthdays</div><div class="card-sub">Students & Staff</div></div></div>
            <div class="card-bd" style="padding:14px;">
                <div class="pwcw-scroll" style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;max-height:240px;">
                    @php $pwcwBdayGrads = ['grad-pink','grad-amber','grad-violet','grad-sky','grad-emerald']; @endphp
                    @forelse(($upcomingBirthdays ?? collect())->take(10) as $i => $s)
                        @php
                            $pwcwCls = trim(($s->currentSession?->schoolClass->name ?? '') . ' ' . ($s->currentSession?->section->name ?? ''));
                            $pwcwTurns = $s->date_of_birth ? (now()->year - \Carbon\Carbon::parse($s->date_of_birth)->year) : null;
                        @endphp
                        <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:var(--radius-sm);border:1px solid var(--card-border);">
                            <div style="width:30px;height:30px;border-radius:50%;background:var(--{{ $pwcwBdayGrads[$i % count($pwcwBdayGrads)] }});display:flex;align-items:center;justify-content:center;font-size:13px;">🎂</div>
                            <div style="flex:1;"><div style="font-size:12.5px;font-weight:600;">{{ trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')) }}</div><div style="font-size:10.5px;color:var(--text-tertiary);">{{ $pwcwCls ?: 'Student' }}@if($pwcwTurns) — Turns {{ $pwcwTurns }}@endif</div></div>
                            <span style="font-size:10px;font-weight:600;color:var(--accent-dark);">{{ \Carbon\Carbon::parse($s->date_of_birth)->format('d M') }}</span>
                        </div>
                    @empty
                        <div style="text-align:center;padding:12px;color:var(--text-tertiary);font-size:12px;">No birthdays this week.</div>
                    @endforelse
                </div>
                @if(!is_null($pwcwLibrary))
                <div style="padding-top:12px;border-top:1px solid var(--card-border);">
                    <div style="font-size:12px;font-weight:700;color:var(--text-primary);margin-bottom:8px;"><i class="fas fa-book" style="margin-right:5px;color:var(--accent);font-size:11px;"></i>Library Today</div>
                    <div style="display:flex;gap:8px;">
                        <div style="flex:1;padding:8px;border-radius:6px;background:var(--success-bg);text-align:center;"><div style="font-size:16px;font-weight:800;color:var(--success);">{{ $pwcwLibrary['issued'] }}</div><div style="font-size:9px;color:var(--text-tertiary);font-weight:500;">Issued</div></div>
                        <div style="flex:1;padding:8px;border-radius:6px;background:var(--info-bg);text-align:center;"><div style="font-size:16px;font-weight:800;color:var(--info);">{{ $pwcwLibrary['returned'] }}</div><div style="font-size:9px;color:var(--text-tertiary);font-weight:500;">Returned</div></div>
                        <div style="flex:1;padding:8px;border-radius:6px;background:var(--danger-bg);text-align:center;"><div style="font-size:16px;font-weight:800;color:var(--danger);">{{ $pwcwLibrary['overdue'] }}</div><div style="font-size:9px;color:var(--text-tertiary);font-weight:500;">Overdue</div></div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Staff Snapshot (admin/HR) — helps balance the admin grid to a full row. --}}
        @if(!is_null($pwcwStaff))
        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-user-tie" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Staff Snapshot</div><div class="card-sub">Attendance today</div></div><button type="button" class="pwcw-expand-btn" data-expand title="View all staff"><i class="fas fa-up-right-and-down-left-from-center"></i></button></div>
            <div class="card-bd" style="padding:14px;">
                <div style="display:flex;gap:8px;margin-bottom:14px;">
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:var(--content-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--text-primary);">{{ $pwcwStaff['total'] }}</div><div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">Total Staff</div></div>
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:var(--success-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--success);">{{ $pwcwStaff['present'] }}</div><div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">Present</div></div>
                    <div style="flex:1;padding:10px 8px;border-radius:8px;background:var(--warning-bg);text-align:center;"><div style="font-size:20px;font-weight:800;color:var(--warning);">{{ $pwcwStaff['away'] }}</div><div style="font-size:9.5px;color:var(--text-tertiary);font-weight:500;">Away</div></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:600;color:var(--text-tertiary);margin-bottom:6px;"><span>Attendance</span><span style="color:var(--accent-dark);">{{ $pwcwStaff['pct'] }}%</span></div>
                <div style="height:6px;background:var(--content-bg);border-radius:3px;overflow:hidden;"><div style="height:100%;width:{{ min($pwcwStaff['pct'],100) }}%;background:var(--grad-accent);border-radius:3px;"></div></div>
                @if(!empty($pwcwStaff['list']) && count($pwcwStaff['list']))
                <div class="pwcw-scroll" style="max-height:240px;margin-top:14px;">
                    @php $pwcwStaffAv = ['grad-sky','grad-violet','grad-teal','grad-amber','grad-rose','grad-emerald']; @endphp
                    @foreach($pwcwStaff['list'] as $i => $m)
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 0;@if(!$loop->last)border-bottom:1px solid var(--card-border);@endif">
                        <div style="width:28px;height:28px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#fff;background:var(--{{ $pwcwStaffAv[$i % count($pwcwStaffAv)] }});">{{ Str::of($m['name'])->explode(' ')->take(2)->map(fn($w)=>Str::substr($w,0,1))->implode('') }}</div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:12.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $m['name'] }}</div>
                            <div style="font-size:10.5px;color:var(--text-tertiary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $m['designation'] }}</div>
                        </div>
                        @if($m['state'] === 'present')
                            <span style="font-size:10px;font-weight:600;padding:2px 8px;border-radius:100px;background:var(--success-bg);color:var(--success);white-space:nowrap;flex-shrink:0;"><i class="fas fa-check-circle" style="margin-right:3px;"></i>{{ $m['time'] ?: 'Present' }}</span>
                        @elseif($m['state'] === 'absent')
                            <span style="font-size:10px;font-weight:600;padding:2px 8px;border-radius:100px;background:var(--danger-bg);color:var(--danger);flex-shrink:0;">Absent</span>
                        @else
                            <span style="font-size:10px;font-weight:600;padding:2px 8px;border-radius:100px;background:var(--content-bg);color:var(--text-tertiary);flex-shrink:0;">Not marked</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Setup Status checklist (admin only) — reassuring "at a glance" config
             state, and fills the admin grid to an even 12 cards. --}}
        @if(!is_null($pwcwSetup))
        <div class="pwcw-card anim d9">
            <div class="card-hd"><div><div class="pwcw-card-title"><i class="fas fa-clipboard-check" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Setup Status</div><div class="card-sub">School configuration</div></div></div>
            <div class="card-bd" style="padding:8px 14px 14px;">
                @foreach($pwcwSetup as $label => $done)
                <div style="display:flex;align-items:center;gap:10px;padding:9px 0;@if(!$loop->last)border-bottom:1px dashed var(--card-border);@endif">
                    <div style="width:24px;height:24px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:10px;flex-shrink:0;@if($done)background:var(--grad-emerald);color:#fff;@else background:var(--content-bg);color:var(--text-tertiary);border:1px solid var(--card-border);@endif"><i class="fas {{ $done ? 'fa-check' : 'fa-minus' }}"></i></div>
                    <div style="flex:1;font-size:12.5px;font-weight:600;color:var(--text-primary);">{{ $label }}</div>
                    <span style="font-size:10px;font-weight:600;padding:2px 9px;border-radius:100px;@if($done)background:var(--success-bg);color:var(--success);@else background:var(--warning-bg);color:var(--warning);@endif">{{ $done ? 'Done' : 'Pending' }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modules Modal -->
<div class="pw-cw-modal-overlay" id="pwcw-modulesModal">
    <div class="pw-cw-modal-content">
        <button id="pwcw-closeModalBtn" style="position:absolute; top:20px; right:20px; background:#faf6f1; border:1px solid #f0e6d9; width:32px; height:32px; border-radius:8px; font-size:16px; cursor:pointer; color:#a29386; display:flex; align-items:center; justify-content:center; transition:all 0.2s;"><i class="fas fa-times"></i></button>
        <h2 style="margin-bottom:6px; font-size:20px; color:#2d1f10;"><i class="fas fa-layer-group" style="color:var(--tpl-primary, #d97706); margin-right:8px;"></i>All Ecosystem Modules</h2>
        <p style="color:#6b5b4d; margin-bottom:14px; font-size:12.5px;">Explore the full comprehensive suite of {{ count($pwcwTiles) }} premium modules.</p>
        <div class="pw-cw">
        <div class="pwcw-search pwcw-modal-search"><i class="fas fa-search"></i><input id="pwcw-modalSearch" type="text" placeholder="Search all modules…" aria-label="Search all modules"></div>
        <div class="mods-grid-mega" id="pwcw-modalGrid" style="overflow-y: auto; padding-right:12px; padding-bottom:12px; margin-top:14px;">
            @foreach($pwcwTiles as $tile)
                <a href="{{ $tile['route'] && \Illuminate\Support\Facades\Route::has($tile['route']) ? route($tile['route']) : '#' }}" class="mod-tile" data-name="{{ Str::lower($tile['text']) }}">
                    <div class="mod-icon" style="background:var(--{{ $tile['grad'] }});"><i class="{{ $tile['icon'] }}"></i></div>
                    <div class="mod-name">{{ $tile['text'] }}</div>
                </a>
            @endforeach
            <div class="mod-name pwcw-modal-noresults" style="grid-column:1/-1;text-align:center;padding:20px;color:var(--text-tertiary);display:none;">No modules match your search.</div>
        </div></div>
    </div>
</div>

{{-- Generic card detail modal: any card with a [data-expand] header button opens
     here — its content is cloned in and shown full-size, height caps removed. --}}
<div class="pw-cw-modal-overlay" id="pwcw-detailModal">
    <div class="pw-cw-modal-content" style="max-width:720px;">
        <button id="pwcw-detailClose" style="position:absolute; top:20px; right:20px; background:#faf6f1; border:1px solid #f0e6d9; width:32px; height:32px; border-radius:8px; font-size:16px; cursor:pointer; color:#a29386; display:flex; align-items:center; justify-content:center; transition:all 0.2s;"><i class="fas fa-times"></i></button>
        <h2 style="margin-bottom:14px; font-size:20px; color:#2d1f10;"><i class="fas fa-up-right-and-down-left-from-center" style="color:var(--tpl-primary, #d97706); margin-right:8px; font-size:16px;"></i><span id="pwcw-detailTitle">Details</span></h2>
        <div class="pw-cw">
            <div id="pwcw-detailBody" class="pw-cw-detail-body"></div>
        </div>
    </div>
</div>
@stop

@push('js')
<script>
(function() {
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
        ['pwcw-s1','pwcw-s2','pwcw-s3','pwcw-s4','pwcw-s5'].forEach(function(id) {
            countUp(document.getElementById(id));
        });
    }, 250);

    var labels = @json($pwcwFeeLabels);
    var values = @json(array_map('floatval', $pwcwFeeData));
    var maxVal = Math.max.apply(null, values.length ? values : [0]) || 1;
    var ch = document.getElementById('pwcw-barChart');
    if (ch) {
        labels.forEach(function(lbl, i) {
            var val = values[i] || 0;
            var g = document.createElement('div'); g.className = 'bar-group';
            var s = document.createElement('div'); s.className = 'bar-stack';
            var bc = document.createElement('div'); bc.className = 'bar';
            bc.style.height = Math.max((val / maxVal) * 92, val > 0 ? 4 : 0) + '%';
            bc.style.background = 'var(--accent)'; bc.style.animationDelay = (i*0.05)+'s';
            bc.title = lbl + ': ' + val.toLocaleString('en-IN');
            s.appendChild(bc);
            var lb = document.createElement('div'); lb.className = 'bar-lbl'; lb.textContent = lbl;
            g.appendChild(s); g.appendChild(lb); ch.appendChild(g);
        });
    }

    var modal = document.getElementById('pwcw-modulesModal');
    var moreBtn = document.getElementById('pwcw-moreModsBtn');
    var closeBtn = document.getElementById('pwcw-closeModalBtn');
    function openModal(){ if(modal){ modal.style.display='flex'; var ms=document.getElementById('pwcw-modalSearch'); if(ms){ ms.value=''; filterModal(); setTimeout(function(){ms.focus();},60); } } }
    function closeModal(){ if(modal) modal.style.display='none'; }
    if (moreBtn && modal) moreBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });

    // ── Generic card detail modal: expand any card with a [data-expand] button ──
    var detailModal = document.getElementById('pwcw-detailModal');
    var detailBody = document.getElementById('pwcw-detailBody');
    var detailTitle = document.getElementById('pwcw-detailTitle');
    var detailClose = document.getElementById('pwcw-detailClose');
    function showDetail(title, html) {
        if (!detailModal || !detailBody) return;
        detailTitle.textContent = title || 'Details';
        detailBody.innerHTML = html || '';
        // Strip inline height caps so the full content shows (the modal scrolls).
        detailBody.querySelectorAll('[style*="max-height"]').forEach(function(el) { el.style.maxHeight = 'none'; });
        detailModal.style.display = 'flex';
        detailModal.scrollTop = 0; detailBody.scrollTop = 0;
    }
    function openDetailCard(card) {
        if (!card) return;
        var t = card.querySelector('.pwcw-card-title');
        var tmp = document.createElement('div');
        // Clone the card body (everything except its header) into the modal.
        Array.prototype.forEach.call(card.children, function(ch) {
            if (ch.classList && ch.classList.contains('card-hd')) return;
            tmp.appendChild(ch.cloneNode(true));
        });
        showDetail(t ? t.textContent.trim() : 'Details', tmp.innerHTML);
    }
    function closeDetail() { if (detailModal) detailModal.style.display = 'none'; }
    document.querySelectorAll('[data-expand]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            openDetailCard(btn.closest('.pwcw-card'));
        });
    });
    // Per-item drill-down: click any activity row to read its full detail.
    document.addEventListener('click', function(e) {
        var item = e.target.closest('.act-item[data-act-open]');
        if (!item) return;
        var det = item.querySelector('.pwcw-act-detail');
        if (det) showDetail(det.getAttribute('data-title') || 'Details', det.innerHTML);
    });
    if (detailClose) detailClose.addEventListener('click', closeDetail);
    if (detailModal) detailModal.addEventListener('click', function(e) { if (e.target === detailModal) closeDetail(); });

    // ── Ecosystem Hub: search + category tabs ──
    var hubGrid = document.getElementById('pwcw-hubGrid');
    var hubSearch = document.getElementById('pwcw-hubSearch');
    var hubTabs = document.getElementById('pwcw-hubTabs');
    var activeCat = 'all';

    function filterHub() {
        if (!hubGrid) return;
        var q = (hubSearch && hubSearch.value.trim().toLowerCase()) || '';
        var tiles = hubGrid.querySelectorAll('.mod-tile');
        var shown = 0;
        tiles.forEach(function(t) {
            if (t.id === 'pwcw-moreModsBtn') { t.style.display = (!q && activeCat === 'all') ? '' : 'none'; return; }
            var name = t.getAttribute('data-name') || '';
            var cat = t.getAttribute('data-cat') || '';
            var isExtra = t.classList.contains('pwcw-extra');
            var catOk = activeCat === 'all' || cat === activeCat;
            var nameOk = !q || name.indexOf(q) !== -1;
            // Default view: featured only. While searching, extras can surface too.
            var featOk = q ? true : !isExtra;
            var vis = catOk && nameOk && featOk;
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
        hubTabs.querySelectorAll('.tab-btn').forEach(function(x){ x.classList.remove('active'); });
        b.classList.add('active');
        filterHub();
    });

    // ── Modal: search across all modules ──
    var modalGrid = document.getElementById('pwcw-modalGrid');
    var modalSearch = document.getElementById('pwcw-modalSearch');
    function filterModal() {
        if (!modalGrid) return;
        var q = (modalSearch && modalSearch.value.trim().toLowerCase()) || '';
        var shown = 0;
        modalGrid.querySelectorAll('.mod-tile').forEach(function(t) {
            var name = t.getAttribute('data-name') || '';
            var vis = !q || name.indexOf(q) !== -1;
            t.style.display = vis ? '' : 'none';
            if (vis) shown++;
        });
        var nr = modalGrid.querySelector('.pwcw-modal-noresults');
        if (nr) nr.style.display = shown === 0 ? '' : 'none';
    }
    if (modalSearch) modalSearch.addEventListener('input', filterModal);

    // ── Keyboard: "/" or Ctrl/Cmd+K focus hub search; Esc clears/closes ──
    document.addEventListener('keydown', function(e) {
        var typing = /^(INPUT|TEXTAREA)$/.test(document.activeElement && document.activeElement.tagName);
        if (e.key === '/' && !typing && hubSearch) { e.preventDefault(); hubSearch.focus(); }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && hubSearch) { e.preventDefault(); hubSearch.focus(); }
        if (e.key === 'Escape') {
            if (detailModal && detailModal.style.display === 'flex') { closeDetail(); }
            else if (modal && modal.style.display === 'flex') { closeModal(); }
            else if (document.activeElement === hubSearch) { hubSearch.value = ''; filterHub(); hubSearch.blur(); }
        }
    });
})();
</script>
@endpush
