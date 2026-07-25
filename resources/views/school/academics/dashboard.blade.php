@extends('adminlte::page')

@section('title', 'Academic Dashboard')

@section('css')
<style>
    .acad-card {
        font-family: 'Inter', sans-serif;
        background: #fcfbf9;
        border-radius: 12px;
        border: 1px solid #eae7e1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    
    .acad-stat-card {
        display: flex;
        flex-direction: row;
        justify-content: flex-start;
        align-items: center;
        position: relative;
        padding: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    
    .acad-stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.05);
        border-color: #d6d2c4;
    }
    
    .acad-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 0;
        margin-right: 15px;
        flex-shrink: 0;
    }

    .acad-stat-icon.acad-bg-slate { background-color: #f1f5f9; color: #64748b; }
    .acad-stat-icon.acad-bg-amber { background-color: #fef3c7; color: #d97706; }
    .acad-stat-icon.acad-bg-sky { background-color: #e0f2fe; color: #0284c7; }
    .acad-stat-icon.acad-bg-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .acad-stat-icon.acad-bg-emerald { background-color: #d1fae5; color: #059669; }
    .acad-stat-icon.acad-bg-rose { background-color: #ffe4e6; color: #e11d48; }
    
    .acad-stat-content {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .acad-stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
        margin-bottom: 0;
        margin-top: 5px;
    }
    
    .acad-stat-label {
        font-size: 0.75rem;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0;
    }

    .acad-stat-sub {
        font-size: 0.75rem;
        margin-top: 4px;
    }
    
    .acad-section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .acad-table {
        width: 100%;
        margin-bottom: 0;
    }
    .acad-table th {
        background-color: #0f172a;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
        padding: 14px 18px;
        border: none;
        letter-spacing: 0.5px;
    }
    .acad-table td {
        padding: 14px 18px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 0.95rem;
    }
    .acad-table tr:last-child td {
        border-bottom: none;
    }
    .acad-table tr:hover td {
        background-color: #f8fafc;
    }
    
    .acad-badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .acad-badge-active { background-color: #dcfce7; color: #166534; }
    .acad-badge-review { background-color: #fef3c7; color: #854d0e; }
    .acad-badge-inactive { background-color: #f1f5f9; color: #64748b; }

    .acad-pagination {
        padding: 15px 20px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.85rem;
    }
    .acad-pagination .pagination { margin-bottom: 0; }
    .acad-pagination .page-link {
        border: 1px solid #e2e8f0;
        color: #334155;
        font-weight: 600;
        padding: 6px 12px;
        font-size: 0.85rem;
    }
    .acad-pagination .page-item.active .page-link {
        background-color: #0f172a;
        border-color: #0f172a;
        color: #fff;
    }

    /* Today's Timetable Widget */
    .acad-tt-item {
        padding: 14px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        gap: 15px;
    }
    .acad-tt-item:last-child {
        border-bottom: none;
    }
    .acad-tt-time {
        font-size: 0.8rem;
        font-weight: 700;
        color: #64748b;
        min-width: 50px;
        padding-top: 2px;
    }
    .acad-tt-content {
        flex: 1;
        background-color: #f8fafc;
        border-left: 3px solid #0f172a;
        border-radius: 0 8px 8px 0;
        padding: 12px 15px;
    }
    .acad-tt-subject {
        font-weight: 700;
        color: #0f172a;
        font-size: 0.95rem;
        margin-bottom: 2px;
    }
    .acad-tt-meta {
        font-size: 0.8rem;
        color: #64748b;
    }
    .acad-tt-class-badge {
        float: right;
        font-size: 0.7rem;
        font-weight: 700;
        color: #64748b;
        background: #e2e8f0;
        padding: 2px 8px;
        border-radius: 4px;
    }

    /* Promote Card */
    .acad-promote-card {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #ffffff;
        border: none;
    }
    .acad-promote-card .acad-section-title {
        color: #ffffff;
        border-bottom: 1px solid rgba(255,255,255,0.2);
    }
    .acad-promote-icon {
        width: 48px;
        height: 48px;
        background: rgba(255,255,255,0.2);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        margin-right: 15px;
    }
    .acad-promote-card .btn-light {
        font-weight: 700;
        border-radius: 8px;
        padding: 10px 20px;
        color: #92400e;
        border: none;
    }
    .acad-promote-card .btn-light:hover {
        background-color: #fef3c7;
        color: #78350f;
    }

    /* Session Badge */
    .acad-session-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 20px;
        background: #e0f2fe;
        color: #0369a1;
    }
    .acad-session-badge i { font-size: 0.7rem; }

    /* Action icons */
    .acad-action-icon {
        color: #94a3b8;
        font-size: 1rem;
        margin-right: 8px;
        transition: color 0.15s;
    }
    .acad-action-icon:hover { color: #0f172a; }
</style>
@stop

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'dashboard'])

<div class="pt-2 pb-4">
    <!-- Current Session Indicator -->
    @if($currentSession)
    <div class="mb-3">
        <span class="acad-session-badge">
            <i class="fas fa-circle text-success"></i>
            Current Session: {{ $currentSession->name }}
        </span>
    </div>
    @endif

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="acad-card acad-stat-card h-100">
                <div class="acad-stat-icon acad-bg-slate"><i class="fas fa-chalkboard"></i></div>
                <div class="acad-stat-content">
                    <div class="acad-stat-label">Total @terms('class')</div>
                    <div class="acad-stat-value">{{ $totalClasses }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="acad-card acad-stat-card h-100">
                <div class="acad-stat-icon acad-bg-indigo"><i class="fas fa-book-open"></i></div>
                <div class="acad-stat-content">
                    <div class="acad-stat-label">Active @terms('subject')</div>
                    <div class="acad-stat-value">{{ $activeSubjects }}</div>
                    <div class="acad-stat-sub text-muted">Across all sessions</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="acad-card acad-stat-card h-100">
                <div class="acad-stat-icon acad-bg-emerald"><i class="fas fa-tasks"></i></div>
                <div class="acad-stat-content">
                    <div class="acad-stat-label">Timetable Completion</div>
                    <div class="acad-stat-value">{{ $timetableCompletion }}%</div>
                    @if($sectionsWithoutTimetable > 0)
                        <div class="acad-stat-sub text-warning">{{ $sectionsWithoutTimetable }} sections pending</div>
                    @else
                        <div class="acad-stat-sub text-success">All sections configured</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3 mb-md-0">
            <div class="acad-card acad-stat-card h-100" style="border-right: 4px solid #f59e0b;">
                <div class="acad-stat-icon acad-bg-amber"><i class="fas fa-user-graduate"></i></div>
                <div class="acad-stat-content">
                    <div class="acad-stat-label">Students to Promote</div>
                    <div class="acad-stat-value">{{ number_format($studentsToPromote) }}</div>
                    @if($currentSession)
                        <div class="acad-stat-sub text-warning">Session ending soon</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Row (Top Section) -->
    <div class="row mb-4">
        <!-- Class & Section Overview Table -->
        <div class="col-lg-8 mb-4 mb-lg-0">
            <div class="acad-card mb-0 d-flex flex-column" style="height: 100%;">
                <div class="acad-section-title">
                    <span><i class="fas fa-th-list mr-2"></i> @term('class') & @term('section') Overview</span>
                    <div>
                        <a href="{{ route('school.classes.index') }}" class="btn btn-sm btn-acad-outline"><i class="fas fa-filter mr-1"></i> View All</a>
                    </div>
                </div>
                <div class="table-responsive flex-grow-1" style="max-height: 400px; overflow-y: auto;">
                    <table class="table acad-table mb-0">
                        <thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
                            <tr>
                                <th>@term('class') Name</th>
                                <th>@terms('section')</th>
                                <th>In-Charge Teacher</th>
                                <th>Student Count</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classes as $class)
                            <tr>
                                <td class="font-weight-bold">{{ $class->name }}</td>
                                <td>
                                    @if($class->sections->isNotEmpty())
                                        {{ $class->sections->pluck('name')->join(', ') }}
                                    @else
                                        <span class="text-muted font-italic">No sections</span>
                                    @endif
                                </td>
                                <td>
                                    @if($class->coordinator)
                                        <div class="d-flex align-items-center">
                                            <div class="bg-indigo rounded-circle d-flex align-items-center justify-content-center mr-2 text-white" style="width: 24px; height: 24px; font-size: 0.6rem; font-weight: 700;">
                                                {{ strtoupper(substr($class->coordinator->user->name ?? 'T', 0, 2)) }}
                                            </div>
                                            <span style="font-size: 0.9rem;">{{ Str::limit($class->coordinator->user->name ?? 'Unknown', 15) }}</span>
                                        </div>
                                    @else
                                        <span class="text-muted font-italic" style="font-size: 0.85rem;">Not Assigned</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-weight-bold">{{ $studentCounts[$class->id] ?? 0 }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('school.classes.edit', $class->id) }}" class="btn btn-sm btn-light text-muted mr-1"><i class="fas fa-pen"></i></a>
                                    <a href="{{ route('school.sections.index', ['class_id' => $class->id]) }}" class="btn btn-sm btn-light text-muted"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No classes found. <a href="{{ route('school.classes.create') }}">Create one</a></td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="acad-pagination mt-auto">
                    <span class="text-muted">Showing all {{ $classes->count() }} classes</span>
                    <span></span>
                </div>
            </div>
        </div>

        <!-- Right Sidebar (Timetable & Promote) -->
        <div class="col-lg-4 d-flex flex-column">
            <!-- Today's Timetable Widget -->
            <div class="acad-card mb-4 d-flex flex-column">
                <div class="acad-section-title">
                    <span><i class="far fa-clock mr-2"></i> Today's Timetable</span>
                    <a href="{{ route('school.timetable.index') }}" class="acad-badge acad-badge-active" style="font-size: 0.7rem; text-decoration: none;">VIEW FULL</a>
                </div>
                <div class="p-0" style="max-height: 250px; overflow-y: auto;">
                    @if($todayTimetable->isNotEmpty())
                        @foreach($todayTimetable as $entry)
                        <div class="acad-tt-item">
                            <div class="acad-tt-time">
                                {{ $entry->timeSlot ? \Carbon\Carbon::parse($entry->timeSlot->start_time)->format('H:i') : '--:--' }}
                            </div>
                            <div class="acad-tt-content">
                                <div class="acad-tt-subject">
                                    {{ $entry->subject->name ?? 'Unknown ' . term('subject') }}
                                    <span class="acad-tt-class-badge">{{ $entry->section?->schoolClass?->name ?? '' }} {{ $entry->section?->name ?? '' }}</span>
                                </div>
                                <div class="acad-tt-meta">
                                    @if($entry->room_number)
                                        Room {{ $entry->room_number }} •
                                    @endif
                                    {{ $entry->teacher?->user?->name ?? 'TBD' }}
                                </div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center p-4">
                            <div class="text-muted mb-2"><i class="fas fa-calendar-day fa-3x" style="opacity: 0.15;"></i></div>
                            <p class="text-muted text-sm mb-0">No timetable entries for {{ ucfirst(\Carbon\Carbon::now()->format('l')) }}.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Promote Batch CTA -->
            <div class="acad-card acad-promote-card mb-0 mt-auto">
                <div class="p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="acad-promote-icon">
                            <i class="fas fa-angle-double-up"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 font-weight-bold">Promote Batch</h5>
                        </div>
                    </div>
                    <p class="mb-3" style="opacity: 0.9; font-size: 0.9rem;">
                        @if($currentSession)
                            Start promoting students to the next academic session now.
                        @else
                            No active session. Create a session first.
                        @endif
                    </p>
                    <a href="{{ route('school.promote-students.index') }}" class="btn btn-light btn-block">
                        <i class="fas fa-arrow-right mr-2"></i> Initiate Promotion
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row (3 Fixed-Height Widgets) -->
    <div class="row">
        <!-- Teacher Workload -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="acad-card mb-0">
                <div class="acad-section-title">
                    <span><i class="fas fa-chalkboard-teacher mr-2"></i> Teacher Workload</span>
                    <a href="{{ route('school.assign-class-teacher.index') }}" class="text-muted" style="font-size: 0.85rem;"><i class="fas fa-external-link-alt"></i></a>
                </div>
                <div class="table-responsive" style="height: 300px; overflow-y: auto;">
                    <table class="table acad-table mb-0">
                        <thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
                            <tr>
                                <th>Teacher Name</th>
                                <th class="text-center">@terms('subject')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($teacherWorkload as $workload)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-indigo rounded-circle d-flex align-items-center justify-content-center mr-2 text-white" style="width: 32px; height: 32px; font-size: 0.75rem; font-weight: 700;">
                                            {{ strtoupper(substr($workload->staff->user->name ?? 'T', 0, 2)) }}
                                        </div>
                                        <span class="font-weight-bold">{{ Str::limit($workload->staff->user->name ?? 'Unknown', 20) }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="acad-badge acad-badge-active" style="font-size: 0.85rem;">{{ $workload->assignment_count }}</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">No teachers assigned yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Missing Timetables Alert -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="acad-card mb-0" style="{{ $missingTimetableSections->count() > 0 ? 'border-top: 3px solid #e11d48;' : 'border-top: 3px solid #059669;' }}">
                <div class="acad-section-title">
                    <span><i class="fas fa-exclamation-triangle mr-2 {{ $missingTimetableSections->count() > 0 ? 'text-danger' : 'text-success' }}"></i> Timetable Alerts</span>
                    <a href="{{ route('school.timetable.index') }}" class="text-muted" style="font-size: 0.85rem;"><i class="fas fa-external-link-alt"></i></a>
                </div>
                <div class="p-4" style="height: 300px; overflow-y: auto;">
                    @if($missingTimetableSections->count() > 0)
                        <div class="alert alert-warning" style="background-color: #fffbeb; border-color: #fde68a; color: #92400e; padding: 0.5rem 1rem; font-size: 0.9rem;">
                            <i class="fas fa-info-circle mr-1"></i> <strong>{{ $missingTimetableSections->count() }} section(s)</strong> are missing a timetable.
                        </div>
                        <ul class="list-group list-group-flush mb-3">
                            @foreach($missingTimetableSections as $missingSec)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0" style="background: transparent;">
                                    <span style="font-size: 0.9rem;"><i class="fas fa-minus text-muted mr-2" style="font-size: 0.6rem;"></i> {{ $missingSec->schoolClass->name ?? '' }} - {{ $missingSec->name }}</span>
                                    <a href="{{ route('school.timetable.index') }}" class="btn btn-xs btn-acad-outline">Setup</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3" style="opacity: 0.2;"></i>
                            <h6 class="font-weight-bold text-success">All Clear!</h6>
                            <p class="text-muted mb-0" style="font-size: 0.9rem;">Every active section has a timetable configured.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Quick Sessions Card -->
        <div class="col-lg-4">
            <div class="acad-card mb-0">
                <div class="acad-section-title">
                    <span><i class="fas fa-calendar-alt mr-2"></i> Sessions</span>
                    <a href="{{ route('school.academic-sessions.index') }}" class="text-muted" style="font-size: 0.85rem; text-decoration: none;"><i class="fas fa-external-link-alt"></i></a>
                </div>
                <div class="p-0" style="height: 300px; overflow-y: auto;">
                    @if($allSessions->isNotEmpty())
                        @foreach($allSessions as $session)
                        <div class="d-flex align-items-center justify-content-between px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #f1f5f9 !important;">
                            <div>
                                <div class="font-weight-bold text-dark">{{ $session->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem; margin-top: 2px;"><i class="fas fa-user-graduate mr-1"></i> {{ number_format($session->students_count ?? 0) }} Students</div>
                            </div>
                            @if($session->is_current)
                                <span class="acad-badge acad-badge-active">CURRENT</span>
                            @else
                                <span class="acad-badge acad-badge-inactive">PAST</span>
                            @endif
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted mb-0">No sessions available.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@stop
