@extends('adminlte::page')

@section('title', 'Live Classes')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Live Classes</h3>
        <small class="text-muted">Schedule, host &amp; track your virtual classrooms</small>
    </div>
    <div class="d-flex align-items-center" style="gap:.5rem;">
        @can('live_class.settings')
            <a href="{{ route('school.study-center.live-classes.settings') }}" class="btn lc-btn-ghost"
               data-lcd-open="settings" data-lcd-url="{{ route('school.study-center.live-classes.settings') }}" data-lcd-title="Live Class Providers">
                <i class="fas fa-sliders-h mr-1"></i> Provider Settings
            </a>
        @endcan
        <a href="{{ route('school.study-center.live-classes.create') }}" class="btn lc-btn-primary"
           data-lcd-open="create" data-lcd-url="{{ route('school.study-center.live-classes.create') }}" data-lcd-title="Schedule a Class">
            <i class="fas fa-plus mr-2"></i> Schedule Class
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if(empty(config('services.jitsi.app_id')) || empty(config('services.jitsi.secret')))
    <div class="lc-notice mb-3">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <div>
            <strong>Jitsi is using the shared public server.</strong>
            <code>meet.jit.si</code> now requires the host to sign in and limits meetings. For reliable rooms,
            configure a self-hosted server or 8x8 JaaS in
            @can('live_class.settings')<a href="{{ route('school.study-center.live-classes.settings') }}">Provider Settings</a>@else Provider Settings @endcan,
            or use the <strong>External Link</strong> / <strong>Zoom</strong> providers.
        </div>
    </div>
@endif

@php
    $liveCount = $upcoming_classes->filter(fn($c) => $c->isLive())->count();
    $scheduledCount = $upcoming_classes->filter(fn($c) => $c->isScheduled())->count();
    $pastTotal = method_exists($past_classes, 'total') ? $past_classes->total() : $past_classes->count();
    $providerMeta = [
        'jitsi'         => ['label' => 'Jitsi',    'class' => 'is-jitsi'],
        'zoom'          => ['label' => 'Zoom',     'class' => 'is-zoom'],
        'external_link' => ['label' => 'External', 'class' => 'is-external'],
        'external'      => ['label' => 'External', 'class' => 'is-external'],
    ];
@endphp

{{-- Stat strip --}}
<div class="lc-stats mb-3">
    <div class="lc-stat">
        <span class="lc-stat-ico" style="background:#fef2f2;color:#ef4444;"><i class="fas fa-circle"></i></span>
        <div><div class="lc-stat-num">{{ $liveCount }}</div><div class="lc-stat-lbl">Live now</div></div>
    </div>
    <div class="lc-stat">
        <span class="lc-stat-ico" style="background:var(--tpl-primary-soft);color:var(--tpl-primary);"><i class="fas fa-clock"></i></span>
        <div><div class="lc-stat-num">{{ $scheduledCount }}</div><div class="lc-stat-lbl">Upcoming</div></div>
    </div>
    <div class="lc-stat">
        <span class="lc-stat-ico" style="background:#f3f4f6;color:#6b7280;"><i class="fas fa-history"></i></span>
        <div><div class="lc-stat-num">{{ $pastTotal }}</div><div class="lc-stat-lbl">Past classes</div></div>
    </div>
</div>

