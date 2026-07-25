@extends('adminlte::page')

@section('title', 'Dashboard')

@section('plugins.FullCalendar', true)
@section('plugins.Chartjs', true)
@section('plugins.Sweetalert2', true)

@section('content_header')
<h3>Dashboard</h3>
@stop

@push('css')
<style>
    /* Command center buttons */
    #quick-actions-tabs-content .btn-app {
        min-width: 100px;
        height: 80px;
        font-size: 13px;
        margin: 5px;
        border-radius: 5px;
    }

    #quick-actions-tabs-content .btn-app>.fas {
        font-size: 28px;
    }

    /* Widget styling */
    .card-widget .list-group-item {
        border-left: none;
        border-right: none;
    }

    /* Styles for the new staff panel */
    .staff-profile-card {
        text-align: center;
    }

    .staff-profile-card .profile-user-img {
        width: 90px;
        height: 90px;
        object-fit: cover;
    }

    .salary-summary-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: .5rem 1rem;
        border-top: 1px solid #dee2e6;
    }

    /* Calendar Legend */
    .calendar-legend div {
        font-size: 0.85rem;
        display: flex;
        align-items: center;
    }
    .calendar-legend i {
        font-size: 10px;
        margin-right: 5px;
    }
    .text-purple-calendar { color: #6f42c1 !important; }

    /* Compact Calendar Events (Scoped to #calendar) */
    #calendar .fc-event {
        font-size: 0.75rem !important;
        padding: 1px 2px !important;
        margin-bottom: 1px !important;
    }
    #calendar .fc-day-grid-event {
        margin: 0 1px 1px 1px !important;
    }
</style>
@endpush

@include('school.dashboard._theme_switcher')

@section('content')
{{-- ========================================================================= --}}
{{-- ROLE-BASED STATS CARDS --}}
{{-- ========================================================================= --}}
<div class="row">
    @if(Auth::user()->hasRole('school_admin'))
    {{-- TOP ROW OF 4 CARDS --}}
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Student Limit" text="{{ $stats['studentLimitPercentage'] }}%" icon="fas fa-user-graduate text-white"
            theme="gradient-primary" description="{{ $stats['studentCountText'] }}"
            progress="{{ $stats['studentLimitPercentage'] }}" progress-theme="{{ $stats['studentLimitPercentage'] > 90 ? 'danger' : 'white' }}" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Storage Usage" text="{{ $stats['storageUsagePercentage'] }}%" icon="fas fa-hdd text-white"
            theme="gradient-info" description="{{ $stats['storageUsageText'] }}"
            progress="{{ $stats['storageUsagePercentage'] }}" progress-theme="{{ $stats['storageUsagePercentage'] > 90 ? 'danger' : 'white' }}" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Student Attendance" text="{{ $stats['studentAttendancePercentage'] }}%" icon="fas fa-calendar-check text-white"
            theme="gradient-teal" description="{{ $stats['presentLabel'] ?? 'Present Today' }}"
            progress="{{ $stats['studentAttendancePercentage'] }}" progress-theme="{{ $stats['studentAttendancePercentage'] < 75 ? 'warning' : 'white' }}" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="{{ ($sessionScope['active'] ?? false) ? 'Fee Progress ' . $sessionScope['period'] : 'Monthly Fee Progress' }}" text="{{ $stats['monthlyFeeProgress'] }}%" icon="fas fa-cash-register text-dark"
            theme="gradient-warning" description="{{ $stats['monthlyFeeText'] }}"
            progress="{{ $stats['monthlyFeeProgress'] }}" progress-theme="dark" />
    </div>
