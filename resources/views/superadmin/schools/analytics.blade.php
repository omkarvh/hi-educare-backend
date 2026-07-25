@extends('adminlte::page')

@section('title', 'School Analytics')

{{-- Enable ChartJS and FullCalendar Plugins --}}
@section('plugins.Chartjs', true)
@section('plugins.FullCalendar', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Analytics for: {{ $school->name }}</h1>
        <div>
            <a href="{{ route('superadmin.schools.analytics.export', [$school, 'pdf']) }}" class="btn btn-danger mr-2"><i class="fas fa-file-pdf mr-1"></i> Export PDF</a>
            <a href="{{ route('superadmin.schools.analytics.export', [$school, 'excel']) }}" class="btn btn-success"><i class="fas fa-file-excel mr-1"></i> Export Excel</a>
        </div>
    </div>
@stop

@section('content')
    {{-- KPI Widgets --}}
    <div class="row">
        <div class="col-md-3"><x-adminlte-info-box title="Total Students" text="{{ $studentCount }}" icon="fas fa-user-graduate text-primary" theme="primary"/></div>
        <div class="col-md-3"><x-adminlte-info-box title="Total Staff" text="{{ $staffCount }}" icon="fas fa-users text-info" theme="info"/></div>
        <div class="col-md-3"><x-adminlte-info-box title="Total Fees collected" text="{{ school_currency_symbol($school) }}{{ number_format($financeStats->paid ?? 0) }}" icon="fas fa-coins text-success" theme="success"/></div>
        <div class="col-md-3"><x-adminlte-info-box title="Fee Due" text="{{ school_currency_symbol($school) }}{{ number_format($financeStats->due ?? 0) }}" icon="fas fa-exclamation-circle text-danger" theme="danger"/></div>
    </div>

    <div class="row">
        {{-- Left Column --}}
        <div class="col-lg-4">
            {{-- Subscription & Limits Card --}}
            <div class="card card-outline card-danger mb-4">
                <div class="card-header"><h3 class="card-title">Subscription & Limits</h3></div>
                <div class="card-body">
                    <h4>Current Plan: <span class="text-primary">{{ $school->plan->name }}</span></h4>
                    <p>Subscription ends on: <strong>{{ $school->subscription_ends_at ? $school->subscription_ends_at->format('d F, Y') : 'N/A' }}</strong></p>
                    <hr>
                    <h5>Student Limit</h5>
                    @php $studentPercentage = ($school->plan->max_students > 0) ? ($studentCount / $school->plan->max_students) * 100 : 0; @endphp
                    <p><strong>{{ $studentCount }}</strong> out of <strong>{{ $school->plan->max_students }}</strong> students used.</p>
                    <div class="progress"><div class="progress-bar {{ $studentPercentage > 90 ? 'bg-danger' : 'bg-success' }}" style="width: {{ $studentPercentage }}%;">{{ round($studentPercentage) }}%</div></div>
                </div>
                <div class="card-footer"><a href="{{ route('superadmin.schools.edit', $school) }}" class="btn btn-primary">Manage Subscription</a></div>
            </div>

            {{-- Setup Status Card --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Module Setup Status</h3></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">Academic Session {!! $setupStatus['academic_session'] ? '<span class="badge badge-success"><i class="fas fa-check"></i> Configured</span>' : '<span class="badge badge-warning"><i class="fas fa-times"></i> Pending</span>' !!}</li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Classes & Sections {!! $setupStatus['classes_sections'] ? '<span class="badge badge-success"><i class="fas fa-check"></i> Configured</span>' : '<span class="badge badge-warning"><i class="fas fa-times"></i> Pending</span>' !!}</li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Subjects {!! $setupStatus['subjects'] ? '<span class="badge badge-success"><i class="fas fa-check"></i> Configured</span>' : '<span class="badge badge-warning"><i class="fas fa-times"></i> Pending</span>' !!}</li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Payment Gateway {!! $setupStatus['payment_gateway'] ? '<span class="badge badge-success"><i class="fas fa-check"></i> Configured</span>' : '<span class="badge badge-warning"><i class="fas fa-times"></i> Pending</span>' !!}</li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Fees Assigned {!! $setupStatus['fees_assigned'] ? '<span class="badge badge-success"><i class="fas fa-check"></i> Done</span>' : '<span class="badge badge-secondary"><i class="fas fa-info-circle"></i> Not Yet</span>' !!}</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Center Column --}}
        <div class="col-lg-5">
            {{-- Student Growth Chart Card --}}
            <div class="card card-outline card-primary mb-4">
                <div class="card-header"><h3 class="card-title">New Student Admissions (Last 12 Months)</h3></div>
                <div class="card-body"><canvas id="studentGrowthChart" style="height:250px;"></canvas></div>
            </div>

            {{-- Fee Collection Breakdown (NEW) --}}
            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title">Financial Health (Paid vs Due)</h3></div>
                <div class="card-body">
                    <div style="position: relative; height: 150px; width: 100%;">
                        <canvas id="financePieChart"></canvas>
                    </div>
                    <div class="mt-2 text-center">
                        <small class="text-muted">Total Invoiced: {{ school_currency_symbol($school) }}{{ number_format($financeStats->total) }}</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column --}}
        <div class="col-lg-3">
             {{-- Attendance Stats (NEW) --}}
             <div class="card card-outline card-purple mb-4">
                <div class="card-header"><h3 class="card-title">Avg Attendance (30 Days)</h3></div>
                <div class="card-body text-center">
                    <div style="font-size: 3rem; font-weight: bold; color: #6f42c1;">{{ $attendanceStats['percent'] }}%</div>
                    <p class="text-muted mb-0">Present: {{ $attendanceStats['present'] }} / {{ $attendanceStats['total'] }}</p>
                    <div class="progress mt-2" style="height: 5px;">
                        <div class="progress-bar bg-purple" role="progressbar" style="width: {{ $attendanceStats['percent'] }}%"></div>
                    </div>
                </div>
            </div>

            {{-- User Breakdown Chart Card --}}
            <div class="card card-outline card-info mb-4">
                <div class="card-header"><h3 class="card-title">User Breakdown</h3></div>
                <div class="card-body"><canvas id="userBreakdownChart" style="height:200px;"></canvas></div>
            </div>

            {{-- Storage Breakdown Chart Card --}}
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title">Storage Breakdown (MB)</h3></div>
                <div class="card-body"><canvas id="storageBreakdownChart" style="height:200px;"></canvas></div>
            </div>
        </div>
    </div>
    
    {{-- School Calendar Row --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title">School Calendar</h3></div>
                <div class="card-body p-2"><div id="calendar"></div></div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
$(function () {
    // --- Chart Config ---
    const chartOptions = { maintainAspectRatio: false, responsive: true, scales: { y: { beginAtZero: true } } };
    const doughnutOptions = { maintainAspectRatio: false, responsive: true, plugins: { legend: { position: 'bottom' }}};

    // --- Student Growth Chart (Line) ---
    @if(array_sum($studentData) > 0)
        new Chart($('#studentGrowthChart').get(0).getContext('2d'), { type: 'line', data: { labels: @json($studentLabels), datasets: [{ label: 'New Students', data: @json($studentData), backgroundColor: 'rgba(54, 162, 235, 0.2)', borderColor: 'rgba(54, 162, 235, 1)', borderWidth: 1, fill: true }] }, options: chartOptions });
    @else
        $('#studentGrowthChart').replaceWith('<div class="d-flex justify-content-center align-items-center text-muted" style="height:250px;"><i class="fas fa-chart-line fa-2x mr-2"></i> No Admissions Data</div>');
    @endif

    // --- Financial Health Pie Chart (NEW) ---
    @if(($financeStats->total ?? 0) > 0)
        new Chart($('#financePieChart').get(0).getContext('2d'), { 
            type: 'doughnut', 
            data: { 
                labels: ['Collected', 'Due', 'Discount'], 
                datasets: [{ 
                    data: [{{ $financeStats->paid ?? 0 }}, {{ $financeStats->due ?? 0 }}, {{ $financeStats->discount ?? 0 }}], 
                    backgroundColor: ['#28a745', '#dc3545', '#17a2b8'], 
                }] 
            }, 
            options: { ...doughnutOptions, plugins: { legend: { position: 'right' } } } 
        });
    @else
        $('#financePieChart').replaceWith('<div class="d-flex justify-content-center align-items-center text-muted" style="height:150px;"><i class="fas fa-coins fa-2x mr-2"></i> No Fees Configured</div>');
    @endif
    
    // --- User Breakdown Chart (Pie) ---
    @if($userBreakdown->count() > 0)
        new Chart($('#userBreakdownChart').get(0).getContext('2d'), { type: 'pie', data: { labels: @json($userBreakdown->keys()), datasets: [{ data: @json($userBreakdown->values()), backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6c757d'], }] }, options: doughnutOptions });
    @else
        $('#userBreakdownChart').replaceWith('<div class="d-flex justify-content-center align-items-center text-muted" style="height:200px;"><i class="fas fa-users fa-2x mr-2"></i> No Users</div>');
    @endif

    // --- Storage Breakdown Chart (Doughnut) ---
    var storageData = @json($storageBreakdown);
    if (Object.keys(storageData).length > 0) {
        new Chart($('#storageBreakdownChart').get(0).getContext('2d'), { type: 'doughnut', data: { labels: Object.keys(storageData), datasets: [{ data: Object.values(storageData), backgroundColor: ['#17a2b8', '#fd7e14', '#6610f2', '#e83e8c'], }] }, options: { ...doughnutOptions, plugins: { tooltip: { callbacks: { label: (c) => `${c.label}: ${c.raw} MB` } } } } });
    } else {
        $('#storageBreakdownChart').replaceWith('<div class="d-flex justify-content-center align-items-center text-muted" style="height:200px;"><i class="fas fa-hdd fa-2x mr-2"></i> No Files Uploaded</div>');
    }

    // --- Initialize FullCalendar ---
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
      headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listWeek' },
      themeSystem: 'bootstrap',
      events: @json($calendarEvents)
    });
    calendar.render();
});
</script>
@stop