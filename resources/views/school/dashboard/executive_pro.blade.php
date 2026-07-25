@extends('adminlte::page')

@section('title', 'Executive Pro Dashboard')

@section('content_header')
@stop

@include('school.dashboard._theme_switcher')

@section('content')
<div class="ep-dashboard">

    <!-- TOP SECTION: GREETING & TICKER -->
    <div class="ep-header-section mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div class="ep-greeting pr-md-4">
            <h1 class="ep-title font-weight-bold mb-1 d-flex align-items-center">
                Good {{ (date('H') < 12) ? 'Morning' : ((date('H') < 18) ? 'Afternoon' : 'Evening') }}, {{ Auth::user()->first_name }}
                <span class="badge blink-soft ml-3" style="font-size: 0.65rem; background: linear-gradient(135deg, #f43f5e, #e11d48); color: white; padding: 4px 10px; border-radius: 20px; box-shadow: 0 2px 5px rgba(225,29,72,0.3); letter-spacing: 0.5px;">NEW THEME</span>
            </h1>
            <p class="ep-subtitle mb-0">
                <i class="far fa-building mr-1"></i> {{ Auth::user()->school->name ?? 'Your School' }}
                <span class="mx-2 text-muted">|</span>
                <i class="far fa-clock mr-1"></i> <span id="ep-clock">{{ date('g:i A') }}</span>
                <span class="mx-2 text-muted">|</span>
                {{ date('l, M j, Y') }}
            </p>
        </div>
        
        <!-- Marquee Ticker -->
        <div class="ep-ticker-wrapper mt-3 mt-md-0 flex-grow-1 bg-white rounded-pill shadow-sm border p-1" style="max-width: 650px; height: 38px; overflow: hidden; display: flex; align-items: center;">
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
                        <span class="mr-4"><i class="fas fa-info-circle text-indigo mx-1"></i> Welcome to the Executive Dashboard! Everything is running smoothly.</span>
                    @endif
                </marquee>
            </div>
        </div>
    </div>

    <!-- KPI ROW (Role-Based) -->
    <div class="ep-kpi-grid mb-4">
        @if(Auth::user()->hasRole('school_admin'))
        {{-- ADMIN KPIS (Solid Mockup Styling) --}}
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.students.index') }}" class="ep-kpi-card bg-ds-navy text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2">Students (This Session)</p>
                    <div class="ep-kpi-icon"><i class="fas fa-user-graduate"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['student_count'] ?? 0 }}</h3>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.staff.index') }}" class="ep-kpi-card bg-ds-teal text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2">Total Staff</p>
                    <div class="ep-kpi-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalStaff'] ?? 0 }}</h3>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
            <a href="{{ route('school.student-attendance.index') }}" class="ep-kpi-card bg-ds-peach text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                     <p class="ep-kpi-label text-truncate pr-2">Attendance</p>
                     <div class="ep-kpi-icon"><i class="fas fa-clipboard-check"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate" id="ep-live-attendance">{{ $stats['studentAttendancePercentage'] ?? '--' }}%</h3>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
             <a href="{{ route('school.collect-fees.index') }}" class="ep-kpi-card bg-ds-rose text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-1">Collected <span class="badge badge-light text-danger ml-1 opacity-75" style="font-size: 0.5rem; padding: 2px 3px;">LIVE</span></p>
                    <div class="ep-kpi-icon"><i class="fas fa-rupee-sign"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate" id="ep-live-fees">₹0</h3>
            </a>
        </div>

        <div class="ep-kpi-grid-item" style="position: relative; z-index: 2;">
             <a href="{{ route('school.due-fees.index') }}" class="ep-kpi-card bg-ds-maroon text-decoration-none" style="transform: scale(1.04); box-shadow: 0 10px 15px -3px rgba(92,17,26,0.3);">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2 text-white">Fees Due (All Years)</p>
                    <div class="ep-kpi-icon" style="position: relative;">
                        <i class="fas fa-sack-dollar"></i>
                        <i class="fas fa-exclamation-circle text-danger" style="position: absolute; top: -5px; right: -5px; background: white; border-radius: 50%; font-size: 0.6rem; border: 1px solid white;"></i>
                    </div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalFeesDue'] ?? '₹0' }}</h3>
                <div class="ds-critical-badge">CRITICAL</div>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
             <a href="{{ route('school.accounts.incomes.index') }}" class="ep-kpi-card bg-ds-purple text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2">Income</p>
                    <div class="ep-kpi-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['totalIncomeThisMonth'] ?? '₹0' }}</h3>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
             <a href="{{ route('school.staff-attendance.index') }}" class="ep-kpi-card bg-ds-tan text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2">Leaves</p>
                    <div class="ep-kpi-icon"><i class="fas fa-procedures"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['staffOnLeaveToday'] ?? 0 }}</h3>
            </a>
        </div>
        <div class="ep-kpi-grid-item">
             <a href="{{ route('school.settings.index') }}" class="ep-kpi-card bg-ds-cyan text-decoration-none">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="ep-kpi-label text-truncate pr-2">Capacity</p>
                    <div class="ep-kpi-icon"><i class="fas fa-school"></i></div>
                </div>
                <h3 class="ep-kpi-value text-truncate">{{ $stats['studentLimitPercentage'] ?? 0 }}%</h3>
            </a>
        </div>

        @elseif(Auth::user()->hasRole('teacher'))
        {{-- TEACHER KPIS --}}
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-navy text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['total_students']['desc'] ?? 'Students' }}</p><div class="ep-kpi-icon"><i class="fas fa-users"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['total_students']['value'] ?? 0 }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-teal text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['pending_homework']['desc'] ?? 'Homework' }}</p><div class="ep-kpi-icon"><i class="fas fa-book-open"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['pending_homework']['value'] ?? 0 }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-peach text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['assigned_subjects']['desc'] ?? terms('subject') }}</p><div class="ep-kpi-icon"><i class="fas fa-layer-group"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['assigned_subjects']['value'] ?? 0 }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-maroon text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['pending_leaves']['desc'] ?? 'Leaves' }}</p><div class="ep-kpi-icon"><i class="fas fa-plane-departure"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['pending_leaves']['value'] ?? 0 }}</h3></div></div>

        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-purple text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['classes_today']['desc'] ?? terms('class') . ' Today' }}</p><div class="ep-kpi-icon"><i class="fas fa-chalkboard-teacher"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['classes_today']['value'] ?? 0 }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-cyan text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['my_attendance']['desc'] ?? 'Attendance' }}</p><div class="ep-kpi-icon"><i class="fas fa-clipboard-user"></i></div></div><h3 class="ep-kpi-value text-truncate" style="font-size: {{ isset($stats['my_attendance']['value']) && strlen($stats['my_attendance']['value']) > 8 ? '1.2rem' : '1.8rem' }};">{{ $stats['my_attendance']['value'] ?? 'Not Marked' }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-tan text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['study_materials']['desc'] ?? 'Materials' }}</p><div class="ep-kpi-icon"><i class="fas fa-file-pdf"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['study_materials']['value'] ?? 0 }}</h3></div></div>
        <div class="ep-kpi-grid-item"><div class="ep-kpi-card bg-ds-navy text-decoration-none"><div class="d-flex justify-content-between align-items-center mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['library_books']['desc'] ?? 'Books' }}</p><div class="ep-kpi-icon"><i class="fas fa-book"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['library_books']['value'] ?? 0 }}</h3></div></div>
        
        @elseif(Auth::user()->hasRole('accountant'))
        {{-- ACCOUNTANT KPIS --}}
        <div class="ep-kpi-grid-item"><a href="{{ route('school.collect-fees.index') }}" class="ep-kpi-card bg-emerald-subtle text-decoration-none"><div class="d-flex justify-content-between align-items-start mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['fees_collected_today']['desc'] ?? 'Collected' }}</p><div class="ep-kpi-icon text-emerald"><i class="fas fa-cash-register"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['fees_collected_today']['value'] ?? '₹0' }}</h3></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.due-fees.index') }}" class="ep-kpi-card bg-rose-subtle text-decoration-none"><div class="d-flex justify-content-between align-items-start mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['fees_due']['desc'] ?? 'Due' }}</p><div class="ep-kpi-icon text-rose"><i class="fas fa-file-invoice-dollar"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['fees_due']['value'] ?? '₹0' }}</h3></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.accounts.incomes.index') }}" class="ep-kpi-card bg-indigo-subtle text-decoration-none"><div class="d-flex justify-content-between align-items-start mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['income_this_month']['desc'] ?? 'Income' }}</p><div class="ep-kpi-icon text-indigo"><i class="fas fa-arrow-down"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['income_this_month']['value'] ?? '₹0' }}</h3></a></div>
        <div class="ep-kpi-grid-item"><a href="{{ route('school.accounts.expenses.index') }}" class="ep-kpi-card bg-amber-subtle text-decoration-none"><div class="d-flex justify-content-between align-items-start mb-1"><p class="ep-kpi-label text-truncate pr-2">{{ $stats['expense_this_month']['desc'] ?? 'Expense' }}</p><div class="ep-kpi-icon text-amber"><i class="fas fa-arrow-up"></i></div></div><h3 class="ep-kpi-value text-truncate">{{ $stats['expense_this_month']['value'] ?? '₹0' }}</h3></a></div>

        @else
        {{-- GENERIC FALLBACK KPIS --}}
        <div class="ep-kpi-grid-item" style="grid-column: 1 / -1;"><div class="ep-kpi-card"><h4 class="mb-0">Welcome to your dashboard. Select an action below to begin.</h4></div></div>
        @endif
    </div>
    </div>

    <!-- MIDDLE SECTION: CHARTS, ACTIONS, EVENTS -->
    <div class="row">
        <!-- LEFT COLUMN (Charts & Actions) -->
        <div class="col-lg-8">
            
            <!-- Dynamic Chart Area & Live Feed Row -->
            <div class="row">
                @if(Auth::user()->hasAnyRole('school_admin', 'accountant'))
                <div class="col-xl-7 col-lg-12 mb-4 d-flex">
                    <div class="ep-card w-100 d-flex flex-column">
                        <div class="ep-card-header d-flex justify-content-between align-items-center">
                            <h5 class="ep-card-title mb-0"><i class="fas fa-chart-area mr-2 text-indigo"></i> Financial Performance 
                                <span class="text-xs text-muted font-weight-normal ml-2">(Last 15 Days)</span></h5>
                        </div>
                        <div class="ep-card-body flex-grow-1 p-3">
                            <div style="position: relative; height: 300px; width: 100%;">
                                <canvas id="epFinanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-5 col-lg-12 mb-4 d-flex">
                @elseif(Auth::user()->hasRole('teacher'))
                <div class="col-xl-7 col-lg-12 mb-4 d-flex">
                    <div class="ep-card w-100 d-flex flex-column" style="height: 380px;">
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
                                <li class="list-group-item border-0 py-5 text-center text-muted">
                                    <i class="fas fa-inbox text-muted mb-2 opacity-50" style="font-size: 2rem;"></i><br>
                                    No official notices active right now.
                                </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-xl-5 col-lg-12 mb-4 d-flex">
                @else
                <div class="col-12 mb-4 d-flex">
                @endif
                    <!-- Live Activity Feed (Universal) -->
                    <div class="ep-card w-100 d-flex flex-column">
                         <div class="ep-card-header d-flex justify-content-between align-items-center">
                            <h5 class="ep-card-title mb-0" style="font-size: 0.95rem;"><i class="fas fa-satellite-dish mr-2 text-rose"></i> Live Protocol</h5>
                            <span class="badge ep-badge-live blink-soft">LIVE</span>
                        </div>
                        <div class="ep-card-body p-0 flex-grow-1">
                            <div class="ep-feed-container" id="ep-log-stream" style="height: 300px;">
                                <div class="p-4 text-center text-muted text-sm"><i class="fas fa-circle-notch fa-spin mr-2"></i> Initializing feed...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Smart Actions Grid (Searchable) -->
            <div class="ep-card mb-4" id="quickActionsCard">
                <div class="ep-card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3">
                    <h5 class="ep-card-title mb-3 mb-md-0"><i class="fas fa-bolt mr-2 text-amber"></i> Quick Actions</h5>
                    
                    <div class="d-flex align-items-center w-100" style="max-width: 450px; gap: 15px;">
                        <div class="ep-search-container w-100 m-0">
                            <div class="input-group ep-search-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text border-0 bg-transparent"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="epGlobalSearch" class="form-control border-0 py-2" placeholder="Find an app... (e.g. Fees)">
                            </div>
                        </div>
                        <button class="btn btn-sm btn-light ep-btn-subtle text-nowrap" type="button" data-toggle="collapse" data-target="#epAllAppsList">View All</button>
                    </div>
                </div>
                <div class="ep-card-body pt-3 pb-4">
                    
                    <!-- Search Results Placeholder -->
                    <div id="epSearchResults" class="mb-3" style="display: none;">
                        <h6 class="text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">Search Results</h6>
                        <div class="ep-action-grid" id="epSearchGrid"></div>
                        <hr class="my-4">
                    </div>

                    <!-- Recommended Apps (Default View) -->
                    <div id="epRecommendedApps">
                        <div class="ep-action-grid">
                            @php $epColors = ['blue', 'green', 'pink', 'amber', 'purple', 'red', 'teal']; @endphp
                            @foreach(collect($smartActions ?? [])->take(24) as $index => $action)
                            @php $c = $epColors[$index % count($epColors)]; @endphp
                            <a href="{{ route($action['route']) }}" class="ep-action-pill ep-pill-{{ $c }} track-usage" data-route="{{ $action['route'] }}" data-name="{{ strtolower($action['text']) }}" data-color="{{ $c }}">
                                <span class="ep-pill-icon"><i class="{{ $action['icon'] }}"></i></span>
                                <span class="ep-pill-text">{{ $action['text'] }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Collapsible: All Apps -->
                    <div class="collapse mt-4" id="epAllAppsList">
                        <hr>
                        <h6 class="text-muted text-uppercase mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">App Library</h6>
                        <div class="ep-action-grid" id="epAllAppsGrid">
                            @php $appIndex = 0; @endphp
                            @foreach($actionTabs as $moduleName => $actions)
                                @foreach($actions as $action)
                                 @php $c = $epColors[$appIndex % count($epColors)]; $appIndex++; @endphp
                                 <a href="{{ route($action['route']) }}" class="ep-action-pill ep-pill-{{ $c }} track-usage" data-route="{{ $action['route'] }}" data-name="{{ strtolower($action['text']) }}" data-color="{{ $c }}">
                                    <span class="ep-pill-icon"><i class="{{ $action['icon'] }}"></i></span>
                                    <span class="ep-pill-text">{{ $action['text'] }}</span>
                                </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>



        </div>

        <!-- RIGHT COLUMN (Events, Birthdays, Notices) -->
        <div class="col-lg-4 mt-4 mt-lg-0">
            
            <!-- Staff Profile Panel (For non-admins) -->
            @if(Auth::user()->hasAnyRole('teacher', 'accountant', 'librarian', 'receptionist'))
            @isset($staff)
            <div class="ep-card mb-4 bg-indigo-subtle border-0">
                <div class="ep-card-body text-center">
                    <img class="ep-avatar-lg shadow-sm border border-white"
                         src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://ui-avatars.com/api/?name=' . urlencode(substr($staff->user->name, 0, 1)) . '&background=ffffff&color=6366f1&size=128&bold=true&format=svg' }}"
                         alt="{{ $staff->user->name }}">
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
            @endisset
            @endif
            <!-- Timetable Widget (Teacher Only) -->
            @if(Auth::user()->hasRole('teacher') && isset($todayTimetable))
            <div class="ep-card mb-4 bg-ds-cyan border-0">
                <div class="ep-card-header border-0 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="ep-card-title text-white"><i class="fas fa-clock mr-2"></i> Today's Schedule</h5>
                    <span class="badge bg-white text-cyan text-xs px-2 py-1" style="border-radius: 8px;">{{ date('l') }}</span>
                </div>
                <div class="ep-card-body pt-3 pb-2" style="max-height: 400px; overflow-y: auto;">
                    <div class="ep-timeline" style="--ep-border: rgba(255,255,255,0.2);">
                        @forelse($todayTimetable as $slot)
                        <div class="ep-timeline-item mb-3">
                            <div class="ep-timeline-marker bg-white" style="box-shadow: 0 0 0 2px #1e585f;"></div>
                            <div class="ep-timeline-content text-white">
                                <h6 class="mb-0 font-weight-bold" style="font-size: 0.9rem;">{{ $slot->subject?->name ?? term('subject') }}<span class="ml-2 font-weight-normal text-xs" style="opacity: 0.85;">({{ $slot->section?->schoolClass?->name ?? '' }} {{ $slot->section?->name ?? '' }})</span></h6>
                                <p class="text-xs mb-0 mt-1 d-flex align-items-center" style="opacity: 0.85;">
                                    <i class="far fa-clock mr-1"></i> {{ $slot->timeSlot ? \Carbon\Carbon::parse($slot->timeSlot->start_time)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($slot->timeSlot->end_time)->format('h:i A') : 'Time TBA' }}
                                    @if($slot->room_number)
                                    <span class="mx-2" style="opacity: 0.5;">|</span> <i class="fas fa-door-open mr-1"></i> Room {{ $slot->room_number }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4">
                            <i class="fas fa-glass-cheers text-white mb-2" style="font-size: 2rem; opacity: 0.5;"></i>
                            <p class="text-white text-sm mb-0 opacity-75">No classes scheduled for today.<br>Have a great day!</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif

            <!-- Event Timeline -->
            <div class="ep-card mb-4">
                <div class="ep-card-header border-0 pb-0">
                    <h5 class="ep-card-title"><i class="far fa-calendar-alt mr-2 text-emerald"></i> Upcoming Events</h5>
                </div>
                <div class="ep-card-body pt-3">
                    <div class="ep-timeline">
                        @forelse($calendarEvents->take(5) ?? [] as $event)
                        <div class="ep-timeline-item">
                            <div class="ep-timeline-marker bg-emerald"></div>
                            <div class="ep-timeline-content">
                                <h6 class="mb-0 font-weight-bold">{{ $event->title }}</h6>
                                <p class="text-xs text-muted mb-0">{{ \Carbon\Carbon::parse($event->start_date)->format('M d, Y') }}</p>
                            </div>
                        </div>
                        @empty
                        <div class="text-center text-muted py-3 text-sm">No upcoming events scheduled.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Birthdays (Admin Only) -->
            @if(Auth::user()->hasRole('school_admin'))
            <div class="ep-card mb-4">
                <div class="ep-card-header border-0 pb-0">
                    <h5 class="ep-card-title"><i class="fas fa-birthday-cake mr-2 text-rose"></i> Birthdays</h5>
                </div>
                <div class="ep-card-body pt-3 pb-2" style="max-height: 350px; overflow-y: auto;">
                    <div class="ep-birthday-list">
                        @forelse($upcomingBirthdays ?? [] as $student)
                        <div class="d-flex align-items-center mb-3">
                            <img src="{{ $student->photo_url }}" class="ep-avatar-md shadow-sm border border-white mr-3" alt="avatar" style="min-width: 48px;">
                            <div class="text-truncate">
                                <h6 class="mb-0 font-weight-bold text-dark text-sm text-truncate">{{ $student->first_name }} {{ $student->last_name }}</h6>
                                <p class="mb-0 text-xs text-muted text-truncate" style="font-size: 0.7rem;">
                                    @term('class'): <span class="font-weight-bold text-dark">{{ $student->currentSession?->schoolClass->name ?? 'N/A' }} {{ $student->currentSession?->section->name ?? '' }}</span> 
                                    <span class="mx-1 text-light">|</span> Adm: <span class="text-dark">{{ $student->admission_no ?? 'N/A' }}</span>
                                </p>
                            </div>
                            <div class="ml-auto pl-2">
                                <span class="badge" style="background-color: #ffe4e6; color: #e11d48; font-size: 0.75rem; padding: 5px 8px; border-radius: 6px; border: 1px solid #fecdd3;">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M') }}</span>
                            </div>
                        </div>
                        @empty
                        <div class="w-100 text-center text-muted py-3 text-sm">No birthdays this week.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif

            <!-- Notice Board -->
            <div class="ep-card">
                 <div class="ep-card-header border-0 pb-0">
                    <h5 class="ep-card-title"><i class="fas fa-bullhorn mr-2 text-amber"></i> Official Notices</h5>
                </div>
                <div class="ep-card-body pt-3" style="max-height: 400px; overflow-y: auto;">
                    @forelse($notices ?? [] as $notice)
                    <div class="ep-notice-item mb-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="mb-0 font-weight-bold text-dark" style="font-size: 0.9rem;">{{ $notice->title }}</h6>
                            <span class="text-xs text-muted">{{ $notice->created_at->format('M d') }}</span>
                        </div>
                        <p class="text-xs text-muted mb-0">{!! Str::limit(strip_tags($notice->content), 120) !!}</p>
                    </div>
                    @empty
                    <div class="text-center text-muted py-3 text-sm">No active notices.</div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

@endsection

@push('css')
<!-- Google Fonts: Inter -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    /* EXECUTIVE PRO DESIGN SYSTEM */
    :root {
        --ep-bg: #fafaf8;
        --ep-card: #ffffff;
        --ep-border: #f0eeeb;
        --ep-text: #1a1a1a;
        --ep-muted: #8b8685;
        --ep-radius: 16px;
        --ep-shadow-sm: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.03);
        --ep-shadow-md: 0 4px 6px -1px rgba(0,0,0,0.08), 0 2px 4px -1px rgba(0,0,0,0.04);
        --ep-shadow-hover: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -2px rgba(0,0,0,0.04);
        
        /* Accents */
        --ep-indigo: var(--tpl-primary-2); --ep-indigo-light: var(--tpl-primary-soft);
        --ep-emerald: #10b981; --ep-emerald-light: #d1fae5;
        --ep-amber: #f59e0b; --ep-amber-light: #fef3c7;
        --ep-rose: #f43f5e; --ep-rose-light: #ffe4e6;
        --ep-blue: #3b82f6; --ep-blue-light: #dbeafe;
    }


    /* Header Section */
    .ep-title { font-size: 1.75rem; letter-spacing: -0.5px; color: var(--ep-text); }
    .ep-subtitle { font-size: 0.85rem; color: var(--ep-muted); font-weight: 500; }
    
    .ep-search-container { width: 100%; max-width: 350px; }
    .ep-search-group { background: #fff; border-radius: 50px; box-shadow: var(--ep-shadow-sm); border: 1px solid var(--ep-border); transition: all 0.2s; overflow: hidden; }
    .ep-search-group:focus-within { box-shadow: 0 0 0 3px var(--ep-indigo-light); border-color: var(--ep-indigo); }
    .ep-search-group .form-control { background: transparent; font-size: 0.9rem; padding: 12px 15px 12px 0; }
    .ep-search-group .form-control:focus { box-shadow: none; }

    /* Cards */
    .ep-card {
        background: var(--ep-card);
        border-radius: var(--ep-radius);
        border: 1px solid var(--ep-border);
        box-shadow: var(--ep-shadow-sm);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .ep-card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--ep-border); background: transparent; }
    .ep-card-title { font-size: 1.05rem; font-weight: 700; letter-spacing: -0.3px; color: var(--ep-text); }
    .ep-card-body { padding: 1.5rem; }

    /* KPI Cards & Custom Grid */
    .ep-kpi-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    @media (min-width: 768px) { .ep-kpi-grid { grid-template-columns: repeat(4, 1fr); gap: 12px; } }
    @media (min-width: 1400px) { .ep-kpi-grid { grid-template-columns: repeat(8, 1fr); gap: 12px; } }

    .ep-kpi-card {
        padding: 0.8rem 1rem;
        border-radius: 8px;
        height: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
        display: flex; flex-direction: column; justify-content: space-between;
        position: relative;
    }
    .ep-kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
    .ep-kpi-label { font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0; line-height: 1.2; color: inherit; }
    .ep-kpi-value { font-size: 1.35rem; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 0; line-height: 1.1; margin-top: auto; color: inherit; }
    .ep-kpi-icon { width: 26px; height: 26px; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; border-radius: 6px; color: inherit; flex-shrink: 0; }
    
    /* Dark Solid Styles for Mockup */
    .bg-ds-navy { background-color: #172033; color: white; border: 1px solid #1f2d48; }
    .bg-ds-navy .ep-kpi-label { color: #8ba1c5; }
    .bg-ds-navy .ep-kpi-icon { background-color: rgba(255,255,255,0.08); }

    .bg-ds-teal { background-color: #358183; color: white; border: 1px solid #3c9294; }
    .bg-ds-teal .ep-kpi-label { color: #a1d1d3; }
    .bg-ds-teal .ep-kpi-icon { background-color: rgba(0,0,0,0.15); }

    .bg-ds-peach { background-color: #fca566; color: #2d3748; border: 1px solid #ffb27a; }
    .bg-ds-peach .ep-kpi-label { color: #8a5720; }
    .bg-ds-peach .ep-kpi-icon { background-color: rgba(255,255,255,0.4); }

    .bg-ds-rose { background-color: #d46a6f; color: white; border: 1px solid #df7378; }
    .bg-ds-rose .ep-kpi-label { color: #f5c8cb; }
    .bg-ds-rose .ep-kpi-icon { background-color: rgba(0,0,0,0.15); }

    .bg-ds-maroon { background-color: #630c17; color: white; border: 1px solid #75101d; }
    .bg-ds-maroon .ep-kpi-label { color: #f2aeb5; }
    .bg-ds-maroon .ep-kpi-icon { background-color: rgba(0,0,0,0.2); }
    
    .bg-ds-purple { background-color: #432668; color: white; border: 1px solid #4f2d7a; }
    .bg-ds-purple .ep-kpi-label { color: #c4a9ef; }
    .bg-ds-purple .ep-kpi-icon { background-color: rgba(255,255,255,0.1); }

    .bg-ds-tan { background-color: #b88d60; color: white; border: 1px solid #c79a6a; }
    .bg-ds-tan .ep-kpi-label { color: #f6e0cb; }
    .bg-ds-tan .ep-kpi-icon { background-color: rgba(0,0,0,0.15); }

    .bg-ds-cyan { background-color: #1e585f; color: white; border: 1px solid #23656d; }
    .bg-ds-cyan .ep-kpi-label { color: #8ec3c9; }
    .bg-ds-cyan .ep-kpi-icon { background-color: rgba(0,0,0,0.2); }
    
    .ds-critical-badge {
        position: absolute;
        bottom: -8px;
        left: 50%;
        transform: translateX(-50%);
        background: #dc2626;
        color: white;
        font-size: 0.55rem;
        font-weight: 800;
        padding: 2px 10px;
        border-radius: 12px;
        letter-spacing: 0.5px;
        border: 2px solid white;
        box-shadow: 0 4px 6px rgba(0,0,0,0.15);
        z-index: 5;
        white-space: nowrap;
    }
    .bg-indigo-subtle { background: linear-gradient(135deg, var(--tpl-primary-soft), var(--tpl-primary-soft)); border-top: 4px solid var(--ep-indigo); }
    .bg-indigo-subtle .ep-kpi-icon { background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)); }
    .text-indigo { color: var(--ep-indigo); }
    
    .bg-emerald-subtle { background: linear-gradient(135deg, #ecfdf5, #d1fae5); border-top: 4px solid var(--ep-emerald); }
    .bg-emerald-subtle .ep-kpi-icon { background: linear-gradient(135deg, #10b981, #059669); }
    .text-emerald { color: var(--ep-emerald); }
    
    .bg-amber-subtle { background: linear-gradient(135deg, #fffbeb, #fef3c7); border-top: 4px solid var(--ep-amber); }
    .bg-amber-subtle .ep-kpi-icon { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .text-amber { color: var(--ep-amber); }
    
    .bg-rose-subtle { background: linear-gradient(135deg, #fff1f2, #ffe4e6); border-top: 4px solid var(--ep-rose); }
    .bg-rose-subtle .ep-kpi-icon { background: linear-gradient(135deg, #f43f5e, #e11d48); }
    .text-rose { color: var(--ep-rose); }
    
    .ep-badge-live { background-color: var(--ep-rose); color: white; font-size: 0.65rem; padding: 3px 6px; border-radius: 4px; font-weight: 700; letter-spacing: 0.5px; }

    /* Action Grid (Pills) */
    .ep-action-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    @media (min-width: 576px) {
        .ep-action-grid {
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }
    }
    .ep-action-pill {
        display: flex;
        align-items: center;
        padding: 10px 14px;
        border-radius: 12px;
        text-decoration: none !important;
        border: 1px solid transparent;
        transition: all 0.2s;
        box-shadow: 0 1px 2px rgba(0,0,0,0.02);
    }
    .ep-pill-icon {
        font-size: 1.1rem;
        margin-right: 10px;
        transition: color 0.2s;
    }
    .ep-pill-text {
        font-size: 0.8rem;
        font-weight: 600;
        line-height: 1.2;
    }
    
    /* Dark Solid Quick Actions */
    .ep-pill-blue { background-color: #172033; border-color: #1f2d48; color: white; }
    .ep-pill-blue .ep-pill-icon { color: #8ba1c5; }
    .ep-pill-blue:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(23,32,51,0.3); border-color: #273754; background-color: #1c273e; color: white; }

    .ep-pill-green { background-color: #358183; border-color: #3c9294; color: white; }
    .ep-pill-green .ep-pill-icon { color: #a1d1d3; }
    .ep-pill-green:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(53,129,131,0.3); border-color: #49a8ab; background-color: #3b9092; color: white; }

    .ep-pill-pink { background-color: #d46a6f; border-color: #df7378; color: white; }
    .ep-pill-pink .ep-pill-icon { color: #f5c8cb; }
    .ep-pill-pink:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(212,106,111,0.3); border-color: #e5878b; background-color: #da787d; color: white; }

    .ep-pill-amber { background-color: #fca566; border-color: #ffb27a; color: #2d3748; }
    .ep-pill-amber .ep-pill-icon { color: #8a5720; }
    .ep-pill-amber:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(252,165,102,0.3); border-color: #ffbc89; background-color: #fcad72; color: #1e293b; }

    .ep-pill-purple { background-color: #432668; border-color: #4f2d7a; color: white; }
    .ep-pill-purple .ep-pill-icon { color: #c4a9ef; }
    .ep-pill-purple:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(67,38,104,0.3); border-color: #5c358f; background-color: #4c2c77; color: white; }
    
    .ep-pill-red { background-color: #630c17; border-color: #75101d; color: white; }
    .ep-pill-red .ep-pill-icon { color: #f2aeb5; }
    .ep-pill-red:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(99,12,23,0.3); border-color: #8c1322; background-color: #700e1a; color: white; }

    .ep-pill-teal { background-color: #1e585f; border-color: #23656d; color: white; }
    .ep-pill-teal .ep-pill-icon { color: #8ec3c9; }
    .ep-pill-teal:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(30,88,95,0.3); border-color: #2b7c86; background-color: #22646c; color: white; }
    
    .ep-btn-subtle { background: #f3f4f6; border-color: #f3f4f6; color: #4b5563; font-weight: 600; font-size: 0.8rem; border-radius: 8px; padding: 6px 14px; }
    .ep-btn-subtle:hover { background: #e5e7eb; color: #111827; }

    /* Real-time Feed */
    .ep-feed-container { height: 300px; overflow-y: auto; padding: 0.5rem 0; }
    .ep-feed-item {
        padding: 12px 1.5rem;
        border-left: 4px solid transparent;
        display: flex; align-items: flex-start;
        transition: background 0.2s;
    }
    .ep-feed-item:hover { background: #fafaf8; }
    .ep-feed-success { border-left-color: var(--ep-emerald); }
    .ep-feed-info { border-left-color: var(--ep-blue); }
    .ep-feed-time { font-family: monospace; font-size: 0.75rem; color: var(--ep-muted); min-width: 65px; margin-top: 2px; }
    .ep-feed-msg { font-size: 0.85rem; color: var(--ep-text); line-height: 1.4; flex: 1; }
    
    /* Timeline */
    .ep-timeline { position: relative; padding-left: 1rem; }
    .ep-timeline::before { content: ''; position: absolute; left: 1.3rem; top: 0; bottom: 0; width: 2px; background: var(--ep-border); }
    .ep-timeline-item { position: relative; margin-bottom: 1.25rem; }
    .ep-timeline-item:last-child { margin-bottom: 0; }
    .ep-timeline-marker {
        position: absolute; left: 0; top: 4px; width: 10px; height: 10px;
        border-radius: 50%; border: 2px solid white; box-shadow: 0 0 0 2px var(--ep-emerald);
    }
    .ep-timeline-content { padding-left: 1.5rem; }

    /* Avatars */
    .ep-avatar-lg { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; }
    .ep-avatar-md { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; }
    
    /* Notices */
    .ep-notice-item { background: #f8f9fa; border-radius: 12px; border: 1px solid var(--ep-border); }

    /* Animations */
    .blink-soft { animation: ep-blink 2s infinite ease-in-out; }
    @keyframes ep-blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }

    /* Scrollbar */
    .ep-feed-container::-webkit-scrollbar, .ep-card-body::-webkit-scrollbar { width: 6px; }
    .ep-feed-container::-webkit-scrollbar-track, .ep-card-body::-webkit-scrollbar-track { background: transparent; }
    .ep-feed-container::-webkit-scrollbar-thumb, .ep-card-body::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }
    .ep-feed-container::-webkit-scrollbar-thumb:hover, .ep-card-body::-webkit-scrollbar-thumb:hover { background: #d1d5db; }

</style>

<!-- Chart.js -->
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
@endpush

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // 1. Clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            document.getElementById('ep-clock').textContent = timeString;
        }
        setInterval(updateClock, 60000); // UI clock, update every minute is fine

        // 2. Client-side Search Logic
        const searchInput = document.getElementById('epGlobalSearch');
        const defaultView = document.getElementById('epRecommendedApps');
        const searchView = document.getElementById('epSearchResults');
        const searchGrid = document.getElementById('epSearchGrid');
        
        // Build DB from all DOM action items
        let actionDB = [];
        document.querySelectorAll('#epAllAppsGrid .ep-action-pill').forEach(item => {
            actionDB.push({
                name: item.getAttribute('data-name'),
                text: item.querySelector('.ep-pill-text').innerText,
                url: item.getAttribute('href'),
                route: item.getAttribute('data-route'),
                icon: item.querySelector('i').className,
                color: item.getAttribute('data-color')
            });
        });

        searchInput.addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase().trim();
            if (term.length > 0) {
                defaultView.style.display = 'none';
                searchView.style.display = 'block';
                
                const results = actionDB.filter(a => a.name.includes(term) || a.text.toLowerCase().includes(term));
                searchGrid.innerHTML = '';
                
                if (results.length > 0) {
                    results.forEach(a => {
                        const aTag = document.createElement('a');
                        aTag.href = a.url;
                        aTag.className = `ep-action-pill ep-pill-${a.color} track-usage`;
                        aTag.setAttribute('data-route', a.route);
                        aTag.innerHTML = `<span class="ep-pill-icon"><i class="${a.icon}"></i></span><span class="ep-pill-text">${a.text}</span>`;
                        searchGrid.appendChild(aTag);
                        
                        // rebind tracker
                        aTag.addEventListener('click', trackAction);
                    });
                } else {
                    searchGrid.innerHTML = `<div class="col-12 text-muted text-sm px-2">No actions found.</div>`;
                }
            } else {
                defaultView.style.display = 'block';
                searchView.style.display = 'none';
            }
        });

        // 3. Track Usage 
        function trackAction(e) {
            const route = this.getAttribute('data-route');
            if(!route) return;
            fetch('{{ route("school.dashboard.log-action") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ route_name: route })
            }).catch(err => console.log('tracking error', err));
        }
        document.querySelectorAll('.track-usage').forEach(el => el.addEventListener('click', trackAction));

        // 4. Chart.js (Conditional based on role)
        const chartCanvas = document.getElementById('epFinanceChart');
        if (chartCanvas) {
            const ctx = chartCanvas.getContext('2d');
            const dataLabels = @json($feeChartLabels ?? []);
            const dataValues = @json($feeChartData ?? []);
            
            // Create smooth gradient
            let gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(99, 102, 241, 0.4)'); // Indigo subtle
            gradient.addColorStop(1, 'rgba(99, 102, 241, 0.01)'); // Fade out

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: (dataLabels.length > 0) ? dataLabels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                    datasets: [{
                        label: 'Income Collection',
                        data: (dataValues.length > 0) ? dataValues : [0, 0, 0, 0, 0],
                        borderColor: '#6366f1', // Indigo
                        backgroundColor: gradient,
                        borderWidth: 2,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#6366f1',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.3 // Smooth curves
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { cornerRadius: 8, padding: 10 } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f0eeeb', borderDash: [5, 5] }, border: { display: false } },
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#8b8685', font: { family: 'Inter' } } }
                    }
                }
            });
        }

        // 5. AJAX Polling for Live Data (Every 10s)
        function pollLiveData() {
            fetch("{{ route('school.dashboard.realtime-stats') }}", {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                // Update Badge
                document.querySelector('.ep-card-header .ep-badge-live').textContent = 'LIVE';
                document.querySelector('.ep-card-header .ep-badge-live').classList.replace('bg-secondary', 'bg-rose');

                // Update metrics if DOM nodes exist
                const feeNode = document.getElementById('ep-live-fees');
                if(feeNode && data.fees_today) feeNode.textContent = data.fees_today;
                
                const attNode = document.getElementById('ep-live-attendance');
                if(attNode && data.attendance_percent) attNode.textContent = data.attendance_percent + '%';

                // Update Feed
                const streamNode = document.getElementById('ep-log-stream');
                if(streamNode && data.logs && data.logs.length > 0) {
                    streamNode.innerHTML = '';
                    data.logs.forEach(log => {
                        const typeClass = log.type === 'success' ? 'ep-feed-success' : 'ep-feed-info';
                        const itemHtml = `<div class="ep-feed-item ${typeClass}">
                            <div class="ep-feed-time">${log.time}</div>
                            <div class="ep-feed-msg">${log.msg}</div>
                        </div>`;
                        streamNode.insertAdjacentHTML('beforeend', itemHtml);
                    });
                } else if(streamNode && (!data.logs || data.logs.length === 0)) {
                   streamNode.innerHTML = '<div class="p-4 text-center text-muted text-sm">System idle. Waiting for events...</div>';
                }
            })
            .catch(err => {
                const badge = document.querySelector('.ep-card-header .ep-badge-live');
                if(badge) {
                    badge.textContent = 'OFFLINE';
                    badge.classList.remove('blink-soft');
                }
            });
        }
        
        // Initial poll after short delay, then loop
        setTimeout(pollLiveData, 500);
        setInterval(pollLiveData, 10000);
    });
</script>
@endsection
