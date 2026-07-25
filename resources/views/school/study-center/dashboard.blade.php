@extends('adminlte::page')

@section('title', 'Study Center Dashboard')

@section('plugins.Chartjs', true)



@section('content')
@include('school.study-center._study-center-styles')

<div class="container-fluid px-0">
    @include('school.study-center.partials.header', ['activeTab' => 'dashboard'])

    <!-- Quick-Stat Cards Row -->
    <div class="row mb-2 mt-2">
        <!-- Syllabus Items Card -->
        <div class="col-lg-3 col-6 mb-3">
            <div class="sc-stat-card h-100 p-3">
                <div class="d-flex align-items-start">
                    <div class="sc-stat-icon sc-bg-syllabus mr-3">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <div class="sc-stat-title">Syllabus Items</div>
                        <div class="sc-stat-value">{{ $totalSyllabusItems }}</div>
                        <div class="sc-stat-desc text-muted">Mapped units & sub-topics</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Materials Card -->
        <div class="col-lg-3 col-6 mb-3">
            <div class="sc-stat-card h-100 p-3">
                <div class="d-flex align-items-start">
                    <div class="sc-stat-icon sc-bg-materials mr-3">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div>
                        <div class="sc-stat-title">Study Materials</div>
                        <div class="sc-stat-value">{{ $totalMaterials }}</div>
                        <div class="sc-stat-desc text-muted" style="white-space: nowrap;">
                            <span class="mr-2"><i class="far fa-file-alt mr-1"></i>{{ $materialStats['file'] }}</span>
                            <span class="mr-2"><i class="fas fa-video mr-1"></i>{{ $materialStats['video_link'] }}</span>
                            <span><i class="fas fa-link mr-1"></i>{{ $materialStats['web_link'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Homework Card -->
        <div class="col-lg-3 col-6 mb-3">
            <div class="sc-stat-card h-100 p-3">
                <div class="d-flex align-items-start">
                    <div class="sc-stat-icon sc-bg-homework mr-3">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div>
                        <div class="sc-stat-title">Active Homework</div>
                        <div class="sc-stat-value">{{ $activeHomework }}</div>
                        <div class="sc-stat-desc text-muted">Currently open</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scheduled Classes Card -->
        <div class="col-lg-3 col-6 mb-3">
            <div class="sc-stat-card h-100 p-3">
                <div class="d-flex align-items-start">
                    <div class="sc-stat-icon sc-bg-live mr-3">
                        <i class="fas fa-video"></i>
                    </div>
                    <div>
                        <div class="sc-stat-title">Live Classes</div>
                        <div class="sc-stat-value">{{ $scheduledClasses }}</div>
                        <div class="sc-stat-desc text-muted">Scheduled Jitsi sessions</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Split Row -->
    <div class="row mt-4">
        <!-- Recent Homework Table (Left) -->
        <div class="col-lg-7 col-md-12 mb-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-edit mr-2 text-primary"></i> Recent Homework Assignments
                    </h5>
                    <a href="{{ route('school.study-center.homework.index') }}" class="btn btn-xs btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($recentHomework->isEmpty())
                        <div class="empty-state py-5 text-center">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <h6 class="text-dark font-weight-bold">No recent homework</h6>
                            <p class="text-muted mb-0">Create homework to distribute assignments to classes.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead class="bg-light text-muted text-uppercase" style="font-size: 0.75rem;">
                                    <tr>
                                        <th class="px-4">Homework Title</th>
                                        <th>@term('class') & @term('subject')</th>
                                        <th class="text-center">Submission Rate</th>
                                        <th>Due Date</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentHomework as $hw)
                                        <tr>
                                            <td class="px-4 font-weight-bold text-dark">{{ $hw->title }}</td>
                                            <td>
                                                <div style="font-size: 0.9rem;">{{ $hw->schoolClass->name ?? 'N/A' }} - {{ $hw->section->name ?? 'N/A' }}</div>
                                                <span class="badge badge-info" style="font-size: 0.75rem;">{{ $hw->subject->name ?? 'N/A' }}</span>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center justify-content-center" style="gap: 10px;">
                                                    <span class="font-weight-bold text-xs" style="min-width: 45px;">{{ $hw->submissions_count }} / {{ $hw->students_count }}</span>
                                                    <div class="progress mb-0 flex-grow-1" style="height: 6px; min-width: 80px; border-radius: 3px; background-color: #f1f5f9;">
                                                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ $hw->submission_rate }}%" aria-valuenow="{{ $hw->submission_rate }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if($hw->due_date)
                                                    <span class="{{ $hw->due_date->isPast() ? 'text-danger font-weight-bold' : 'text-dark' }}">
                                                        {{ $hw->due_date->format('d M, Y') }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">No date</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('school.study-center.homework.submissions', $hw) }}" class="btn btn-sm btn-outline-primary" title="View Submissions">
                                                    <i class="fas fa-file-invoice"></i> Evaluate
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Upcoming Live Classes List (Right) -->
        <div class="col-lg-5 col-md-12 mb-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-video mr-2 text-danger"></i> Upcoming Live Classes
                    </h5>
                    <a href="{{ route('school.study-center.live-classes.index') }}" class="btn btn-xs btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-3">
                    @if($upcomingLiveClasses->isEmpty())
                        <div class="empty-state py-5 text-center">
                            <i class="fas fa-video-slash fa-3x text-muted mb-3"></i>
                            <h6 class="text-dark font-weight-bold">No upcoming live classes</h6>
                            <p class="text-muted mb-0">Schedule live video classes with Jitsi integration.</p>
                        </div>
                    @else
                        <div class="d-flex flex-column" style="gap: 12px;">
                            @foreach($upcomingLiveClasses as $live)
                                @php
                                    $isLive = $live->isLive();
                                @endphp
                                <div class="card mb-0 shadow-xs border-light p-3" style="border-radius: 8px; transition: border-color 0.15s; {{ $isLive ? 'border-left: 4px solid #ef4444;' : 'border-left: 4px solid #3b82f6;' }}">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="font-weight-bold text-dark mb-0">{{ $live->title }}</h6>
                                            <span class="text-xs text-muted">{{ $live->subject->name ?? 'N/A' }} | {{ $live->schoolClass->name ?? 'N/A' }} - {{ $live->section->name ?? 'N/A' }}</span>
                                        </div>
                                        @if($isLive)
                                            <span class="badge badge-live px-2 py-1" style="font-size: 0.75rem;"><i class="fas fa-broadcast-tower mr-1"></i> LIVE</span>
                                        @else
                                            <span class="badge badge-scheduled px-2 py-1" style="font-size: 0.75rem;"><i class="far fa-clock mr-1"></i> Scheduled</span>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div style="font-size: 0.85rem;" class="text-secondary">
                                            <i class="far fa-calendar-alt mr-1"></i> {{ $live->start_time->format('d M, h:i A') }}
                                            <span class="text-muted ml-2">({{ $live->duration_minutes }} min)</span>
                                        </div>
                                        <div>
                                            @if($isLive)
                                                <a href="{{ route('school.study-center.live-classes.room', $live) }}" class="btn btn-sm btn-danger px-3">
                                                    <i class="fas fa-door-open mr-1"></i> Enter
                                                </a>
                                            @else
                                                <form action="{{ route('school.study-center.live-classes.start', $live) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary px-3">
                                                        <i class="fas fa-play mr-1"></i> Start
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row -->
    <div class="row mt-3">
        <!-- Submission Rate Chart (Left) -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-chart-bar mr-2 text-primary"></i> Homework Submission Rates
                    </h5>
                    <div class="text-xs text-muted">Percentage of submissions by class in the last 30 days</div>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 300px;">
                        <canvas id="submissionRateChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Average Marks Chart (Right) -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-award mr-2 text-success"></i> Average Evaluated Marks
                    </h5>
                    <div class="text-xs text-muted">Average score distribution by subject across assignments</div>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 300px;">
                        <canvas id="averageMarksChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .border-left-primary { border-left: 4px solid #007bff !important; }
    .border-left-success { border-left: 4px solid #28a745 !important; }
    .border-left-warning { border-left: 4px solid #ffc107 !important; }
    .border-left-danger { border-left: 4px solid #dc3545 !important; }
    
    .shadow-xs {
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .shadow-sm {
        box-shadow: 0 2px 8px rgba(0,0,0,0.06) !important;
    }
    .opacity-75 { opacity: 0.15; }
    
    .table td, .table th {
        vertical-align: middle;
    }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    // 1. Homework Submission Rate Chart
    const classRates = @json($classSubmissionRates);
    const classNames = Object.keys(classRates);
    const ratesData = Object.values(classRates);

    if (classNames.length === 0) {
        // Fallback placeholder/empty visualization
        const ctx = document.getElementById('submissionRateChart').getContext('2d');
        ctx.font = '14px Arial';
        ctx.fillStyle = '#64748b';
        ctx.textAlign = 'center';
        ctx.fillText('No homework submitted in the last 30 days', ctx.canvas.width / 2, ctx.canvas.height / 2);
    } else {
        new Chart(document.getElementById('submissionRateChart'), {
            type: 'bar',
            data: {
                labels: classNames,
                datasets: [{
                    label: 'Submission Rate (%)',
                    data: ratesData,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1.5,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) { return value + "%"; }
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 2. Average Marks by Subject Chart
    const subjectAverages = @json($subjectAverages);
    const subjectNames = Object.keys(subjectAverages);
    const averagesData = Object.values(subjectAverages);

    if (subjectNames.length === 0) {
        const ctx = document.getElementById('averageMarksChart').getContext('2d');
        ctx.font = '14px Arial';
        ctx.fillStyle = '#64748b';
        ctx.textAlign = 'center';
        ctx.fillText('No graded submissions yet', ctx.canvas.width / 2, ctx.canvas.height / 2);
    } else {
        new Chart(document.getElementById('averageMarksChart'), {
            type: 'bar',
            data: {
                labels: subjectNames,
                datasets: [{
                    label: 'Avg Score',
                    data: averagesData,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1.5,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>
@stop
