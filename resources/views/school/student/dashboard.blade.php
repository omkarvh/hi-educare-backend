@extends('adminlte::page')

@section('title', 'Student Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .st-card {
        font-family: 'Inter', sans-serif;
        background: #fcfbf9;
        border-radius: 12px;
        border: 1px solid #eae7e1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .st-stat-card {
        display: flex; align-items: center;
        padding: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .st-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); border-color: #d6d2c4; }
    .st-stat-icon {
        width: 48px; height: 48px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-right: 15px; flex-shrink: 0;
    }
    .st-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .st-bg-teal { background-color: #ccfbf1; color: #0d9488; }
    .st-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    .st-bg-amber { background-color: #fef3c7; color: #d97706; }
    .st-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .st-bg-emerald { background-color: #d1fae5; color: #059669; }
    .st-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .st-stat-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1; margin-top: 5px; }
    .st-stat-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .st-stat-sub { font-size: 0.75rem; margin-top: 4px; }
    .st-section-title {
        font-size: 1.1rem; font-weight: 700; color: #0f172a;
        padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
    }
    .st-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .st-section-title a:hover { color: #0f172a; }
    .st-activity-icon { width: 30px; height: 30px; border-radius: 7px; display:flex; align-items:center; justify-content:center; background:#f1f5f9; flex-shrink:0; }
    .st-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .st-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
    .st-op-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
    .st-op-row:last-child { border-bottom: none; }
    .st-op-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
    .st-op-value { font-size: 1.1rem; font-weight: 800; color: #0f172a; }
</style>
@stop

@section('content')
@include('school.student.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="pb-4">
    {{-- Primary stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.students.index') }}" class="text-decoration-none">
                <div class="st-card st-stat-card h-100">
                    <div class="st-stat-icon st-bg-sky"><i class="fas fa-user-graduate"></i></div>
                    <div>
                        <div class="st-stat-label">Students (This Session)</div>
                        <div class="st-stat-value">{{ number_format($totalStudents) }}</div>
                        <div class="st-stat-sub text-muted">{{ $classesWithStudents }} classes active</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.students.create') }}" class="text-decoration-none">
                <div class="st-card st-stat-card h-100" style="border-right: 4px solid #14b8a6;">
                    <div class="st-stat-icon st-bg-teal"><i class="fas fa-user-plus"></i></div>
                    <div>
                        <div class="st-stat-label">New Admissions</div>
                        <div class="st-stat-value">{{ number_format($newAdmissionsThisMonth) }}</div>
                        <div class="st-stat-sub {{ $newAdmissionsThisMonth ? 'text-success' : 'text-muted' }}">This month</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.student-attendance.index') }}" class="text-decoration-none">
                <div class="st-card st-stat-card h-100">
                    <div class="st-stat-icon st-bg-emerald"><i class="fas fa-clipboard-check"></i></div>
                    <div>
                        <div class="st-stat-label">Present Today</div>
                        <div class="st-stat-value">{{ number_format($presentToday) }}</div>
                        <div class="st-stat-sub text-muted">{{ $absentToday }} absent · {{ $markedToday }} marked</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('school.student-behavior.index') }}" class="text-decoration-none">
                <div class="st-card st-stat-card h-100">
                    <div class="st-stat-icon st-bg-amber"><i class="fas fa-user-shield"></i></div>
                    <div>
                        <div class="st-stat-label">Behavior Records</div>
                        <div class="st-stat-value">{{ number_format($behaviorThisMonth) }}</div>
                        <div class="st-stat-sub text-muted">
                            <span class="text-success">{{ $positiveBehavior }} positive</span> · <span class="text-danger">{{ $negativeBehavior }} negative</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Middle row: class chart + recent activity --}}
    <div class="row">
        <div class="col-lg-5">
            <div class="st-card">
                <div class="st-section-title"><span><i class="fas fa-chart-pie mr-2"></i> Students by @term('class')</span></div>
                <div class="p-4">
                    @if($classBreakdown->isEmpty())
                        <div class="st-empty"><i class="fas fa-user-graduate"></i> No students enrolled yet.</div>
                    @else
                        <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="classChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="st-card">
                <div class="st-section-title"><span><i class="fas fa-history mr-2"></i> Recent Activity</span></div>
                <div style="max-height: 305px; overflow-y:auto;">
                    @forelse($recentActivity as $a)
                    <div class="d-flex align-items-center" style="gap:12px; padding:11px 20px; border-bottom:1px solid #f1f5f9;">
                        <div class="st-activity-icon"><i class="{{ $a['icon'] }}"></i></div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600; color:#0f172a; font-size:0.9rem;">{{ $a['name'] }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">{{ $a['label'] }} · {{ $a['meta'] }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-muted" style="font-size:0.72rem;">{{ optional($a['at'])->diffForHumans(null, true) }} ago</div>
                        </div>
                    </div>
                    @empty
                    <div class="st-empty"><i class="fas fa-stream"></i> No recent activity.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom row: gender chart, upcoming birthdays, operations --}}
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="st-card h-100">
                <div class="st-section-title"><span><i class="fas fa-venus-mars mr-2" style="color:var(--tpl-primary-2);"></i> Gender Distribution</span></div>
                <div class="p-4">
                    @if($genderBreakdown->isEmpty())
                        <div class="st-empty"><i class="fas fa-user-graduate"></i> No students yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="genderChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="st-card h-100">
                <div class="st-section-title"><span><i class="fas fa-birthday-cake mr-2" style="color:#e11d48;"></i> Upcoming Birthdays ({{ $windowDays }} days)</span></div>
                <div style="max-height:300px; overflow-y:auto;">
                    @if($upcomingBirthdays->isEmpty())
                        <div class="st-empty"><i class="fas fa-calendar-day"></i> No birthdays in the next {{ $windowDays }} days.</div>
                    @else
                        @foreach($upcomingBirthdays as $b)
                        <div class="st-op-row">
                            <span class="st-op-label"><i class="fas fa-birthday-cake mr-2" style="color:#e11d48;"></i> {{ $b['name'] }}
                                <div class="text-muted" style="font-size:0.72rem; font-weight:400; margin-left:24px;">{{ $b['meta'] }}</div>
                            </span>
                            <span class="text-muted" style="font-size:0.8rem;">{{ $b['date']->format('d M') }}</span>
                        </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="st-card h-100">
                <div class="st-section-title"><span><i class="fas fa-tasks mr-2"></i> Operations</span></div>
                <div>
                    <div class="st-op-row">
                        <span class="st-op-label"><i class="fas fa-tags text-indigo mr-2" style="color:var(--tpl-primary);"></i> Student Categories</span>
                        <a href="{{ route('school.student-categories.index') }}" class="st-op-value text-dark text-decoration-none">{{ number_format($categoriesCount) }}</a>
                    </div>
                    <div class="st-op-row">
                        <span class="st-op-label"><i class="fas fa-home text-warning mr-2"></i> Student Houses</span>
                        <a href="{{ route('school.student-houses.index') }}" class="st-op-value text-dark text-decoration-none">{{ number_format($housesCount) }}</a>
                    </div>
                    <div class="st-op-row">
                        <span class="st-op-label"><i class="fas fa-clipboard-check text-success mr-2"></i> Attendance Marked Today</span>
                        <a href="{{ route('school.student-attendance.index') }}" class="st-op-value text-dark text-decoration-none">{{ number_format($markedToday) }}</a>
                    </div>
                    <div class="st-op-row">
                        <span class="st-op-label"><i class="fas fa-user-slash text-danger mr-2"></i> Disabled Students</span>
                        <a href="{{ route('school.disabled-students.index') }}" class="st-op-value text-dark text-decoration-none">{{ number_format($disabledStudents) }}</a>
                    </div>
                </div>
                <div class="p-3">
                    <a href="{{ route('school.students.index') }}" class="btn btn-sm btn-block" style="background:#0f172a; color:#fff;"><i class="fas fa-list-alt mr-1"></i> View All Students</a>
                    <a href="{{ route('school.students.bulk-upload.create') }}" class="btn btn-sm btn-block btn-outline-secondary mt-2"><i class="fas fa-upload mr-1"></i> Bulk Upload Students</a>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function () {
    // --- Students by Class doughnut chart ---
    var classEl = document.getElementById('classChart');
    if (classEl) {
        var classLabels = @json($classBreakdown->pluck('label'));
        var classData = @json($classBreakdown->pluck('total'));
        new Chart(classEl, {
            type: 'doughnut',
            data: { labels: classLabels, datasets: [{ data: classData, backgroundColor: ['#0284c7','#d97706','#059669','#e11d48','#4f46e5','#14b8a6','#f97316','#6366f1','#ec4899','#64748b','#84cc16','#06b6d4'] }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });
    }

    // --- Gender distribution pie chart ---
    var genderEl = document.getElementById('genderChart');
    if (genderEl) {
        var genderLabels = @json($genderBreakdown->pluck('label'));
        var genderData = @json($genderBreakdown->pluck('total'));
        new Chart(genderEl, {
            type: 'pie',
            data: { labels: genderLabels, datasets: [{ data: genderData, backgroundColor: ['#0284c7','#ec4899','#64748b','#d97706','#059669'] }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });
    }
});
</script>
@stop