{{-- Toolbar --}}
<div class="lc-toolbar mb-3">
    <div class="input-group lc-search">
        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
        <input type="text" id="lc-search" class="form-control" placeholder="Search by title, teacher or subject...">
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
        <div class="lc-pills">
            <button type="button" class="lc-pill active" data-filter="all">All <span class="lc-pill-count">{{ $upcoming_classes->count() }}</span></button>
            <button type="button" class="lc-pill" data-filter="live"><i class="fas fa-circle mr-1" style="font-size:7px;color:#ef4444;"></i>Live <span class="lc-pill-count">{{ $liveCount }}</span></button>
            <button type="button" class="lc-pill" data-filter="scheduled"><i class="far fa-clock mr-1"></i>Scheduled <span class="lc-pill-count">{{ $scheduledCount }}</span></button>
        </div>
        <div class="lc-seg">
            <button type="button" class="lc-seg-btn active" data-view="list"><i class="fas fa-th-large"></i></button>
            <button type="button" class="lc-seg-btn" data-view="calendar"><i class="fas fa-calendar-alt"></i></button>
        </div>
        @if($showAll)
            <a href="{{ route('school.study-center.live-classes.index') }}" class="btn lc-btn-ghost btn-sm" title="Show only the current session"><i class="fas fa-filter mr-1"></i> This session</a>
        @else
            <a href="{{ route('school.study-center.live-classes.index', ['session' => 'all']) }}" class="btn lc-btn-ghost btn-sm" title="Show classes from every session"><i class="fas fa-layer-group mr-1"></i> All sessions</a>
        @endif
    </div>
</div>

