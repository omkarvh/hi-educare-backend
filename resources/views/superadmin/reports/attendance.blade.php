@extends('adminlte::page')

@section('title', 'Attendance Trends Report')

@section('content_header')
    <x-list.page-header title="Global Attendance Trends">
        <x-slot:actions>
            <a href="{{ route('superadmin.reports.attendance.export', ['date' => $selectedDate]) }}" class="btn btn-success">
                <i class="fas fa-file-export mr-1"></i> Export to CSV
            </a>
        </x-slot:actions>
    </x-list.page-header>
@stop

@section('content')
    <x-list.styles />
    <div class="row">
        {{-- Trend Chart --}}
        <div class="col-md-12">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title text-uppercase font-weight-bold small"><i class="fas fa-chart-line mr-1"></i> 30-Day Platform Active Usage (Student Presence)</h3>
                </div>
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="attendanceTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Controls/Filters --}}
        <div class="col-md-12">
            <div class="card">
                <div class="card-body py-3">
                    <form action="{{ route('superadmin.reports.attendance') }}" method="GET" class="form-inline">
                        <label class="mr-2 text-muted text-uppercase small font-weight-bold">Select Audit Date:</label>
                        <input type="date" name="date" class="form-control mr-3" value="{{ $selectedDate }}">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-sync mr-1"></i> Load Stats
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Table --}}
    <div class="card">
        <div class="card-header bg-light">
            <h3 class="card-title text-uppercase font-weight-bold small"><i class="fas fa-list mr-1"></i> Institution Performance Breakdown: {{ date('M d, Y', strtotime($selectedDate)) }}</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive-md d-none d-md-block">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>School Name</th>
                            <th class="text-center">Students (Present/Total)</th>
                            <th class="text-center">Staff (Present/Total)</th>
                            <th class="text-center">Total Presence</th>
                            <th class="text-right pr-4">Health Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schoolStats as $index => $stat)
                            <tr>
                                <td class="align-middle text-muted small">{{ $index + 1 }}.</td>
                                <td class="align-middle font-weight-bold">{{ $stat['name'] }}</td>
                                <td class="align-middle text-center">
                                    <span class="text-dark">{{ $stat['students_present'] }}</span>
                                    <span class="text-muted small">/ {{ $stat['students_total'] }}</span>
                                </td>
                                <td class="align-middle text-center text-muted">
                                    {{ $stat['staff_present'] }} / {{ $stat['staff_total'] }}
                                </td>
                                <td class="align-middle text-center">
                                    <div class="progress progress-sm rounded-pill" style="height: 8px; width: 100px; margin: 0 auto;">
                                        <div class="progress-bar bg-{{ $stat['percentage'] < 50 ? 'danger' : 'success' }}" 
                                             role="progressbar" style="width: {{ $stat['percentage'] }}%"></div>
                                    </div>
                                    <span class="small font-weight-bold">{{ number_format($stat['percentage'], 1) }}%</span>
                                </td>
                                <td class="align-middle text-right pr-4">
                                    @if($stat['percentage'] < 50 && ($stat['students_total'] + $stat['staff_total']) > 0)
                                        <span class="badge badge-danger px-2 py-1" style="font-size: 10px;">
                                            <i class="fas fa-exclamation-triangle mr-1"></i> CRITICAL ABSENTEEISM (>50%)
                                        </span>
                                    @elseif(($stat['students_total'] + $stat['staff_total']) == 0)
                                        <span class="badge badge-light border px-2 py-1 text-muted" style="font-size: 10px;">
                                            NO ACTIVE USERS
                                        </span>
                                    @else
                                        <span class="badge badge-success px-2 py-1" style="font-size: 10px;">
                                            GOOD ATTENDANCE
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted italic">
                                    <i class="fas fa-calendar-times fa-3x mb-3 d-block opacity-50"></i>
                                    No data available for the selected date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="d-md-none px-3 pt-3">
                @forelse($schoolStats as $index => $stat)
                    @php
                        $health = ($stat['students_total'] + $stat['staff_total']) == 0 ? ['secondary','No active users']
                            : ($stat['percentage'] < 50 ? ['danger','Critical absenteeism'] : ['success','Good attendance']);
                    @endphp
                    <div class="ls-card">
                        <div class="ls-card-head">
                            <div class="ls-card-titlewrap">
                                <span class="ls-card-title">{{ $stat['name'] }}</span>
                                <span class="ls-card-sub">{{ number_format($stat['percentage'], 1) }}% total presence</span>
                            </div>
                            <span class="badge badge-{{ $health[0] }}">{{ $health[1] }}</span>
                        </div>
                        <div class="ls-card-meta">
                            <div><span class="ls-card-label">Students (present/total)</span><span class="ls-card-value">{{ $stat['students_present'] }} / {{ $stat['students_total'] }}</span></div>
                            <div><span class="ls-card-label">Staff (present/total)</span><span class="ls-card-value">{{ $stat['staff_present'] }} / {{ $stat['staff_total'] }}</span></div>
                        </div>
                    </div>
                @empty
                    <div class="ls-empty"><i class="fas fa-calendar-times fa-2x mb-2 d-block"></i> No data available for the selected date.</div>
                @endforelse
            </div>
        </div>
    </div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
<script>
    const ctx = document.getElementById('attendanceTrendChart').getContext('2d');
    const trendData = @json($trendData);
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: Object.keys(trendData),
            datasets: [{
                label: 'Global Student Presence',
                data: Object.values(trendData),
                borderColor: '#17a2b8',
                backgroundColor: 'rgba(23, 162, 184, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#17a2b8'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: {
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>
@stop