</div>
<div class="row">
    {{-- BOTTOM ROW OF 4 CARDS --}}
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Fees Due (All Years)" text="{{ $stats['totalFeesDue'] }}"
            icon="fas fa-file-invoice-dollar text-white" theme="gradient-danger" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="{{ $stats['incomeLabel'] ?? 'Income This Month' }}" text="{{ $stats['totalIncomeThisMonth'] }}"
            icon="fas fa-piggy-bank text-white" theme="gradient-purple" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Total Staff" text="{{ $stats['totalStaff'] }}" icon="fas fa-users text-white" theme="gradient-success" />
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6">
        <x-adminlte-info-box title="Staff On Leave{{ ($sessionScope['active'] ?? false) ? ' - ' . $sessionScope['day'] : '' }}" text="{{ $stats['staffOnLeaveToday'] }}" icon="fas fa-user-clock text-white" theme="gradient-maroon" />
    </div>

    @elseif(Auth::user()->hasRole('teacher'))
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['total_students']['value'] }}" text="{{ $stats['total_students']['desc'] }}" icon="fas fa-user-graduate" theme="primary" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['pending_homework']['value'] }}" text="{{ $stats['pending_homework']['desc'] }}" icon="fas fa-edit" theme="info" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['assigned_subjects']['value'] }}" text="{{ $stats['assigned_subjects']['desc'] }}" icon="fas fa-book" theme="teal" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['pending_leaves']['value'] }}" text="{{ $stats['pending_leaves']['desc'] }}" icon="fas fa-plane-departure" theme="warning" /></div>

    @elseif(Auth::user()->hasRole('accountant'))
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['fees_collected_today']['value'] }}" text="{{ $stats['fees_collected_today']['desc'] }}" icon="fas fa-cash-register" theme="success" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['fees_due']['value'] }}" text="{{ $stats['fees_due']['desc'] }}" icon="fas fa-file-invoice-dollar" theme="danger" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['income_this_month']['value'] }}" text="{{ $stats['income_this_month']['desc'] }}" icon="fas fa-arrow-down" theme="primary" /></div>
    <div class="col-lg-3 col-6"><x-adminlte-small-box title="{{ $stats['expense_this_month']['value'] }}" text="{{ $stats['expense_this_month']['desc'] }}" icon="fas fa-arrow-up" theme="warning" /></div>

    @else
    <div class="col-12">
        <p>Welcome to your dashboard. Quick links are available below.</p>
    </div>
    @endif
</div>

{{-- Main Dashboard Content Row --}}
<div class="row">
    {{-- LEFT COLUMN (Wider) --}}
    <div class="col-lg-8">
        {{-- COMMAND CENTER (TABS) --}}
        @if(!empty($actionTabs))
        <div class="card card-primary card-outline card-tabs mb-4">
            <div class="card-header p-0 pt-1 border-bottom-0">
                <ul class="nav nav-tabs" id="quick-actions-tabs" role="tablist">
                    @foreach($actionTabs as $tabName => $actions)
                    <li class="nav-item"><a class="nav-link @if($loop->first) active @endif" data-toggle="pill" href="#content-{{ Str::slug($tabName) }}">{{ $tabName }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="quick-actions-tabs-content">
                    @foreach($actionTabs as $tabName => $actions)
                    <div class="tab-pane fade text-center @if($loop->first) show active @endif" id="content-{{ Str::slug($tabName) }}">
                        @foreach($actions as $action)
                        <a href="{{ route($action['route']) }}" class="btn btn-app {{ $action['color'] ?? 'bg-secondary' }}"><i class="{{ $action['icon'] }}"></i> {{ $action['text'] }}</a>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- CALENDAR --}}
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-calendar-alt"></i> School Calendar</h3>
            </div>
            <div class="card-body p-2">
                <div id="calendar"></div>
                <div class="calendar-legend mt-3 d-flex flex-wrap justify-content-center border-top pt-2">
                    <div class="mr-3"><i class="fas fa-circle text-primary"></i> Events</div>
                    <div class="mr-3"><i class="fas fa-circle text-danger"></i> School Holidays</div>
                    <div class="mr-3"><i class="fas fa-circle text-success"></i> Birthdays</div>
                    <div class="mr-3"><i class="fas fa-circle text-warning"></i> Staff Leaves</div>
                    <div class="mr-3"><i class="fas fa-circle text-purple-calendar"></i> Exam Schedules</div>
                </div>
            </div>
        </div>
    </div>

    {{-- RIGHT COLUMN (Narrower) --}}
    <div class="col-lg-4">

        {{-- ========================================================================= --}}
        {{-- STAFF PANEL WIDGET --}}
        {{-- ========================================================================= --}}
        @if(Auth::user()->hasAnyRole('teacher', 'librarian', 'receptionist', 'accountant'))
        @isset($staff)
        <x-adminlte-card title="Staff Panel" theme="lightblue" theme-mode="outline" icon="fas fa-user-circle" class="mb-4">
            <div class="staff-profile-card">
                <img class="profile-user-img img-fluid img-circle" src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($staff->user->name, 0, 1) }}" alt="User profile picture">
                <h3 class="profile-username">{{ $staff->user->name }}</h3>
                <p class="text-muted">{{ $staff->designation }}</p>
            </div>
            <hr>
            <strong><i class="fas fa-receipt mr-1"></i> Latest Salary</strong>
            @isset($latestPayslip)
            <div class="salary-summary-item">
                <span>{{ $latestPayslip->payroll->month ?? 'N/A' }}, {{ $latestPayslip->payroll->year ?? '' }}</span>
                <span class="badge badge-{{ $latestPayslip->status == 'paid' ? 'success' : 'warning' }}">{{ ucfirst($latestPayslip->status) }}</span>
            </div>
            <div class="salary-summary-item">
                <span>Net Salary</span>
                <span class="font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($latestPayslip->net_salary, 2) }}</span>
            </div>
            <a href="{{ route('school.payslip.show', $latestPayslip->id) }}" class="btn btn-primary btn-block mt-3" target="_blank"><b>View Payslip</b></a>
            @else
            <p class="text-muted text-center mt-2">No paid salary slip found.</p>
            @endisset
        </x-adminlte-card>
        @endisset
        @endif

        {{-- Admin-Specific Widgets --}}
        @if(Auth::user()->hasRole('school_admin'))
        <div class="card card-info card-outline mb-4">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-line"></i> Fee Collection (Last 15 Days)</h3>
            </div>
            <div class="card-body"><canvas id="feeCollectionChart" style="min-height: 200px;"></canvas></div>
        </div>
        <div class="card card-widget">
            <div class="card-header bg-warning">
                <h3 class="card-title font-weight-bold"><i class="fas fa-user-clock"></i> Staff on Leave Today</h3>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">@forelse($staffOnLeaveTodayList as $att)<li class="list-group-item">{{ $att->staff->user->name }}<span class="float-right badge bg-warning">{{ $att->status }}</span></li>@empty<li class="list-group-item text-success">All staff are present.</li>@endforelse</ul>
            </div>
        </div>
        <div class="card card-widget mt-4">
            <div class="card-header bg-success">
                <h3 class="card-title font-weight-bold"><i class="fas fa-birthday-cake"></i> Upcoming Birthdays</h3>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">@forelse($upcomingBirthdays as $student)<li class="list-group-item">{{ $student->full_name }} - {{ $student->currentSession?->schoolClass->name ?? 'N/A'  }}({{ $student->currentSession?->section->name ?? 'N/A' }})<span class="float-right badge bg-success">{{ $student->date_of_birth->format('M j') }}</span></li>@empty<li class="list-group-item">No birthdays this week.</li>@endforelse</ul>
            </div>
        </div>
        @endif

        {{-- Shared Notice Board for ALL roles --}}
        <div class="card card-widget mt-4">
            <div class="card-header bg-danger">
                <h3 class="card-title font-weight-bold"><i class="fas fa-bullhorn"></i> Notice Board</h3>
            </div>
            <div class="card-body">
                @forelse($notices as $notice)
                <div class="callout callout-info py-2 mb-2">
                    <h5 class="mb-1">{{ $notice->title }}</h5>
                    <p class="mb-1">{!! Str::limit(strip_tags($notice->content), 80) !!}</p>
                </div>
                @empty
                <p>No new notices.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>