{{-- ============ LIST VIEW ============ --}}
<div id="lc-list-view">
    <div class="row" id="lc-grid">
        @forelse($upcoming_classes as $class)
            @php
                $user = auth()->user();
                $isTeacher = $user->staff && $class->staff_id === $user->staff->id;
                $isAdmin = $user->can('live_class.manage_all') || $user->can('study.live_class.manage');
                $isModerator = $isTeacher || $isAdmin;
                $isJitsi = $class->provider === 'jitsi';
                $status = $class->isLive() ? 'live' : ($class->isEnded() ? 'ended' : 'scheduled');
                $pm = $providerMeta[$class->provider] ?? ['label' => 'Meeting', 'class' => 'is-external'];
                $searchKey = strtolower($class->title.' '.optional(optional($class->staff)->user)->name.' '.optional($class->subject)->name);
            @endphp
            <div class="col-xl-4 col-lg-6 mb-3 lc-card-item" data-status="{{ $status }}" data-search="{{ $searchKey }}">
                <div class="lc-card lc-status-{{ $status }} h-100 d-flex flex-column">
                    <div class="lc-card-head">
                        <div class="lc-badges">
                            @if($status === 'live')
                                <span class="lc-status-badge is-live"><span class="lc-dot"></span> LIVE NOW</span>
                            @elseif($status === 'ended')
                                <span class="lc-status-badge is-ended"><i class="fas fa-check mr-1"></i> Ended</span>
                            @else
                                <span class="lc-status-badge is-scheduled"><i class="far fa-clock mr-1"></i> Scheduled</span>
                            @endif
                            <span class="lc-provider-chip {{ $pm['class'] }}">{{ $pm['label'] }}</span>
                        </div>
                        @if($isModerator || $isAdmin)
                            <div class="lc-card-actions">
                                <a href="{{ route('school.study-center.live-classes.edit', $class) }}" class="lc-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                <form action="{{ route('school.study-center.live-classes.destroy', $class) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Cancel and delete this class?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="lc-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div class="lc-card-body">
                        <h5 class="lc-title" title="{{ $class->title }}">{{ $class->title }}</h5>
                        <div class="lc-subject">
                            <i class="fas fa-book-open mr-1 text-muted"></i>{{ optional($class->subject)->name ?? 'N/A' }}
                            <span class="lc-sep">•</span>
                            <span class="lc-classchip">{{ optional($class->schoolClass)->name ?? 'N/A' }} - {{ optional($class->section)->name ?? 'N/A' }}</span>
                        </div>

                        <div class="lc-meta">
                            <div class="lc-meta-row"><i class="fas fa-user-tie"></i> {{ optional(optional($class->staff)->user)->name ?? 'Unassigned' }}</div>
                            <div class="lc-meta-row"><i class="far fa-calendar"></i> {{ $class->start_time->format('d M Y, h:i A') }}</div>
                            <div class="lc-meta-row">
                                <i class="far fa-hourglass"></i> {{ $class->duration_minutes }} min
                                <span class="lc-when">· {{ $class->start_time->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="lc-card-foot mt-auto">
                        @if($class->isScheduled())
                            @if($isModerator)
                                <form action="{{ route('school.study-center.live-classes.start', $class) }}" method="POST" class="flex-grow-1 m-0">
                                    @csrf
                                    <button type="submit" class="btn lc-btn-primary btn-block"><i class="fas fa-play mr-1"></i> Start Class</button>
                                </form>
                            @elseif(!$isJitsi && $class->meeting_link)
                                <a href="{{ $class->meeting_link }}" target="_blank" rel="noopener" class="btn lc-btn-primary btn-block flex-grow-1"><i class="fas fa-sign-in-alt mr-1"></i> Join</a>
                            @else
                                <button class="btn lc-btn-muted btn-block flex-grow-1" disabled><i class="fas fa-lock mr-1"></i> Not started</button>
                            @endif
                        @elseif($class->isLive())
                            @if($isJitsi)
                                <a href="{{ route('school.study-center.live-classes.room', $class) }}" class="btn lc-btn-live btn-block flex-grow-1"><i class="fas fa-sign-in-alt mr-1"></i> {{ $isModerator ? 'Resume' : 'Join Class' }}</a>
                            @elseif($class->meeting_link)
                                <a href="{{ $class->meeting_link }}" target="_blank" rel="noopener" class="btn lc-btn-live btn-block flex-grow-1"><i class="fas fa-external-link-alt mr-1"></i> Join</a>
                            @endif
                        @endif
                        @if($isModerator || $isAdmin)
                            <a href="{{ route('school.study-center.live-classes.attendance', $class) }}" class="lc-icon-btn lc-foot-icon" title="Attendance"><i class="fas fa-clipboard-list"></i></a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="lc-empty">
                    <i class="fas fa-video-slash"></i>
                    <h5>No live or upcoming classes</h5>
                    <p>Schedule a virtual class for any class &amp; section — host it on Jitsi, Zoom or an external link.</p>
                    <a href="{{ route('school.study-center.live-classes.create') }}" class="btn lc-btn-primary"
                       data-lcd-open="create" data-lcd-url="{{ route('school.study-center.live-classes.create') }}" data-lcd-title="Schedule a Class"><i class="fas fa-plus mr-1"></i> Schedule a Class</a>
                </div>
            </div>
        @endforelse
    </div>
    <div class="text-center py-4 d-none" id="lc-no-results">
        <i class="fas fa-search fa-2x text-muted mb-2"></i>
        <p class="text-muted">No classes match your search.</p>
    </div>

    {{-- Past Classes --}}
    @if($pastTotal > 0)
        <div class="lc-section-label"><i class="fas fa-history mr-2"></i> Past Classes</div>
        <div class="lc-panel">
            <div class="table-responsive">
                <table class="table lc-table mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>@term('class')</th>
                            <th>@term('subject')</th>
                            <th>Date</th>
                            <th class="text-center">Attendance</th>
                            <th class="text-center">Recording</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($past_classes as $class)
                            @php $pm = $providerMeta[$class->provider] ?? ['label' => 'Meeting', 'class' => 'is-external']; @endphp
                            <tr>
                                <td>
                                    <span class="lc-t-title">{{ $class->title }}</span>
                                    <span class="lc-provider-chip {{ $pm['class'] }} ml-1">{{ $pm['label'] }}</span>
                                </td>
                                <td><span class="lc-classchip">{{ optional($class->schoolClass)->name ?? 'N/A' }} - {{ optional($class->section)->name ?? 'N/A' }}</span></td>
                                <td class="text-muted">{{ optional($class->subject)->name ?? 'N/A' }}</td>
                                <td class="text-muted">{{ $class->start_time->format('d M Y, h:i A') }}</td>
                                <td class="text-center">
                                    @if($class->provider === 'jitsi')
                                        <a href="{{ route('school.study-center.live-classes.attendance', $class) }}" class="lc-chip-link">
                                            <i class="fas fa-clipboard-list mr-1"></i>{{ $class->getUniqueAttendedCount() }} / {{ $class->getStudentCount() }}
                                        </a>
                                    @else
                                        <a href="{{ route('school.study-center.live-classes.attendance', $class) }}" class="lc-chip-link is-muted"><i class="fas fa-clipboard-list mr-1"></i>Roll</a>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($class->recording_link)
                                        <a href="{{ $class->recording_link }}" target="_blank" rel="noopener" class="lc-chip-link"><i class="fas fa-play-circle mr-1"></i>Watch</a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('school.study-center.live-classes.edit', $class) }}" class="lc-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(method_exists($past_classes, 'links'))
                <div class="d-flex justify-content-end p-2">{{ $past_classes->links() }}</div>
            @endif
        </div>
    @endif
</div>

{{-- ============ CALENDAR VIEW ============ --}}
<div id="lc-calendar-view" class="d-none">
    <div class="lc-panel p-3">
        <div id="calendar"></div>
    </div>
</div>

@include('school.study-center.live-classes._drawer')
@stop

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
<style>
    :root { --lc-indigo:var(--tpl-primary); --lc-indigo2:var(--tpl-primary-2); }

    /* Buttons */
    .lc-btn-primary{background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));color:#fff !important;border:none;font-weight:600;border-radius:8px;padding:8px 16px;box-shadow:0 2px 8px color-mix(in srgb, var(--tpl-primary) 28%, transparent);transition:filter .15s,box-shadow .15s;}
    .lc-btn-primary:hover{filter:brightness(1.06);box-shadow:0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent);color:#fff;}
    .lc-btn-live{background:linear-gradient(135deg,#f87171,#ef4444);color:#fff !important;border:none;font-weight:600;border-radius:8px;padding:8px 16px;box-shadow:0 2px 8px rgba(239,68,68,.28);}
    .lc-btn-live:hover{filter:brightness(1.05);color:#fff;}
    .lc-btn-muted{background:#f3f4f6;color:#9ca3af !important;border:none;font-weight:600;border-radius:8px;padding:8px 16px;}
    .lc-btn-ghost{background:#fff;color:#4b5563 !important;border:1px solid #d1d5db;border-radius:8px;padding:7px 14px;transition:background-color .15s,border-color .15s;}
    .lc-btn-ghost:hover{background:#f9fafb;border-color:#9ca3af;}

    /* Notice */
    .lc-notice{display:flex;align-items:flex-start;gap:2px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:12px 14px;}
    .lc-notice i{margin-top:3px;}
    .lc-notice a{color:#92400e;text-decoration:underline;font-weight:600;}

    /* Stat strip */
    .lc-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
    .lc-stat{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--tpl-border);border-radius:12px;padding:14px 16px;}
    .lc-stat-ico{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:14px;}
    .lc-stat-num{font-size:1.4rem;font-weight:700;color:#111827;line-height:1;}
    .lc-stat-lbl{font-size:.78rem;color:#6b7280;margin-top:3px;}

    /* Toolbar */
    .lc-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;background:#fff;border:1px solid var(--tpl-border);border-radius:12px;padding:10px 12px;}
    .lc-search{max-width:320px;margin:0;}
    .lc-search .input-group-text{background:#fff;border-right:none;color:#9ca3af;border-radius:8px 0 0 8px;}
    .lc-search .form-control{border-left:none;border-radius:0 8px 8px 0;}
    .lc-search .form-control:focus{box-shadow:none;border-color:#ced4da;}
    .lc-pills{display:flex;gap:6px;flex-wrap:wrap;}
    .lc-pill{border:1px solid var(--tpl-border);background:#fff;color:#4b5563;border-radius:999px;padding:5px 14px;font-size:13px;cursor:pointer;transition:.15s;}
    .lc-pill:hover{background:#f3f4f6;}
    .lc-pill.active{background:var(--lc-indigo);border-color:var(--lc-indigo);color:#fff;}
    .lc-pill-count{display:inline-block;background:rgba(0,0,0,.08);border-radius:999px;padding:0 7px;font-size:11px;margin-left:4px;}
    .lc-pill.active .lc-pill-count{background:rgba(255,255,255,.22);}
    .lc-seg{display:inline-flex;background:#f3f4f6;border-radius:8px;padding:2px;}
    .lc-seg-btn{border:none;background:transparent;color:#6b7280;border-radius:6px;padding:5px 12px;cursor:pointer;transition:.15s;}
    .lc-seg-btn.active{background:#fff;color:var(--lc-indigo);box-shadow:0 1px 2px rgba(0,0,0,.08);}

    /* Card */
    .lc-card{background:#fff;border:1px solid var(--tpl-border);border-radius:12px;overflow:hidden;transition:box-shadow .18s,border-color .18s;position:relative;}
    .lc-card::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:#e5e7eb;}
    .lc-card:hover{border-color:var(--tpl-primary-border);box-shadow:0 6px 20px rgba(17,24,39,.08);}
    .lc-status-live::before{background:#ef4444;}
    .lc-status-scheduled::before{background:var(--lc-indigo);}
    .lc-status-ended::before{background:#9ca3af;}

    .lc-card-head{display:flex;align-items:flex-start;justify-content:space-between;padding:12px 14px 0 18px;}
    .lc-badges{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}
    .lc-status-badge{display:inline-flex;align-items:center;font-size:.68rem;font-weight:700;letter-spacing:.02em;border-radius:999px;padding:3px 9px;text-transform:uppercase;}
    .lc-status-badge.is-live{background:#fef2f2;color:#dc2626;}
    .lc-status-badge.is-scheduled{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .lc-status-badge.is-ended{background:#f3f4f6;color:#6b7280;}
    .lc-dot{width:7px;height:7px;border-radius:50%;background:#dc2626;margin-right:5px;animation:lc-pulse 1.3s infinite;}
    @keyframes lc-pulse{0%,100%{opacity:1;}50%{opacity:.25;}}
    .lc-provider-chip{font-size:.64rem;font-weight:600;border-radius:999px;padding:2px 8px;}
    .lc-provider-chip.is-jitsi{background:var(--tpl-primary-soft);color:var(--tpl-primary-deep);}
    .lc-provider-chip.is-zoom{background:#eff6ff;color:#1d4ed8;}
    .lc-provider-chip.is-external{background:#f3f4f6;color:#4b5563;}

    .lc-card-actions{display:flex;gap:2px;flex-shrink:0;}
    .lc-icon-btn{width:30px;height:30px;border:none;background:transparent;border-radius:6px;color:#9ca3af;font-size:12px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;text-decoration:none;}
    .lc-icon-btn:hover{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .lc-icon-btn.is-danger:hover{background:#fef2f2;color:#dc2626;}

    .lc-card-body{padding:8px 14px 12px 18px;}
    .lc-title{font-size:1rem;font-weight:700;color:#111827;margin:6px 0 4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .lc-subject{font-size:.82rem;color:#374151;margin-bottom:10px;}
    .lc-sep{color:#d1d5db;margin:0 5px;}
    .lc-classchip{display:inline-block;background:#f3f4f6;color:#374151;border-radius:6px;padding:1px 7px;font-size:.72rem;font-weight:600;}
    .lc-meta{display:flex;flex-direction:column;gap:5px;}
    .lc-meta-row{font-size:.8rem;color:#6b7280;}
    .lc-meta-row i{width:15px;color:#9ca3af;margin-right:4px;}
    .lc-when{color:#9ca3af;}

    .lc-card-foot{display:flex;align-items:center;gap:8px;padding:10px 14px 12px 18px;border-top:1px solid #f3f4f6;}
    .lc-foot-icon{border:1px solid var(--tpl-border);flex-shrink:0;}

    /* Empty */
    .lc-empty{background:#fff;border:1px dashed #d1d5db;border-radius:12px;text-align:center;padding:48px 24px;}
    .lc-empty i{font-size:2.4rem;color:#d1d5db;margin-bottom:14px;}
    .lc-empty h5{color:#374151;font-weight:700;}
    .lc-empty p{color:#9ca3af;max-width:420px;margin:6px auto 18px;}

    /* Section label + past panel */
    .lc-section-label{font-size:.95rem;font-weight:700;color:#374151;margin:22px 0 12px;}
    .lc-panel{background:#fff;border:1px solid var(--tpl-border);border-radius:12px;overflow:hidden;}
    .lc-table{margin:0;}
    .lc-table thead th{border:none;background:#f9fafb;color:#6b7280;font-size:.72rem;text-transform:uppercase;letter-spacing:.03em;font-weight:600;padding:10px 14px;}
    .lc-table tbody td{border-top:1px solid #f3f4f6;padding:12px 14px;vertical-align:middle;font-size:.85rem;}
    .lc-t-title{font-weight:600;color:#111827;}
    .lc-chip-link{display:inline-flex;align-items:center;font-size:.75rem;font-weight:600;color:#047857;background:#ecfdf5;border-radius:999px;padding:3px 10px;text-decoration:none;}
    .lc-chip-link:hover{filter:brightness(.97);color:#047857;}
    .lc-chip-link.is-muted{color:#6b7280;background:#f3f4f6;}

    #calendar{font-family:inherit;}
    .fc-event{cursor:pointer;padding:2px 4px;}

    @media (max-width:576px){ .lc-stats{grid-template-columns:1fr;} }
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
$(document).ready(function () {
    // ---- Filter pills + search ----
    var activeFilter = 'all';
    function applyFilter() {
        var q = ($('#lc-search').val() || '').toLowerCase().trim();
        var shown = 0;
        $('.lc-card-item').each(function () {
            var matchStatus = (activeFilter === 'all') || $(this).data('status') === activeFilter;
            var matchSearch = !q || String($(this).data('search')).indexOf(q) !== -1;
            var show = matchStatus && matchSearch;
            $(this).toggle(show);
            if (show) shown++;
        });
        $('#lc-no-results').toggleClass('d-none', shown > 0 || $('.lc-card-item').length === 0);
    }
    $('.lc-pill').on('click', function () {
        $('.lc-pill').removeClass('active');
        $(this).addClass('active');
        activeFilter = $(this).data('filter');
        applyFilter();
    });
    $('#lc-search').on('input', applyFilter);

    // ---- List / Calendar toggle ----
    var calendarRendered = false, calendar = null;
    $('.lc-seg-btn').on('click', function () {
        $('.lc-seg-btn').removeClass('active');
        $(this).addClass('active');
        var view = $(this).data('view');
        $('#lc-list-view').toggleClass('d-none', view !== 'list');
        $('#lc-calendar-view').toggleClass('d-none', view !== 'calendar');
        if (view === 'calendar') {
            if (!calendarRendered) { initCalendar(); calendarRendered = true; }
            else if (calendar) { calendar.updateSize(); }
        }
    });

    function initCalendar() {
        var el = document.getElementById('calendar');
        calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            height: 620,
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            events: "{{ route('school.study-center.live-classes.events', $showAll ? ['session' => 'all'] : []) }}",
            eventClick: function (info) {
                var p = info.event.extendedProps;
                var html = '<div class="text-left">' +
                    '<p class="mb-1"><strong>@term('class') &amp; @term('section'):</strong> ' + p.class_name + '</p>' +
                    '<p class="mb-1"><strong>Duration:</strong> ' + p.duration + '</p>' +
                    '<p class="mb-1"><strong>Status:</strong> <span class="badge badge-' +
                    (p.status === 'live' ? 'danger' : (p.status === 'ended' ? 'secondary' : 'primary')) + '">' + p.status + '</span></p></div>';
                var showDeny = p.status !== 'ended';
                var denyText = p.status === 'live' ? '<i class="fas fa-sign-in-alt mr-1"></i> Join Room' : '<i class="fas fa-play mr-1"></i> Start Class';
                Swal.fire({
                    title: info.event.title, html: html,
                    showCancelButton: true, showDenyButton: showDeny,
                    confirmButtonText: '<i class="fas fa-edit mr-1"></i> Edit', denyButtonText: denyText,
                    denyButtonColor: '#4f46e5', cancelButtonText: 'Close', confirmButtonColor: '#6b7280'
                }).then(function (r) {
                    if (r.isConfirmed) window.location.href = p.edit_url;
                    else if (r.isDenied) window.location.href = p.room_url;
                });
            }
        });
        calendar.render();
    }
});
</script>
@stop
