@extends('adminlte::page')

@section('title', term('class') . ' Rank List')

@section('content_header')@stop

@php
    $hasResult = $result !== null;
    $mode = $hasResult ? $result['mode'] : 'overall';
    $ranked = $hasResult ? $result['ranked'] : [];
    $unranked = $hasResult ? $result['unranked'] : [];
@endphp

@section('content')
@include('school.assessment.partials.header', ['activeTab' => 'ranking'])
@include('school.assessment.partials.flash')

<div class="card">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end" id="rank-form">
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">@term('class') <span class="text-danger">*</span></label>
                <select name="class_id" class="form-control form-control-sm" onchange="document.getElementById('rank-form').submit()">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string)($filters['class_id'] ?? '') === (string)$class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-2">
                <label class="small mb-1">Scope</label>
                <select name="occurrence_id" class="form-control form-control-sm" onchange="document.getElementById('rank-form').submit()">
                    <option value="">Overall — all assessments</option>
                    @foreach($occurrences as $occ)
                        <option value="{{ $occ->id }}" @selected((string)($filters['occurrence_id'] ?? '') === (string)$occ->id)>
                            {{ \Illuminate\Support\Str::limit(optional($occ->assessment)->title, 28) }} · {{ optional($occ->scheduled_date)->format('d M Y') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">@term('subject')</label>
                <select name="subject_id" class="form-control form-control-sm" onchange="document.getElementById('rank-form').submit()" {{ (empty($filters['class_id']) || ($filters['occurrence_id'] ?? false)) ? 'disabled' : '' }}>
                    <option value="">{{ empty($filters['class_id']) ? 'Pick a class first' : 'All' }}</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string)($filters['subject_id'] ?? '') === (string)$subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">From</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm" {{ $filters['occurrence_id'] ?? false ? 'disabled' : '' }}>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">To</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm" {{ $filters['occurrence_id'] ?? false ? 'disabled' : '' }}>
            </div>
            <div class="col-md-1 form-group mb-2">
                @if($hasResult)
                    <a href="{{ route('school.assessment.reports.ranking.pdf', $filters) }}" target="_blank" class="btn btn-sm btn-outline-danger btn-block"><i class="fas fa-file-pdf"></i></a>
                @else
                    <button class="btn btn-sm btn-secondary btn-block"><i class="fas fa-trophy"></i></button>
                @endif
            </div>
        </form>
    </div>
</div>

@if(!$hasResult)
    <div class="callout callout-info"><i class="fas fa-info-circle mr-1"></i> Select a class to see the rank list. Leave scope as <strong>Overall</strong> for cumulative ranking, or pick one sitting to rank a single test.</div>
@elseif(empty($ranked) && empty($unranked))
    <div class="callout callout-warning"><i class="fas fa-exclamation-triangle mr-1"></i> No students enrolled for this class in the current session.</div>
@else
    <div class="row mb-1">
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100"><div class="pa-stat-icon pa-bg-blue"><i class="fas fa-users"></i></div>
                <div><div class="pa-stat-label">Ranked</div><div class="pa-stat-value">{{ count($ranked) }}</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100"><div class="pa-stat-icon pa-bg-amber"><i class="fas fa-percentage"></i></div>
                <div><div class="pa-stat-label">@term('class') average</div><div class="pa-stat-value">{{ $result['class_avg'] !== null ? $result['class_avg'].'%' : '—' }}</div></div></div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="pa-card pa-stat-card h-100"><div class="pa-stat-icon pa-bg-emerald"><i class="fas fa-crown"></i></div>
                <div><div class="pa-stat-label">Topper</div>
                    <div class="pa-stat-value" style="font-size:1.2rem;">{{ count($ranked) ? $ranked[0]['name'] . ' · ' . $ranked[0]['percentage'] . '%' : '—' }}</div></div></div>
        </div>
    </div>

    <div class="pa-card">
        <div class="pa-section-title">
            <span>{{ $mode === 'sitting' ? 'Sitting rank list' : 'Cumulative rank list' }}</span>
            <span class="text-muted" style="font-size:.8rem;">{{ $mode === 'sitting' ? 'Ranked by this test' : 'Ranked by average %' }}</span>
        </div>
        <div class="table-responsive">
            <table class="pa-table">
                <thead>
                    <tr>
                        <th style="width:70px;">Rank</th>
                        <th>Student</th>
                        @if($mode === 'sitting')
                            <th class="text-center">Marks</th>
                        @else
                            <th class="text-center">Tests</th>
                            <th class="text-center">Best</th>
                        @endif
                        <th class="text-center">{{ $mode === 'sitting' ? 'Score %' : 'Average %' }}</th>
                        <th class="text-center">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ranked as $row)
                        @php($medal = $row['rank'] <= 3)
                        <tr>
                            <td>
                                <span class="pa-badge {{ $row['rank']==1 ? 'pa-bg-amber' : ($row['rank']==2 ? 'pa-bg-slate' : ($row['rank']==3 ? 'pa-bg-rose' : 'pa-bg-blue')) }}"
                                      style="font-size:.8rem;{{ $medal ? '' : 'background:#eef2f7;color:#64748b;' }}">
                                    {{ $medal ? '🏅 ' : '' }}#{{ $row['rank'] }}
                                </span>
                            </td>
                            <td><strong>{{ $row['name'] }}</strong> <small class="text-muted">({{ $row['roll_no'] ?? '—' }})</small></td>
                            @if($mode === 'sitting')
                                <td class="text-center">
                                    @if($row['absent'] ?? false)<span class="text-danger">Absent</span>
                                    @else {{ rtrim(rtrim(number_format((float)($row['marks'] ?? 0),2),'0'),'.') }}/{{ rtrim(rtrim(number_format((float)($row['max'] ?? 0),2),'0'),'.') }} @endif
                                </td>
                            @else
                                <td class="text-center">{{ $row['tests'] }}</td>
                                <td class="text-center">{{ $row['best'] !== null ? $row['best'].'%' : '—' }}</td>
                            @endif
                            <td class="text-center"><strong>{{ $row['percentage'] }}%</strong></td>
                            <td class="text-center">
                                @if($row['grade'])
                                    <span class="pa-badge {{ $row['grade']['badge'] }}" title="{{ $row['grade']['label'] }}">{{ $row['grade']['letter'] }}</span>
                                @else — @endif
                            </td>
                        </tr>
                    @endforeach
                    @foreach($unranked as $row)
                        <tr class="text-muted">
                            <td><span class="pa-badge pa-bg-slate">—</span></td>
                            <td>{{ $row['name'] }} <small>({{ $row['roll_no'] ?? '—' }})</small></td>
                            @if($mode === 'sitting')<td class="text-center">{{ ($row['absent'] ?? false) ? 'Absent' : '—' }}</td>
                            @else<td class="text-center">0</td><td class="text-center">—</td>@endif
                            <td class="text-center">—</td>
                            <td class="text-center">—</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(!empty($unranked))
            <div class="px-3 pb-2"><small class="text-muted">{{ count($unranked) }} student(s) have no graded result in this scope.</small></div>
        @endif
    </div>
@endif
@stop
