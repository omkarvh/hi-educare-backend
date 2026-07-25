@extends('adminlte::page')

@section('title', 'Analytics & Operations')

@section('content_header')
@stop

@include('school.dashboard._theme_switcher')

@section('content')
<div class="analytics-light-dashboard pt-3">
    <!-- Top Stats Row (Role-Based) -->
    <div class="row">
        @if(Auth::user()->hasRole('school_admin'))
        {{-- ADMIN STAT CARDS --}}
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-primary">
                <div class="inner">
                    <h3>{{ $stats['student_count'] ?? 0 }}</h3>
                    <p>Students (This Session)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-info">
                <div class="inner">
                    <h3>{{ $stats['totalStaff'] ?? 0 }}</h3>
                    <p>Total Staff</p>
                </div>
                <div class="icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
             <!-- Live Feed Widget -->
            <div class="stat-card bg-gradient-success">
                <div class="inner">
                    <h3 id="live-fees-display">Loading...</h3>
                    <p>Collected Today</p>
                </div>
                <div class="icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <small class="live-indicator"><span class="blink">●</span> Live</small>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-warning">
                <div class="inner">
                    <h3>{{ $stats['staffOnLeaveToday'] ?? 0 }}</h3>
                    <p>Staff on Leave</p>
                </div>
                <div class="icon">
                    <i class="fas fa-user-clock"></i>
                </div>
            </div>
        </div>

        @elseif(Auth::user()->hasRole('teacher'))
        {{-- TEACHER STAT CARDS --}}
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-primary">
                <div class="inner">
                    <h3>{{ $stats['total_students']['value'] ?? 0 }}</h3>
                    <p>{{ $stats['total_students']['desc'] ?? 'Students' }}</p>
                </div>
                <div class="icon"><i class="fas fa-user-graduate"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-info">
                <div class="inner">
                    <h3>{{ $stats['pending_homework']['value'] ?? 0 }}</h3>
                    <p>{{ $stats['pending_homework']['desc'] ?? 'Homework' }}</p>
                </div>
                <div class="icon"><i class="fas fa-edit"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-success">
                <div class="inner">
                    <h3>{{ $stats['assigned_subjects']['value'] ?? 0 }}</h3>
                    <p>{{ $stats['assigned_subjects']['desc'] ?? terms('subject') }}</p>
                </div>
                <div class="icon"><i class="fas fa-book"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-warning">
                <div class="inner">
                    <h3>{{ $stats['pending_leaves']['value'] ?? 0 }}</h3>
                    <p>{{ $stats['pending_leaves']['desc'] ?? 'Leaves' }}</p>
                </div>
                <div class="icon"><i class="fas fa-plane-departure"></i></div>
            </div>
        </div>

        @elseif(Auth::user()->hasRole('accountant'))
        {{-- ACCOUNTANT STAT CARDS --}}
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-success">
                <div class="inner">
                    <h3>{{ $stats['fees_collected_today']['value'] ?? '₹0' }}</h3>
                    <p>{{ $stats['fees_collected_today']['desc'] ?? 'Collected Today' }}</p>
                </div>
                <div class="icon"><i class="fas fa-cash-register"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-warning">
                <div class="inner">
                    <h3>{{ $stats['fees_due']['value'] ?? '₹0' }}</h3>
                    <p>{{ $stats['fees_due']['desc'] ?? 'Fees Due' }}</p>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-primary">
                <div class="inner">
                    <h3>{{ $stats['income_this_month']['value'] ?? '₹0' }}</h3>
                    <p>{{ $stats['income_this_month']['desc'] ?? 'Income' }}</p>
                </div>
                <div class="icon"><i class="fas fa-arrow-down"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="stat-card bg-gradient-info">
                <div class="inner">
                    <h3>{{ $stats['expense_this_month']['value'] ?? '₹0' }}</h3>
                    <p>{{ $stats['expense_this_month']['desc'] ?? 'Expenses' }}</p>
                </div>
                <div class="icon"><i class="fas fa-arrow-up"></i></div>
            </div>
        </div>

        @else
        {{-- GENERIC FALLBACK --}}
        <div class="col-12">
            <div class="stat-card bg-gradient-primary">
                <div class="inner">
                    <h3>Welcome</h3>
                    <p>Use the quick actions below to navigate.</p>
                </div>
                <div class="icon"><i class="fas fa-tachometer-alt"></i></div>
            </div>
        </div>
        @endif
    </div>

    <div class="row">
        <!-- Main Column: Charts & Apps -->
        <div class="col-lg-8">
            <!-- Financial Chart (Admin Only) -->
            @if(Auth::user()->hasRole('school_admin'))
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title text-dark font-weight-bold">
                        <i class="fas fa-chart-line text-primary mr-2"></i> Financial Performance
                    </h3>
                </div>
                <div class="card-body">
                    <canvas id="financeChart" height="100"></canvas>
                </div>
            </div>
            @endif

            <!-- Smart Action Grid -->
            <div class="row">
                <div class="col-12"><h5 class="mb-3 text-secondary font-weight-bold">Quick Actions</h5></div>
                @foreach($smartActions ?? [] as $action)
                <div class="col-lg-2 col-md-3 col-4 mb-3">
                    <a href="{{ route($action['route']) }}" class="app-item shadow-sm">
                        <div class="app-icon-bg {{ $action['color'] ?? 'bg-primary' }}">
                            <i class="{{ $action['icon'] }}"></i>
                        </div>
                        <div class="app-label">{{ Str::limit($action['text'], 12) }}</div>
                    </a>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Right Column: Events & Updates -->
        <div class="col-lg-4">
            <!-- Digital Clock & Date -->
            <div class="card bg-white shadow-sm border-0 mb-4 text-center py-4">
                <h1 class="text-dark font-weight-light mb-0" id="clock-time">00:00</h1>
                <p class="text-muted text-uppercase mb-0">{{ now()->format('l, F j, Y') }}</p>
            </div>

            <!-- Staff Profile Panel (Non-Admin Staff) -->
            @if(Auth::user()->hasAnyRole('teacher', 'accountant', 'librarian', 'receptionist'))
            @isset($staff)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-gradient-lightblue border-0 text-white">
                    <h3 class="card-title"><i class="fas fa-user-circle mr-2"></i> My Profile</h3>
                </div>
                <div class="card-body text-center">
                    <img class="rounded-circle mb-2" style="width: 70px; height: 70px; object-fit: cover;"
                         src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://ui-avatars.com/api/?name=' . urlencode(substr($staff->user->name, 0, 1)) . '&background=EBF2FA&color=7F92B4&size=128&bold=true&format=svg' }}"
                         alt="{{ $staff->user->name }}">
                    <h5 class="font-weight-bold mb-0">{{ $staff->user->name }}</h5>
                    <p class="text-muted">{{ $staff->designation }}</p>

                    @isset($latestPayslip)
                    <div class="border-top pt-2 mt-2 text-left">
                        <strong><i class="fas fa-receipt mr-1"></i> Latest Salary</strong>
                        <div class="d-flex justify-content-between mt-2">
                            <span>{{ $latestPayslip->payroll->month ?? 'N/A' }}, {{ $latestPayslip->payroll->year ?? '' }}</span>
                            <span class="badge badge-{{ $latestPayslip->status == 'paid' ? 'success' : 'warning' }}">{{ ucfirst($latestPayslip->status) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>Net Salary</span>
                            <span class="font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($latestPayslip->net_salary, 2) }}</span>
                        </div>
                        <a href="{{ route('school.payslip.show', $latestPayslip->id) }}" class="btn btn-primary btn-block btn-sm mt-2" target="_blank"><b>View Payslip</b></a>
                    </div>
                    @else
                    <p class="text-muted text-center mt-2 mb-0"><small>No paid salary slip found.</small></p>
                    @endisset
                </div>
            </div>
            @endisset
            @endif

            <!-- Upcoming Events -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold">Upcoming Events</h3>
                </div>
                <div class="card-body p-0">
                    @forelse($calendarEvents ?? [] as $event)
                    <div class="event-item p-3 border-bottom d-flex align-items-center">
                        <div class="event-date bg-light text-center rounded p-2 mr-3" style="width: 50px;">
                            <span class="d-block font-weight-bold">{{ \Carbon\Carbon::parse($event->start_date)->format('d') }}</span>
                            <small class="d-block text-muted">{{ \Carbon\Carbon::parse($event->start_date)->format('M') }}</small>
                        </div>
                        <div class="event-details">
                            <h6 class="mb-0 font-weight-bold">{{ $event->title }}</h6>
                            <small class="text-muted">{{ Str::limit($event->description ?? 'No description', 30) }}</small>
                        </div>
                    </div>
                    @empty
                    <div class="p-3 text-center text-muted">No upcoming events.</div>
                    @endforelse
                </div>
            </div>

            <!-- Birthdays (Admin Only) -->
            @if(Auth::user()->hasRole('school_admin'))
             <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-gradient-danger border-0">
                     <h3 class="card-title text-white"><i class="fas fa-birthday-cake mr-2"></i> Birthdays</h3>
                </div>
                <div class="card-body p-0">
                    <ul class="users-list clearfix p-3">
                         @forelse($upcomingBirthdays ?? [] as $student)
                        <li>
                            <img src="{{ $student->photo_url }}" alt="{{ $student->first_name }}" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                            <a class="users-list-name mt-2" href="#">{{ $student->first_name }}</a>
                            <span class="users-list-date">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M') }}</span>
                        </li>
                        @empty
                        <li class="w-100 text-center text-muted">No birthdays this week.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            @endif

             <!-- System Status / Realtime Logs -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0">
                    <h3 class="card-title font-weight-bold text-success">Live Activity</h3>
                </div>
                <div class="card-body p-0">
                    <div id="light-log-stream" style="height: 200px; overflow-y: hidden; padding: 10px; font-size: 0.85rem;">
                        <!-- JS stream -->
                    </div>
                </div>
            </div>

            <!-- Notice Board (All Roles) -->
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-gradient-danger border-0 text-white">
                    <h3 class="card-title"><i class="fas fa-bullhorn mr-2"></i> Notice Board</h3>
                </div>
                <div class="card-body">
                    @forelse($notices ?? [] as $notice)
                    <div class="callout callout-info py-2 mb-2">
                        <h6 class="mb-1 font-weight-bold">{{ $notice->title }}</h6>
                        <p class="mb-0 text-muted" style="font-size: 0.85rem;">{!! Str::limit(strip_tags($notice->content), 80) !!}</p>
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
<style>
    body {
        background-color: #f4f6f9;
        font-family: 'Nunito', sans-serif;
        overflow-x: hidden;
    }
    
    .stat-card {
        border-radius: 15px;
        padding: 20px;
        color: white;
        position: relative;
        overflow: hidden;
        margin-bottom: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-5px); }
    .stat-card .inner h3 { font-size: 2.2rem; font-weight: 700; margin-bottom: 0; }
    .stat-card .inner p { font-size: 0.9rem; opacity: 0.8; margin-bottom: 0; }
    .stat-card .icon { position: absolute; top: 20px; right: 20px; font-size: 3rem; opacity: 0.2; }
    .stat-card .live-indicator { position: absolute; bottom: 10px; right: 20px; font-size: 0.8rem; background: rgba(0,0,0,0.2); padding: 2px 8px; border-radius: 10px; }

    /* Gradients */
    .bg-gradient-primary { background: linear-gradient(45deg, #4e54c8, #8f94fb); }
    .bg-gradient-info { background: linear-gradient(45deg, #11998e, #38ef7d); }
    .bg-gradient-success { background: linear-gradient(45deg, #00b09b, #96c93d); }
    .bg-gradient-warning { background: linear-gradient(45deg, #f857a6, #ff5858); }
    .bg-gradient-lightblue { background: linear-gradient(45deg, #667eea, #764ba2); }

    /* App Item */
    .app-item {
        display: block;
        background: white;
        border-radius: 15px;
        padding: 15px;
        text-align: center;
        text-decoration: none !important;
        transition: all 0.2s;
        height: 100%;
        color: #333;
    }
    .app-item:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.08); color: #007bff; }
    .app-icon-bg {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 10px;
        color: white;
        font-size: 1.2rem;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    .app-label { font-size: 0.85rem; font-weight: 600; }
    
    .event-item:last-child { border-bottom: none !important; }
    
    .blink { animation: blinker 1.5s linear infinite; color: #fff; }
    @keyframes blinker { 50% { opacity: 0; } }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Clock
        setInterval(() => {
            $('#clock-time').text(new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
        }, 1000);

        // Chart (Admin Only — canvas may not exist for other roles)
        var financeCanvas = document.getElementById('financeChart');
        if (financeCanvas) {
            const ctx = financeCanvas.getContext('2d');
            const dataLabels = @json($feeChartLabels ?? []);
            const dataValues = @json($feeChartData ?? []);
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: dataLabels,
                    datasets: [{
                        label: 'Income',
                        data: dataValues,
                        backgroundColor: '#4e54c8',
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true, grid: { display: false } }, x: { grid: { display: false } } },
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Realtime Polling
        function poll() {
               $.ajax({
                url: "{{ route('school.dashboard.realtime-stats') }}", 
                method: 'GET',
                success: function(data) {
                    var feesEl = $('#live-fees-display');
                    if (feesEl.length) {
                        feesEl.text(data.fees_today);
                    }
                    
                    // Add lightweight logs
                    if(data.logs && data.logs.length > 0) {
                        $('#light-log-stream').empty(); 
                        data.logs.forEach(log => {
                             const color = log.type === 'success' ? '#28a745' : '#17a2b8';
                             const html = `<div class="mb-2" style="border-left: 3px solid ${color}; padding-left: 8px;">
                                <div class="text-xs text-muted">${log.time}</div>
                                <div style="font-size: 0.8rem;">${log.msg}</div>
                             </div>`;
                             $('#light-log-stream').append(html);
                        });
                    }
                }
            });
        }
        setInterval(poll, 10000); // 10s
        poll();
    });
</script>
@stop