{{-- Setup Wizard has been moved to a dedicated full-page onboarding experience at /school/onboarding --}}



@stop

@section('footer')
    @include('partials.footer')
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- FullCalendar Initialization ---
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listWeek' },
            themeSystem: 'bootstrap',
            height: 'auto',
            dayMaxEvents: 3, // Group 3+ events into a "+ more" link
            events: '{{ route('school.calendar.events') }}',
            eventClick: function(info) {
                Swal.fire({
                    title: info.event.title,
                    html: `
                        <div class="text-left mt-2" style="font-size: 0.95rem;">
                            <p><strong>Type:</strong> <span class="badge badge-info">${info.event.extendedProps.type}</span></p>
                            <p><strong>Description:</strong><br>${info.event.extendedProps.description.replace(/\n/g, '<br>')}</p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Great!',
                    confirmButtonColor: '#007bff'
                });
            }
        });
        calendar.render();

        // --- Chart.js Initialization (only if chart canvas exists and is visible) ---
        var feeChartCanvas = $('#feeCollectionChart').get(0);
        if (feeChartCanvas) {
            var ctx = feeChartCanvas.getContext('2d');
            var feeChartData = {
                labels: @json($feeChartLabels ?? []),
                datasets: [{
                    label: 'Fees Collected',
                    backgroundColor: 'rgba(23, 162, 184, 0.2)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    pointColor: '#17a2b8',
                    data: @json($feeChartData ?? []),
                    tension: 0.3,
                    fill: true
                }]
            };
            var feeChartOptions = {
                maintainAspectRatio: false, responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { grid: { display: false } }, y: { grid: { display: true } } }
            };
            new Chart(ctx, { type: 'line', data: feeChartData, options: feeChartOptions });
        }
        
        
    });
</script>
@endpush
