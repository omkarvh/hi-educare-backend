@extends('adminlte::page')

@section('title', 'Exam Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .ex-card {
        font-family: 'Inter', sans-serif;
        background: #fcfbf9;
        border-radius: 12px;
        border: 1px solid #eae7e1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .ex-stat-card {
        display: flex; align-items: center;
        padding: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .ex-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); border-color: #d6d2c4; }
    .ex-stat-icon {
        width: 48px; height: 48px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-right: 15px; flex-shrink: 0;
    }
    .ex-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .ex-bg-teal { background-color: #ccfbf1; color: #0d9488; }
    .ex-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    .ex-bg-amber { background-color: #fef3c7; color: #d97706; }
    .ex-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .ex-bg-emerald { background-color: #d1fae5; color: #059669; }
    .ex-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .ex-stat-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1.1; margin-top: 5px; word-wrap: break-word; word-break: break-word; }
    .ex-stat-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .ex-stat-sub { font-size: 0.75rem; margin-top: 4px; word-wrap: break-word; word-break: break-word; }
    @media (max-width: 767px) {
        .ex-stat-card { padding: 15px 10px; flex-direction: column; align-items: flex-start; }
        .ex-stat-icon { width: 36px; height: 36px; font-size: 1.1rem; margin-right: 0; margin-bottom: 8px; }
        .ex-stat-value { font-size: 1.25rem; }
        .ex-stat-label { font-size: 0.7rem; }
        .ex-stat-sub { font-size: 0.65rem; }
    }
    .ex-section-title {
        font-size: 1.1rem; font-weight: 700; color: #0f172a;
        padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
    }
    .ex-section-title a { font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
    .ex-section-title a:hover { color: #0f172a; }
    .ex-activity-icon { width: 30px; height: 30px; border-radius: 7px; display:flex; align-items:center; justify-content:center; background:#f1f5f9; flex-shrink:0; }
    .ex-empty { text-align:center; padding: 30px 15px; color:#94a3b8; }
    .ex-empty i { font-size: 2.2rem; opacity: 0.25; display:block; margin-bottom: 8px; }
    .ex-op-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
    .ex-op-row:last-child { border-bottom: none; }
    .ex-op-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
    .ex-op-value { font-size: 1.1rem; font-weight: 800; color: #0f172a; }
    .ex-prog-row { padding: 12px 20px; border-bottom: 1px solid #f1f5f9; }
    .ex-prog-row:last-child { border-bottom: none; }
</style>
@stop

@section('content')
@include('school.exams.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button><i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}</div>
@endif

<div class="pb-4">
    {{-- Primary stat cards --}}
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <div class="ex-card ex-stat-card h-100">
                <div class="ex-stat-icon ex-bg-sky"><i class="fas fa-list-alt"></i></div>
                <div>
                    <div class="ex-stat-label">Exams This Session</div>
                    <div class="ex-stat-value">{{ number_format($sessionExams) }}</div>
                    <div class="ex-stat-sub text-muted">{{ number_format($totalExams) }} total all-time</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ex-card ex-stat-card h-100" style="border-right: 4px solid #0284c7;">
                <div class="ex-stat-icon ex-bg-indigo"><i class="fas fa-calendar-alt"></i></div>
                <div>
                    <div class="ex-stat-label">Upcoming Exams</div>
                    <div class="ex-stat-value">{{ number_format($upcomingExamsCount) }}</div>
                    <div class="ex-stat-sub text-primary">{{ number_format($ongoingExamsCount) }} ongoing now</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ex-card ex-stat-card h-100">
                <div class="ex-stat-icon ex-bg-amber"><i class="fas fa-edit"></i></div>
                <div>
                    <div class="ex-stat-label">Marks Entry</div>
                    <div class="ex-stat-value">{{ $marksEntryPct }}%</div>
                    <div class="ex-stat-sub text-muted">{{ number_format($scoredDistributions) }} of {{ number_format($totalDistributions) }} subjects scored</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ex-card ex-stat-card h-100">
                <div class="ex-stat-icon ex-bg-emerald"><i class="fas fa-file-invoice"></i></div>
                <div>
                    <div class="ex-stat-label">Published Marksheets</div>
                    <div class="ex-stat-value">{{ number_format($publishedSetups) }}</div>
                    <div class="ex-stat-sub text-success">{{ number_format($publishedUploads) }} uploaded &amp; published</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Marks entry completion bar --}}
    <div class="ex-card mb-4 p-4">
        @php $barColor = $marksEntryPct >= 80 ? 'bg-success' : ($marksEntryPct >= 50 ? 'bg-info' : 'bg-warning'); @endphp
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <h6 class="mb-0 font-weight-bold"><i class="fas fa-bullseye text-primary mr-2"></i>Overall Marks Entry Progress</h6>
                <small class="text-muted">Percentage of class-subject distributions that have marks entered.</small>
            </div>
            <div class="text-right">
                <h4 class="mb-0 font-weight-bold {{ str_replace('bg-', 'text-', $barColor) }}">{{ $marksEntryPct }}%</h4>
            </div>
        </div>
        <div class="progress" style="height: 12px; border-radius: 6px;">
            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $marksEntryPct }}%" aria-valuenow="{{ $marksEntryPct }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </div>

    {{-- Middle row: schedule trend + exam type chart + attendance chart --}}
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-chart-line mr-2"></i> Upcoming Exam Schedule (Next 15 Days)</span></div>
                <div class="p-4">
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="scheduleChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-tags mr-2" style="color:#d97706;"></i> By Exam Type</span></div>
                <div class="p-4">
                    @if($examTypeBreakdown->isEmpty())
                        <div class="ex-empty"><i class="fas fa-chart-pie"></i> No data yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="examTypeChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-3 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-user-check mr-2" style="color:var(--tpl-primary-2);"></i> Exam Attendance</span></div>
                <div class="p-4">
                    @if($attendanceBreakdown->isEmpty())
                        <div class="ex-empty"><i class="fas fa-clipboard-check"></i> No marks recorded yet.</div>
                    @else
                        <div style="position: relative; height: 220px; width: 100%; display: flex; justify-content: center;">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: Marks entry by exam + Pass vs Fail by class --}}
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-clipboard-list mr-2" style="color:#0284c7;"></i> Marks Entry Progress by Exam</span></div>
                <div>
                    @forelse($examProgress as $ep)
                    <div class="ex-prog-row">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="font-weight-bold text-dark text-sm">{{ $ep['name'] }}</span>
                            <span class="text-sm text-muted">{{ $ep['scored'] }}/{{ $ep['total'] }} · {{ $ep['percent'] }}%</span>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 5px;">
                            <div class="progress-bar {{ $ep['percent'] >= 80 ? 'bg-success' : ($ep['percent'] >= 50 ? 'bg-info' : 'bg-warning') }}" role="progressbar" style="width: {{ $ep['percent'] }}%"></div>
                        </div>
                    </div>
                    @empty
                    <div class="ex-empty"><i class="fas fa-clipboard-list"></i> No exam distributions configured yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-chart-bar mr-2" style="color:#059669;"></i> Pass vs Fail by @term('class')</span></div>
                <div class="p-4">
                    @if($classPerformance->isEmpty())
                        <div class="ex-empty"><i class="fas fa-chalkboard"></i> No marks data to analyse yet.</div>
                    @else
                        <div style="position: relative; height: 240px; width: 100%;">
                            <canvas id="classChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom row: Recent exams, Upcoming exams, Operations --}}
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-history mr-2 text-secondary"></i> Recent Exams</span></div>
                <div style="max-height: 300px; overflow-y:auto;">
                    @forelse($recentExams as $exam)
                    <div class="d-flex align-items-center" style="gap:12px; padding:11px 15px; border-bottom:1px solid #f1f5f9;">
                        <div class="ex-activity-icon"><i class="fas fa-file-alt text-info"></i></div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600; color:#0f172a; font-size:0.85rem;">{{ $exam->name }}</div>
                            <div class="text-muted" style="font-size:0.75rem;">{{ optional($exam->academicSession)->name }} · {{ optional($exam->start_date)->format('d M, Y') }}</div>
                        </div>
                    </div>
                    @empty
                    <div class="ex-empty"><i class="fas fa-file-alt"></i> No exams created yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-calendar-alt mr-2" style="color:#059669;"></i> Upcoming Exams</span></div>
                <div>
                    @forelse($upcomingExams as $exam)
                    <div class="ex-op-row flex-column align-items-start">
                        <div class="w-100 d-flex justify-content-between">
                            <span class="ex-op-label font-weight-bold text-dark">{{ $exam->name }}</span>
                            <span class="badge badge-info"><i class="far fa-clock"></i> {{ optional($exam->start_date)->format('M d') }}</span>
                        </div>
                        <div class="w-100 mt-1 text-sm text-muted">
                            {{ optional($exam->academicSession)->name }}
                            @if($exam->start_date && $exam->end_date)
                                · {{ $exam->start_date->format('d M') }} – {{ $exam->end_date->format('d M, Y') }}
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="ex-empty"><i class="fas fa-calendar-check"></i> No upcoming exams scheduled.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="ex-card h-100">
                <div class="ex-section-title"><span><i class="fas fa-tasks mr-2"></i> Operations</span></div>
                <div>
                    <div class="ex-op-row">
                        <span class="ex-op-label"><i class="fas fa-tags mr-2" style="color:#d97706;"></i> Exam Types</span>
                        <a href="{{ route('school.exam-types.index') }}" class="ex-op-value text-dark text-decoration-none">{{ number_format($examTypesCount) }}</a>
                    </div>
                    <div class="ex-op-row">
                        <span class="ex-op-label"><i class="fas fa-award mr-2" style="color:var(--tpl-primary);"></i> Grades</span>
                        <a href="{{ route('school.grades.index') }}" class="ex-op-value text-dark text-decoration-none">{{ number_format($gradesCount) }}</a>
                    </div>
                    <div class="ex-op-row">
                        <span class="ex-op-label"><i class="fas fa-calendar-alt text-success mr-2"></i> Scheduled Papers</span>
                        <a href="{{ route('school.exam-schedule.index') }}" class="ex-op-value text-dark text-decoration-none">{{ number_format($schedulesCount) }}</a>
                    </div>
                    <div class="ex-op-row">
                        <span class="ex-op-label"><i class="fas fa-tools mr-2" style="color:#0d9488;"></i> Report Card Setups</span>
                        <a href="{{ route('school.report-card-setups.index') }}" class="ex-op-value text-dark text-decoration-none">{{ number_format($reportSetupsCount) }}</a>
                    </div>
                    <div class="ex-op-row">
                        <span class="ex-op-label"><i class="fas fa-cloud-upload-alt text-warning mr-2"></i> Uploaded Marksheets</span>
                        <a href="{{ route('school.marksheet.upload.list') }}" class="ex-op-value text-dark text-decoration-none">{{ number_format($uploadedMarksheetsCount) }}</a>
                    </div>
                </div>
                <div class="p-3">
                    <a href="{{ route('school.exam-marks.entry') }}" class="btn btn-sm btn-block" style="background:#0f172a; color:#fff;"><i class="fas fa-edit mr-1"></i> Enter Marks</a>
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
    // --- Upcoming exam schedule line chart ---
    var schedEl = document.getElementById('scheduleChart');
    if (schedEl) {
        new Chart(schedEl, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: 'Papers',
                    data: @json($trendCounts),
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2,132,199,0.08)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: '#0284c7',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { font: { size: 10 }, precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }

    // --- By exam type doughnut ---
    var etEl = document.getElementById('examTypeChart');
    if (etEl) {
        new Chart(etEl, {
            type: 'doughnut',
            data: {
                labels: @json($examTypeBreakdown->pluck('label')),
                datasets: [{ data: @json($examTypeBreakdown->pluck('total')), backgroundColor: ['#0ea5e9','#f59e0b','#8b5cf6','#10b981','#f43f5e','#64748b','#06b6d4','#d946ef'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    // --- Attendance doughnut ---
    var atEl = document.getElementById('attendanceChart');
    if (atEl) {
        new Chart(atEl, {
            type: 'doughnut',
            data: {
                labels: @json($attendanceBreakdown->pluck('label')),
                datasets: [{ data: @json($attendanceBreakdown->pluck('total')), backgroundColor: ['#059669','#e11d48','#d97706','#0284c7','#6366f1','#14b8a6'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });
    }

    // --- Pass vs Fail by class bar chart ---
    var classEl = document.getElementById('classChart');
    if (classEl) {
        new Chart(classEl, {
            type: 'bar',
            data: {
                labels: @json($classPerformance->pluck('label')),
                datasets: [
                    { label: 'Passed', data: @json($classPerformance->pluck('passed')), backgroundColor: '#059669', borderRadius: 4, barPercentage: 0.6 },
                    { label: 'Failed', data: @json($classPerformance->pluck('failed')), backgroundColor: '#e11d48', borderRadius: 4, barPercentage: 0.6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    x: { beginAtZero: true, stacked: true, ticks: { font: { size: 10 }, precision: 0 }, grid: { color: '#f1f5f9' } },
                    y: { stacked: true, ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }
});
</script>
@stop
