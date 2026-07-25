@extends('adminlte::page')

@section('title', 'Branch Overview')

@section('content_header')
@stop

{{--
    Group Admin (multi-branch head office) dashboard on the shared Command
    Center (.pw-cw) skin — same design language as the root superadmin
    Platform Command Center and the school-side Command Center theme.
--}}

@push('css')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/pwcw-dashboard.css') }}?v={{ @filemtime(public_path('css/pwcw-dashboard.css')) ?: 1 }}">
@php
    // Same platform accent as the root superadmin console (Theme Engine setting).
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
    // The layout adapts to how many branches this admin manages: a single-branch
    // account must not be left staring at a two-thirds-empty grid and a
    // comparison table that only repeats the one card above it.
    $branchCount = $branches->count();
    $isSingle    = $branchCount === 1;

    $pwsaHour = (int) now()->format('G');
    $pwsaGreet = $pwsaHour < 12 ? 'Good Morning' : ($pwsaHour < 17 ? 'Good Afternoon' : 'Good Evening');
    $pwsaRowGrads = ['grad-sky', 'grad-pink', 'grad-amber', 'grad-teal', 'grad-violet', 'grad-emerald'];
    $pwsaInitials = fn ($name) => Str::of(trim($name ?: 'S'))->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
@endphp
<div class="pw-cw pw-sa" style="--pwsa-accent: {{ $pwsaAccent }};">
    <!-- Page Header -->
    <div class="page-header anim">
        <div>
            <span class="pwsa-eyebrow"><i class="fas fa-sitemap"></i> Head Office · Branch Network</span>
            <h1>{{ $pwsaGreet }}, {{ Str::of(auth()->user()->name ?? 'Admin')->explode(' ')->first() }} 👋</h1>
            <p><i class="fas fa-sitemap" style="color:var(--accent);margin-right:4px;"></i>You manage {{ $totalBranches }} {{ Str::plural('branch', $totalBranches) }} — {{ now()->format('l, d F Y') }}</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('superadmin.schools.index') }}" class="pwcw-btn pwcw-btn-primary"><i class="fas fa-university"></i> {{ $isSingle ? 'Open Branch' : 'All Branches' }}</a>
        </div>
    </div>

    <!-- ROLL-UP KPIs -->
    <div class="stats-row pwsa-cols-4">
        <div class="stat-card anim d1">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-sky);"><i class="fas {{ $isSingle ? 'fa-calendar-check' : 'fa-sitemap' }}"></i></div></div>
            @if(! $isSingle)
                <div class="stat-value">{{ $totalBranches }}</div>
                <div class="stat-label">Branches</div>
            @elseif($branches->first()['attendance_taken'])
                {{-- "Branches: 1" tells a single-branch admin nothing, so this
                     slot carries today's attendance instead. --}}
                <div class="stat-value">{{ number_format($attendanceToday) }}</div>
                <div class="stat-label">Present Today</div>
            @else
                <div class="stat-value" style="font-size:16px;padding-top:6px;">Not marked yet</div>
                <div class="stat-label">Present Today</div>
            @endif
        </div>
        <div class="stat-card anim d2">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-emerald);"><i class="fas fa-user-graduate"></i></div></div>
            <div class="stat-value">{{ number_format($totalStudents) }}</div>
            <div class="stat-label">Total Students</div>
        </div>
        <div class="stat-card anim d3">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-violet);"><i class="fas fa-chalkboard-teacher"></i></div></div>
            <div class="stat-value">{{ number_format($totalStaff) }}</div>
            <div class="stat-label">Total Staff</div>
        </div>
        <div class="stat-card anim d4">
            <div class="stat-top"><div class="stat-icon" style="background:var(--grad-accent);"><i class="fas fa-hand-holding-usd"></i></div></div>
            @if($sharedCurrency !== null)
                <div class="stat-value">{{ $sharedCurrency }}{{ number_format($totalCollected) }}</div>
            @else
                {{-- Branches bill in different currencies; a single total would
                     be meaningless, so show per-branch only. --}}
                <div class="stat-value" style="font-size:16px;padding-top:6px;">See per branch</div>
            @endif
            <div class="stat-label">Collected This Month</div>
        </div>
    </div>

    @if($branches->isEmpty())
        <div class="pwcw-card anim d5">
            <div class="card-bd" style="text-align:center;padding:48px 16px;color:var(--text-tertiary);">
                <i class="fas fa-sitemap" style="font-size:28px;margin-bottom:12px;display:block;color:var(--text-muted);"></i>
                <div style="font-size:13.5px;font-weight:600;color:var(--text-secondary);">No branches have been assigned to your account yet.</div>
                <div style="font-size:11.5px;margin-top:4px;">Ask a root superadmin to assign schools to you.</div>
            </div>
        </div>
    @else
        @if($isSingle)
            {{-- Single branch: the card and the activity feed sit side by side so
                 the page doesn't trail off into empty grid columns. --}}
            <div class="grid-2">
                @include('superadmin.partials.branch-card', ['branch' => $branches->first()])
                @include('superadmin.partials.branch-signins', ['showBranchName' => false])
            </div>
        @else
            <div class="pwcw-flow">
                @foreach($branches as $branch)
                    @include('superadmin.partials.branch-card', ['branch' => $branch])
                @endforeach
            </div>

            <div class="grid-2">
                @include('superadmin.partials.branch-comparison')
                @include('superadmin.partials.branch-signins', ['showBranchName' => true])
            </div>
        @endif

        {{-- Capability band — fills the tail of the page and orients a new
             Group Admin toward what their role can actually reach. --}}
        @include('superadmin.partials.branch-capabilities')
    @endif
</div>
@stop
