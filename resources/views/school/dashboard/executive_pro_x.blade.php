@extends('adminlte::page')

@section('title', 'Executive Pro X Dashboard')

@section('content_header')
@stop

@include('school.dashboard._theme_switcher')

@section('content')
@php
    // Resolve roles once for cleaner conditionals below.
    $isAdmin = Auth::user()->hasRole('school_admin');
    $isTeacher = Auth::user()->hasRole('teacher');
    $isAccountant = Auth::user()->hasRole('accountant');
    $epColors = ['blue', 'green', 'pink', 'amber', 'purple', 'red', 'teal'];
@endphp
<div class="ep-dashboard epx-dashboard">

    <!-- TOP SECTION: GREETING & TICKER -->
    <div class="ep-header-section mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div class="ep-greeting pr-md-4">
            <h1 class="ep-title font-weight-bold mb-1 d-flex align-items-center flex-wrap">
                Good {{ (date('H') < 12) ? 'Morning' : ((date('H') < 18) ? 'Afternoon' : 'Evening') }}, {{ Auth::user()->first_name }}
                <span class="badge ml-3" style="font-size: 0.6rem; background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)); color: white; padding: 4px 10px; border-radius: 20px; box-shadow: 0 2px 5px color-mix(in srgb, var(--tpl-primary) 30%, transparent); letter-spacing: 0.5px;">EXECUTIVE PRO X</span>
            </h1>
            <p class="ep-subtitle mb-0">
                <i class="far fa-building mr-1"></i> {{ Auth::user()->school->name ?? 'Your School' }}
                <span class="mx-2 text-muted">|</span>
                <i class="far fa-clock mr-1"></i> <span id="ep-clock">{{ date('g:i A') }}</span>
                <span class="mx-2 text-muted">|</span>
                {{ date('l, M j, Y') }}
            </p>
        </div>

        <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 12px;">
            <!-- Marquee Ticker -->
            <div class="ep-ticker-wrapper flex-grow-1 bg-white rounded-pill shadow-sm border p-1" style="max-width: 520px; height: 38px; overflow: hidden; display: flex; align-items: center;">
                <div class="px-3 border-right text-amber font-weight-bold" style="white-space: nowrap; font-size: 0.8rem; letter-spacing: 0.5px;">
                    <i class="fas fa-bullhorn mr-1"></i> UPDATES
                </div>
                <div class="flex-grow-1 px-3 text-muted text-sm font-weight-bold" style="white-space: nowrap; overflow: hidden; position: relative;">
                    <marquee behavior="scroll" direction="left" scrollamount="4" onmouseover="this.stop();" onmouseout="this.start();" style="display: block; margin-top: 1px;">
                        @if(isset($calendarEvents) && $calendarEvents->count() > 0)
                            @foreach($calendarEvents->take(3) as $event)
                                <span class="mr-4"><i class="far fa-calendar-alt text-emerald mx-1"></i> {{ $event->title }} ({{ \Carbon\Carbon::parse($event->start_date)->format('M d') }})</span>
                            @endforeach
                        @endif
                        @if(isset($notices) && count($notices) > 0)
                            @foreach($notices->take(3) as $notice)
                                <span class="mr-4"><i class="fas fa-exclamation-circle text-rose mx-1"></i> {{ $notice->title ?? 'New Notice' }} <span class="text-xs" style="opacity:0.8;">({{ $notice->created_at->format('M d') }})</span></span>
                            @endforeach
                        @endif
                        @if((!isset($calendarEvents) || $calendarEvents->count() == 0) && (!isset($notices) || count($notices) == 0))
                            <span class="mr-4"><i class="fas fa-info-circle text-indigo mx-1"></i> Welcome to Executive Pro X — your unified command suite.</span>
                        @endif
                    </marquee>
                </div>
            </div>
            <!-- Customize Toggle -->
            <button type="button" id="epxCustomizeBtn" class="btn btn-light ep-btn-subtle text-nowrap" title="Show / hide & reorder module cards">
                <i class="fas fa-sliders-h mr-1"></i> <span class="epx-cust-label">Customize</span>
            </button>
        </div>
    </div>

    <!-- KPI ROW (Role-Based) -->
    <div class="ep-kpi-grid mb-4">
        @if($isAdmin)
        {{-- ADMIN KPIS --}}
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.students.index') }}" class="ep-kpi-card kpi-solid-navy text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-navy"><i class="fas fa-user-graduate"></i></div><div class="ep-kpi-trend up"><i class="fas fa-arrow-up"></i> 12%</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['student_count'] ?? 0 }}</h3>
                <p class="ep-kpi-label text-truncate">Students (This Session)</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.staff.index') }}" class="ep-kpi-card kpi-solid-teal text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-teal"><i class="fas fa-chalkboard-teacher"></i></div><div class="ep-kpi-trend up"><i class="fas fa-arrow-up"></i> 2%</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalStaff'] ?? 0 }}</h3>
                <p class="ep-kpi-label text-truncate">Total Staff</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.student-attendance.index') }}" class="ep-kpi-card kpi-solid-peach text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-peach"><i class="fas fa-clipboard-check"></i></div><div class="ep-kpi-trend up"><i class="fas fa-arrow-up"></i> 4%</div></div>
                <h3 class="ep-kpi-value text-truncate" id="ep-live-attendance">{{ $stats['studentAttendancePercentage'] ?? '--' }}%</h3>
                <p class="ep-kpi-label text-truncate">Attendance</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.collect-fees.index') }}" class="ep-kpi-card kpi-solid-rose text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-rose"><i class="fas fa-cash-register"></i></div><span class="badge badge-light text-danger" style="font-size: 0.5rem; padding: 3px 5px;"><i class="fas fa-circle blink-soft text-danger mr-1" style="font-size: 0.4rem;"></i>LIVE</span></div>
                <h3 class="ep-kpi-value text-truncate" id="ep-live-fees">{{ config('school.currency_symbol', '₹') }}0</h3>
                <p class="ep-kpi-label text-truncate">Collected Today</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item" style="position: relative; z-index: 2;">
            <a href="{{ route('school.due-fees.index') }}" class="ep-kpi-card kpi-solid-maroon text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap"><i class="fas fa-file-invoice"></i></div><div class="ep-kpi-trend down"><i class="fas fa-arrow-down"></i> 1%</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalFeesDue'] ?? '₹0' }}</h3>
                <p class="ep-kpi-label text-truncate">Fees Due (All Years)</p>
                <div class="ds-critical-badge">CRITICAL</div>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.accounts.incomes.index') }}" class="ep-kpi-card kpi-solid-purple text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-purple"><i class="fas fa-chart-line"></i></div><div class="ep-kpi-trend up"><i class="fas fa-arrow-up"></i> 8%</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalIncomeThisMonth'] ?? '₹0' }}</h3>
                <p class="ep-kpi-label text-truncate">Income</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.staff-attendance.index') }}" class="ep-kpi-card kpi-solid-tan text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-tan"><i class="fas fa-procedures"></i></div><div class="ep-kpi-trend down"><i class="fas fa-arrow-down"></i> 2</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['staffOnLeaveToday'] ?? 0 }}</h3>
                <p class="ep-kpi-label text-truncate">Leaves Today</p>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.settings.index') }}" class="ep-kpi-card kpi-solid-cyan text-decoration-none">
                <div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-cyan"><i class="fas fa-school"></i></div><div class="ep-kpi-trend neutral"><i class="fas fa-minus"></i> 0%</div></div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['studentLimitPercentage'] ?? 0 }}%</h3>
                <p class="ep-kpi-label text-truncate">Capacity Used</p>
            </a>
        </div>

        @elseif($isTeacher)
        {{-- TEACHER KPIS --}}
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-navy"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-navy"><i class="fas fa-users"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['total_students']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['total_students']['desc'] ?? 'Students' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-teal"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-teal"><i class="fas fa-book-open"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['pending_homework']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['pending_homework']['desc'] ?? 'Homework' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-peach"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-peach"><i class="fas fa-layer-group"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['assigned_subjects']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['assigned_subjects']['desc'] ?? terms('subject') }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-rose"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-rose"><i class="fas fa-plane-departure"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['pending_leaves']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['pending_leaves']['desc'] ?? 'Leaves' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-purple"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-purple"><i class="fas fa-chalkboard-teacher"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['classes_today']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['classes_today']['desc'] ?? terms('class') . ' Today' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-cyan"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-cyan"><i class="fas fa-clipboard-user"></i></div></div><h3 class="ep-kpi-value text-truncate" style="font-size: {{ isset($stats['my_attendance']['value']) && strlen($stats['my_attendance']['value']) > 8 ? '1.2rem' : '1.6rem' }};">{{ $stats['my_attendance']['value'] ?? 'Not Marked' }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['my_attendance']['desc'] ?? 'Attendance' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-tan"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-tan"><i class="fas fa-file-pdf"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['study_materials']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['study_materials']['desc'] ?? 'Materials' }}</p></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card kpi-solid-navy"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-navy"><i class="fas fa-book"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['library_books']['value'] ?? 0 }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['library_books']['desc'] ?? 'Books' }}</p></div></div>

        @elseif($isAccountant)
        {{-- ACCOUNTANT KPIS --}}
        <div class="ep-kpi-grid-item"><a href="{{ route('school.collect-fees.index') }}" class="ep-kpi-card kpi-solid-teal text-decoration-none"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-teal"><i class="fas fa-cash-register"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['fees_collected_today']['value'] ?? '₹0' }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['fees_collected_today']['desc'] ?? 'Collected' }}</p></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.due-fees.index') }}" class="ep-kpi-card kpi-solid-rose text-decoration-none"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-rose"><i class="fas fa-file-invoice-dollar"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['fees_due']['value'] ?? '₹0' }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['fees_due']['desc'] ?? 'Due' }}</p></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.accounts.incomes.index') }}" class="ep-kpi-card kpi-solid-navy text-decoration-none"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-navy"><i class="fas fa-arrow-down"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['income_this_month']['value'] ?? '₹0' }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['income_this_month']['desc'] ?? 'Income' }}</p></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.accounts.expenses.index') }}" class="ep-kpi-card kpi-solid-peach text-decoration-none"><div class="ep-kpi-header"><div class="ep-kpi-icon-wrap icon-peach"><i class="fas fa-arrow-up"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['expense_this_month']['value'] ?? '₹0' }}</h3><p class="ep-kpi-label text-truncate">{{ $stats['expense_this_month']['desc'] ?? 'Expense' }}</p></a></div>

        @else
        <div class="ep-kpi-grid-item" style="grid-column: 1 / -1;"><div class="ep-kpi-card"><h4 class="mb-0">Welcome to your dashboard. Explore your modules below.</h4></div></div>
        @endif
    </div>

    <!-- ===================== UNIVERSAL DASHBOARD GRID ===================== -->
    <div class="epx-cust-toolbar mb-3" style="display:none; justify-content: flex-end;">
        <small class="text-muted mr-2 d-none d-md-inline mt-1">Drag <i class="fas fa-grip-vertical"></i> to reorder · click <i class="fas fa-eye-slash"></i> to hide</small>
        <button type="button" id="epxSavePrefs" class="btn btn-sm btn-primary ep-btn-primary"><i class="fas fa-check mr-1"></i> Done</button>
    </div>

    <p class="epx-empty-note text-center text-muted py-4 mb-4" style="display:none; width: 100%; grid-column: 1 / -1;">
        <i class="fas fa-eye-slash mb-2 d-block" style="font-size:1.5rem;opacity:0.5;"></i>
        All dashboard items are hidden. Click <strong>Customize</strong> to bring them back.
    </p>

    <div class="epx-universal-grid pb-5" id="epxUniversalGrid">
        <!-- 1. MODULE CARDS (Dynamic) -->
        @foreach($cards ?? [] as $key => $card)
            @php $isHidden = in_array($key, $unifiedHidden ?? []); @endphp
            <div class="epx-item epx-span-4 epx-rich-card epx-accent-{{ $card['accent'] ?? 'navy' }} {{ $isHidden ? 'epx-hidden' : '' }}" data-id="{{ $key }}">
                <div class="epx-rc-head">
                    <span class="epx-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></span>
                    <div class="epx-mc-icon"><i class="{{ $card['icon'] }}"></i></div>
                    <h6 class="epx-mc-title">{{ $card['label'] }}</h6>
                    <a href="{{ route($card['route']) }}" class="epx-rc-view">View all <i class="fas fa-arrow-right ml-1"></i></a>
                    <button type="button" class="epx-toggle-btn" title="Hide / show this card"><i class="fas {{ $isHidden ? 'fa-eye' : 'fa-eye-slash' }}"></i></button>
                </div>
                <div class="epx-rc-body" data-loaded="0" data-module="{{ $key }}">
                    <div class="epx-skel-rich"><span></span><span></span><span></span><span></span></div>
                </div>
                @if(!empty($card['actions_group']) && !empty($actionTabs[$card['actions_group']]))
                <div class="epx-rc-foot">
                    @foreach(array_slice($actionTabs[$card['actions_group']], 0, 4) as $action)
                        <a href="{{ route($action['route']) }}" class="epx-mini-link track-usage" data-route="{{ $action['route'] }}" title="{{ $action['text'] }}">
                            <i class="{{ $action['icon'] }}"></i> <span>{{ $action['text'] }}</span>
                        </a>
                    @endforeach
                </div>
                @endif
            </div>
        @endforeach

        <!-- 2. WIDGETS (Static Blocks) -->
            @if($isAdmin || $isAccountant)
            <!-- Financial Trend Widget -->
            @php $wFin = in_array('financial_trend', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-7 {{ $wFin ? 'epx-widget-hidden' : '' }}" data-widget="financial_trend" data-id="financial_trend">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wFin])
                <div class="ep-card w-100 mb-4 d-flex flex-column" style="min-width: 0; overflow: hidden;">
                    <div class="ep-card-header d-flex justify-content-between align-items-center">
                        <h5 class="ep-card-title mb-0"><i class="fas fa-chart-area mr-2 text-indigo"></i> Financial Trend <span class="text-xs text-muted font-weight-normal ml-2">(15 Days)</span></h5>
                    </div>
                    <div class="ep-card-body flex-grow-1 p-3" style="min-width: 0; overflow: hidden;">
                        <div style="position: relative; height: 300px; width: 100%;"><canvas id="epFinanceChart"></canvas></div>
                    </div>
                </div>
            </div>

            <!-- Attendance Over Time Widget -->
            @php $wAtt = in_array('attendance_chart', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-7 {{ $wAtt ? 'epx-widget-hidden' : '' }}" data-widget="attendance_chart" data-id="attendance_chart">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wAtt])
                <div class="ep-card w-100 mb-4 d-flex flex-column" style="min-width: 0; overflow: hidden;">
                    <div class="ep-card-header d-flex justify-content-between align-items-center">
                        <h5 class="ep-card-title mb-0"><i class="fas fa-chart-bar mr-2 text-emerald"></i> Attendance Over Time <span class="text-xs text-muted font-weight-normal ml-2">(7 Days)</span></h5>
                    </div>
                    <div class="ep-card-body flex-grow-1 p-3" style="min-width: 0; overflow: hidden;">
                        <div style="position: relative; height: 300px; width: 100%;"><canvas id="epAttendanceChart"></canvas></div>
                    </div>
                </div>
            </div>
            @endif

            @if($isTeacher)
            <!-- Official Notice Board (For Teachers) -->
            @php $wNotices = in_array('notice_board', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-7 {{ $wNotices ? 'epx-widget-hidden' : '' }}" data-widget="notice_board" data-id="notice_board">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wNotices])
                <div class="ep-card w-100 mb-4 d-flex flex-column" style="height: 380px;">
                    <div class="ep-card-header border-0 pb-0 d-flex justify-content-between align-items-center mb-2">
                        <h5 class="ep-card-title mb-0"><i class="fas fa-bullhorn mr-2 text-rose"></i> Official Notice Board</h5>
                    </div>
                    <div class="ep-card-body p-0 flex-grow-1" style="overflow-y: auto;">
                        <ul class="list-group list-group-flush">
                            @forelse($officialNotices ?? [] as $notice)
                            <li class="list-group-item border-0 py-3 px-4 ep-hover-bg">
                                <h6 class="mb-1 font-weight-bold text-dark" style="font-size: 0.95rem;">{{ $notice->title }}</h6>
                                <p class="mb-2 text-sm text-muted" style="font-size: 0.85rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">{!! strip_tags($notice->content) !!}</p>
                                <small class="text-xs text-muted" style="font-weight: 500;"><i class="far fa-clock mr-1"></i> {{ \Carbon\Carbon::parse($notice->published_at)->diffForHumans() }}</small>
                            </li>
                            @empty
                            <li class="list-group-item border-0 py-5 text-center text-muted"><i class="fas fa-inbox text-muted mb-2" style="font-size: 2rem; opacity:0.5;"></i><br>No official notices active right now.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
            @endif

            @php $wQa = in_array('quick_actions', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-7 {{ $wQa ? 'epx-widget-hidden' : '' }}" data-widget="quick_actions" data-id="quick_actions">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wQa])
            <!-- Smart Actions Grid -->
            <div class="ep-card mb-4" id="quickActionsCard">
                <div class="ep-card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3">
                    <h5 class="ep-card-title mb-3 mb-md-0"><i class="fas fa-bolt mr-2 text-amber"></i> Quick Actions</h5>
                    <div class="d-flex align-items-center w-100" style="max-width: 450px; gap: 15px;">
                        <div class="ep-search-container w-100 m-0">
                            <div class="input-group ep-search-group">
                                <div class="input-group-prepend"><span class="input-group-text border-0 bg-transparent"><i class="fas fa-search text-muted"></i></span></div>
                                <input type="text" id="epGlobalSearch" class="form-control border-0 py-2" placeholder="Find an app... (e.g. Fees)">
                            </div>
                        </div>
                        <button class="btn btn-sm btn-light ep-btn-subtle text-nowrap" type="button" data-toggle="collapse" data-target="#epAllAppsList">View All</button>
                    </div>
                </div>
                <div class="ep-card-body pt-3 pb-4">
                    <div id="epSearchResults" class="mb-3" style="display: none;">
                        <h6 class="text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">Search Results</h6>
                        <div class="ep-action-grid" id="epSearchGrid"></div>
                        <hr class="my-4">
                    </div>
                    <div id="epRecommendedApps">
                        <div class="ep-action-grid">
                            @php $appColors = ['blue', 'green', 'pink', 'amber', 'purple', 'red', 'teal']; @endphp
                            @foreach(collect($smartActions ?? [])->take(6) as $index => $action)
                            @php $c = $appColors[$index % count($appColors)]; @endphp
                            <a href="{{ route($action['route']) }}" class="ep-action-card ac-{{ $c }} track-usage" data-route="{{ $action['route'] }}" data-name="{{ strtolower($action['text']) }}">
                                <div class="ep-ac-icon-wrap"><i class="{{ $action['icon'] }}"></i></div>
                                <span class="ep-ac-text">{{ $action['text'] }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="collapse mt-4" id="epAllAppsList">
                        <hr>
                        <h6 class="text-muted text-uppercase mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">App Library</h6>
                        <div class="ep-action-grid" id="epAllAppsGrid">
                            @php $appIndex = 0; @endphp
                            @foreach($actionTabs as $moduleName => $actions)
                                @foreach($actions as $action)
                                @php $c = $appColors[$appIndex % count($appColors)]; $appIndex++; @endphp
                                <a href="{{ route($action['route']) }}" class="ep-action-card ac-{{ $c }} track-usage" data-route="{{ $action['route'] }}" data-name="{{ strtolower($action['text']) }}">
                                    <div class="ep-ac-icon-wrap"><i class="{{ $action['icon'] }}"></i></div>
                                    <span class="ep-ac-text">{{ $action['text'] }}</span>
                                </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            </div>{{-- /quick_actions widget --}}

            @if($isAdmin || $isAccountant)
            <!-- AI Assistant Widget -->
            @php $wAi = in_array('ai_insights', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-5 {{ $wAi ? 'epx-widget-hidden' : '' }}" data-widget="ai_insights" data-id="ai_insights">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wAi])
                <div class="ep-card mb-4 border-0" style="background: #1e1b4b; color: #fff; box-shadow: 0 10px 25px -5px rgba(30, 27, 75, 0.4); overflow: hidden;">
                    <div class="ep-card-header border-0 pb-0 pt-4 px-4 d-flex flex-column position-relative">
                        <div style="position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: radial-gradient(circle, color-mix(in srgb, var(--tpl-primary-2) 40%, transparent) 0%, rgba(30,27,75,0) 70%); border-radius: 50%; pointer-events: none;"></div>
                        <h5 class="ep-card-title mb-1 font-weight-bold" style="color: #fde047;"><i class="fas fa-magic mr-2"></i> AI Assistant</h5>
                        <p class="text-sm mb-0" style="color: var(--tpl-primary-border); font-weight: 500;">Smart insights for your school</p>
                    </div>
                    <div class="ep-card-body pt-3 px-4 pb-4 position-relative">
                        <div class="d-flex flex-column" style="gap: 15px;">
                            <div class="d-flex align-items-center justify-content-between pb-3" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                <div class="d-flex align-items-center">
                                    <div class="d-flex align-items-center justify-content-center rounded" style="min-width: 45px; height: 45px; background: rgba(253, 224, 71, 0.1); border: 1px solid rgba(253, 224, 71, 0.2);">
                                        <i class="fas fa-calendar-check" style="color: #fde047; font-size: 1.1rem;"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="mb-0 text-sm font-weight-bold text-white" style="line-height: 1.4;">Today's attendance summary</p>
                                    </div>
                                </div>
                                <button onclick="sendDashboardAI('Today\'s attendance summary')" class="btn btn-sm px-3 ml-2" style="border: 1px solid rgba(255,255,255,0.15); color: #fde047; background: rgba(255,255,255,0.05); border-radius: 8px; font-size: 0.75rem; white-space: nowrap; transition: all 0.2s;" onmouseover="this.style.background='rgba(253,224,71,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">Ask AI</button>
                            </div>
                            
                            <div class="d-flex align-items-center justify-content-between pb-3" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                                <div class="d-flex align-items-center">
                                    <div class="d-flex align-items-center justify-content-center rounded" style="min-width: 45px; height: 45px; background: rgba(253, 224, 71, 0.1); border: 1px solid rgba(253, 224, 71, 0.2);">
                                        <i class="fas fa-rupee-sign" style="color: #fde047; font-size: 1.1rem;"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="mb-0 text-sm font-weight-bold text-white" style="line-height: 1.4;">Fee collection this month</p>
                                    </div>
                                </div>
                                <button onclick="sendDashboardAI('Fee collection this month')" class="btn btn-sm px-3 ml-2" style="border: 1px solid rgba(255,255,255,0.15); color: #fde047; background: rgba(255,255,255,0.05); border-radius: 8px; font-size: 0.75rem; white-space: nowrap; transition: all 0.2s;" onmouseover="this.style.background='rgba(253,224,71,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">Ask AI</button>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pb-2">
                                <div class="d-flex align-items-center">
                                    <div class="d-flex align-items-center justify-content-center rounded" style="min-width: 45px; height: 45px; background: rgba(253, 224, 71, 0.1); border: 1px solid rgba(253, 224, 71, 0.2);">
                                        <i class="fas fa-users" style="color: #fde047; font-size: 1.1rem;"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="mb-0 text-sm font-weight-bold text-white" style="line-height: 1.4;">Total student enrollment</p>
                                    </div>
                                </div>
                                <button onclick="sendDashboardAI('Total student enrollment')" class="btn btn-sm px-3 ml-2" style="border: 1px solid rgba(255,255,255,0.15); color: #fde047; background: rgba(255,255,255,0.05); border-radius: 8px; font-size: 0.75rem; white-space: nowrap; transition: all 0.2s;" onmouseover="this.style.background='rgba(253,224,71,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">Ask AI</button>
                            </div>
                        </div>

                        <div class="mt-4 p-1 d-flex align-items-center" style="background: rgba(255,255,255,0.08); border-radius: 12px; border: 1px solid rgba(255,255,255,0.15); transition: border-color 0.3s;" onmouseover="this.style.borderColor='rgba(253,224,71,0.5)'" onmouseout="this.style.borderColor='rgba(255,255,255,0.15)'">
                            <input type="text" id="ai-dashboard-input" class="form-control border-0 text-white shadow-none" placeholder="Ask AI Assistant anything..." style="background: transparent; font-size: 0.9rem;" onfocus="this.style.outline='none'" onkeypress="if(event.keyCode===13){ sendDashboardAI(this.value); }">
                            <button onclick="sendDashboardAI(document.getElementById('ai-dashboard-input').value)" class="btn border-0 shadow-none" style="color: #fde047;"><i class="fas fa-paper-plane"></i></button>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Today's Snapshot -->
            @php $wSnap = in_array('snapshot', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-5 {{ $wSnap ? 'epx-widget-hidden' : '' }}" data-widget="snapshot" data-id="snapshot">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wSnap])
                <div class="ep-card mb-4" style="background: linear-gradient(145deg, #ffffff, #f8fafc);">
                    <div class="ep-card-header d-flex justify-content-between align-items-center border-0 pb-1">
                        <h5 class="ep-card-title mb-0"><i class="fas fa-bolt text-amber mr-2"></i> Today's Snapshot</h5>
                        <span class="badge ep-badge-live blink-soft">LIVE</span>
                    </div>
                    <div class="ep-card-body pt-2">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center"><div class="ep-kpi-icon-wrap icon-navy" style="width:32px;height:32px;font-size:0.8rem;margin-right:10px;"><i class="fas fa-user-graduate"></i></div> <span style="font-size:0.85rem;font-weight:600;">Active On Campus</span></div>
                            <span class="font-weight-bold text-indigo" id="snap-active-users">...</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center"><div class="ep-kpi-icon-wrap icon-teal" style="width:32px;height:32px;font-size:0.8rem;margin-right:10px;"><i class="fas fa-chalkboard-teacher"></i></div> <span style="font-size:0.85rem;font-weight:600;">Attendance Rate</span></div>
                            <span class="font-weight-bold text-emerald" id="snap-attendance">...%</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center"><div class="ep-kpi-icon-wrap icon-rose" style="width:32px;height:32px;font-size:0.8rem;margin-right:10px;"><i class="fas fa-rupee-sign"></i></div> <span style="font-size:0.85rem;font-weight:600;">Fees Collected Today</span></div>
                            <span class="font-weight-bold text-rose" id="snap-fees">₹...</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fee Due Summary Donut -->
            @php $wDonut = in_array('fee_summary', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-4 {{ $wDonut ? 'epx-widget-hidden' : '' }}" data-widget="fee_summary" data-id="fee_summary">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wDonut])
                <div class="ep-card mb-4 d-flex flex-column" style="height: 100%;">
                    <div class="ep-card-header d-flex justify-content-between align-items-center">
                        <h5 class="ep-card-title mb-0"><i class="fas fa-chart-pie text-purple mr-2"></i> Fee Summary</h5>
                        <a href="{{ route('school.due-fees.index') }}" class="text-xs font-weight-bold text-indigo">View All</a>
                    </div>
                    <div class="ep-card-body d-flex flex-column justify-content-center align-items-center flex-grow-1" style="min-height: 250px;">
                        <div style="position: relative; height: 180px; width: 100%;"><canvas id="epFeeDonut"></canvas></div>
                        <div class="d-flex justify-content-center mt-3" style="gap:15px; font-size:0.75rem;">
                            <span class="font-weight-bold"><i class="fas fa-circle text-emerald mr-1"></i> Paid</span>
                            <span class="font-weight-bold"><i class="fas fa-circle text-amber mr-1"></i> Pending</span>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Live Protocol Stream -->
            @php $wLive = in_array('live_feed', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-5 {{ $wLive ? 'epx-widget-hidden' : '' }}" data-widget="live_feed" data-id="live_feed">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wLive])
                <div class="ep-card mb-4 d-flex flex-column">
                    <div class="ep-card-header d-flex justify-content-between align-items-center">
                        <h5 class="ep-card-title mb-0" style="font-size: 0.95rem;"><i class="fas fa-satellite-dish mr-2 text-rose"></i> Live Protocol Stream</h5>
                        <span class="badge ep-badge-live blink-soft">LIVE</span>
                    </div>
                    <div class="ep-card-body p-0 flex-grow-1">
                        <div class="ep-feed-container" id="ep-log-stream" style="height: 340px;">
                            <div class="p-4 text-center text-muted text-sm"><i class="fas fa-circle-notch fa-spin mr-2"></i> Initializing feed...</div>
                        </div>
                    </div>
                </div>
            </div>
            @if(Auth::user()->hasAnyRole('teacher', 'accountant', 'librarian', 'receptionist'))
            @isset($staff)
            @php $wSp = in_array('staff_profile', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-5 {{ $wSp ? 'epx-widget-hidden' : '' }}" data-widget="staff_profile" data-id="staff_profile">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wSp])
            <div class="ep-card mb-4 bg-indigo-subtle border-0">
                <div class="ep-card-body text-center">
                    <img class="ep-avatar-lg shadow-sm border border-white" src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://ui-avatars.com/api/?name=' . urlencode(substr($staff->user->name, 0, 1)) . '&background=ffffff&color=6366f1&size=128&bold=true&format=svg' }}" alt="{{ $staff->user->name }}">
                    <h5 class="font-weight-bold mb-0 mt-3 text-dark">{{ $staff->user->name }}</h5>
                    <p class="text-muted text-sm mb-0">{{ $staff->designation }}</p>
                    @isset($latestPayslip)
                    <div class="mt-3 pt-3 px-3 pb-1" style="background: rgba(255,255,255,0.6); border-radius: 12px;">
                        <p class="text-xs text-muted mb-1 text-left text-uppercase font-weight-bold">Latest Payslip</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold text-dark">{{ config('school.currency_symbol') }}{{ number_format($latestPayslip->net_salary, 2) }}</span>
                            <a href="{{ route('school.payslip.show', $latestPayslip->id) }}" class="btn btn-sm btn-light ep-btn-subtle" target="_blank">View PDF</a>
                        </div>
                    </div>
                    @endisset
                </div>
            </div>
            </div>{{-- /staff_profile widget --}}
            @endisset
            @endif

            @if($isTeacher && isset($todayTimetable))
            @php $wTt = in_array('timetable', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-5 {{ $wTt ? 'epx-widget-hidden' : '' }}" data-widget="timetable" data-id="timetable">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wTt])
            <div class="ep-card mb-4 border-0 shadow-sm">
                <div class="ep-card-header border-0 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="ep-card-title"><i class="fas fa-clock mr-2 text-cyan"></i> Today's Schedule</h5>
                    <span class="badge bg-light text-cyan text-xs px-2 py-1" style="border-radius: 8px; border: 1px solid #cffafe;">{{ date('l') }}</span>
                </div>
                <div class="ep-card-body pt-3 pb-2" style="max-height: 400px; overflow-y: auto;">
                    <div class="ep-timeline" style="--ep-border: #e2e8f0;">
                        @forelse($todayTimetable as $slot)
                        <div class="ep-timeline-item mb-3">
                            <div class="ep-timeline-marker bg-cyan" style="box-shadow: 0 0 0 2px #cffafe;"></div>
                            <div class="ep-timeline-content text-dark">
                                <h6 class="mb-0 font-weight-bold" style="font-size: 0.9rem;">{{ $slot->subject?->name ?? term('subject') }}<span class="ml-2 font-weight-normal text-xs text-muted">({{ $slot->section?->schoolClass?->name ?? '' }} {{ $slot->section?->name ?? '' }})</span></h6>
                                <p class="text-xs mb-0 mt-1 d-flex align-items-center text-muted"><i class="far fa-clock mr-1"></i> {{ $slot->timeSlot ? \Carbon\Carbon::parse($slot->timeSlot->start_time)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($slot->timeSlot->end_time)->format('h:i A') : 'Time TBA' }}@if($slot->room_number)<span class="mx-2" style="opacity: 0.5;">|</span> <i class="fas fa-door-open mr-1"></i> Room {{ $slot->room_number }}@endif</p>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4"><i class="fas fa-glass-cheers text-muted mb-2" style="font-size: 2rem; opacity: 0.5;"></i><p class="text-muted text-sm mb-0">No classes scheduled for today.<br>Have a great day!</p></div>
                        @endforelse
                    </div>
                </div>
            </div>
            </div>{{-- /timetable widget --}}
            @endif

            @php $wEv = in_array('events', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-4 {{ $wEv ? 'epx-widget-hidden' : '' }}" data-widget="events" data-id="events">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wEv])
            <div class="ep-card mb-4 d-flex flex-column" style="height: 380px;">
                <div class="ep-card-header border-0 pb-0"><h5 class="ep-card-title"><i class="far fa-calendar-alt mr-2 text-emerald"></i> Upcoming Events</h5></div>
                <div class="ep-card-body pt-3 flex-grow-1" style="overflow-y: auto;">
                    <div class="ep-timeline">
                        @forelse(($calendarEvents ?? collect())->take(5) as $event)
                        <div class="ep-timeline-item">
                            <div class="ep-timeline-marker bg-emerald"></div>
                            <div class="ep-timeline-content"><h6 class="mb-0 font-weight-bold">{{ $event->title }}</h6><p class="text-xs text-muted mb-0">{{ \Carbon\Carbon::parse($event->start_date)->format('M d, Y') }}</p></div>
                        </div>
                        @empty
                        <div class="text-center text-muted py-3 text-sm">No upcoming events scheduled.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            </div>{{-- /events widget --}}

            @if($isAdmin)
            @php $wBd = in_array('birthdays', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-4 {{ $wBd ? 'epx-widget-hidden' : '' }}" data-widget="birthdays" data-id="birthdays">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wBd])
            <div class="ep-card mb-4 d-flex flex-column" style="height: 380px;">
                <div class="ep-card-header border-0 pb-0"><h5 class="ep-card-title"><i class="fas fa-birthday-cake mr-2 text-rose"></i> Birthdays</h5></div>
                <div class="ep-card-body pt-3 pb-2 flex-grow-1" style="overflow-y: auto;">
                    <div class="ep-birthday-list">
                        @forelse($upcomingBirthdays ?? [] as $student)
                        <div class="d-flex align-items-center mb-3">
                            <img src="{{ $student->photo_url }}" class="ep-avatar-md shadow-sm border border-white mr-3" alt="avatar" style="min-width: 48px;">
                            <div class="text-truncate">
                                <h6 class="mb-0 font-weight-bold text-dark text-sm text-truncate">{{ $student->first_name }} {{ $student->last_name }}</h6>
                                <p class="mb-0 text-xs text-muted text-truncate" style="font-size: 0.7rem;">@term('class'): <span class="font-weight-bold text-dark">{{ $student->currentSession?->schoolClass->name ?? 'N/A' }} {{ $student->currentSession?->section->name ?? '' }}</span> <span class="mx-1 text-light">|</span> Adm: <span class="text-dark">{{ $student->admission_no ?? 'N/A' }}</span></p>
                            </div>
                            <div class="ml-auto pl-2"><span class="badge" style="background-color: #ffe4e6; color: #e11d48; font-size: 0.75rem; padding: 5px 8px; border-radius: 6px; border: 1px solid #fecdd3;">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M') }}</span></div>
                        </div>
                        @empty
                        <div class="w-100 text-center text-muted py-3 text-sm">No birthdays this week.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            </div>{{-- /birthdays widget --}}
            @endif

            @php $wNo = in_array('notices', $unifiedHidden ?? []); @endphp
            <div class="epx-widget epx-item epx-span-4 {{ $wNo ? 'epx-widget-hidden' : '' }}" data-widget="notices" data-id="notices">
                @include('school.dashboard._partials._widget_tools', ['whidden' => $wNo])
            <div class="ep-card mb-4 d-flex flex-column" style="height: 380px;">
                <div class="ep-card-header border-0 pb-0"><h5 class="ep-card-title"><i class="fas fa-bullhorn mr-2 text-amber"></i> Official Notices</h5></div>
                <div class="ep-card-body pt-3 flex-grow-1" style="overflow-y: auto;">
                    @forelse($notices ?? [] as $notice)
                    <div class="ep-notice-item mb-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1"><h6 class="mb-0 font-weight-bold text-dark" style="font-size: 0.9rem;">{{ $notice->title }}</h6><span class="text-xs text-muted">{{ $notice->created_at->format('M d') }}</span></div>
                        <p class="text-xs text-muted mb-0">{!! Str::limit(strip_tags($notice->content), 120) !!}</p>
                    </div>
                    @empty
                    <div class="text-center text-muted py-3 text-sm">No active notices.</div>
                    @endforelse
                </div>
            </div>
            </div>{{-- /notices widget --}}
    </div><!-- /epxUniversalGrid -->
</div>
@endsection

@push('css')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@include('school.dashboard._partials.executive_pro_x_styles')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-Sortable.min.js') }}"></script>
@endpush

@section('js')
@include('school.dashboard._partials.executive_pro_x_scripts')
@endsection
