@extends('adminlte::page')

@section('title', 'Student Health Records')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-heartbeat mr-1" style="color: var(--tpl-red);"></i> Student Health Records</h3>
        <small class="text-muted">Blood group, checkups, allergies &amp; alerts for every student</small>
    </div>
    <ol class="breadcrumb bg-transparent p-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('school.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('school.students.index') }}">Students</a></li>
        <li class="breadcrumb-item active">Health Records</li>
    </ol>
</div>
@stop

@section('content')
<table id="health-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Roll No</th>
            <th>Name</th>
            <th>@term('class') &amp; @term('section')</th>
            <th>Blood Group</th>
            <th>Latest Checkup</th>
            <th>Allergies / Alerts</th>
            <th class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @foreach($students as $student)
            <tr>
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td>{{ $student->roll_no }}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="{{ $student->photo_url }}" class="hr-avatar mr-2" alt="Avatar">
                        <div class="d-flex flex-column">
                            <span class="hr-name">{{ $student->full_name }}</span>
                            <small class="text-muted">{{ $student->admission_no }}</small>
                        </div>
                    </div>
                </td>
                <td>{{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} - {{ $student->currentSession?->section?->name ?? 'N/A' }}</td>
                <td>
                    @if($student->blood_group)
                        <span class="tpl-chip is-red">{{ $student->blood_group }}</span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td>
                    @if($student->healthCheckups->count() > 0)
                        <span class="tpl-chip is-blue">{{ $student->healthCheckups->first()->checkup_date->format('d M, Y') }}</span>
                        <div class="hr-bmi">BMI: {{ $student->healthCheckups->first()->bmi ?? 'N/A' }}</div>
                    @else
                        <span class="tpl-chip is-muted">No Records</span>
                    @endif
                </td>
                <td>
                    @if($student->healthProfile && $student->healthProfile->allergies)
                        <span class="tpl-chip is-amber" data-toggle="tooltip" title="{{ $student->healthProfile->allergies }}">
                            <i class="fas fa-exclamation-triangle"></i> Allergies
                        </span>
                    @endif
                    @if($student->healthProfile && $student->healthProfile->chronic_conditions)
                        <span class="tpl-chip is-red" data-toggle="tooltip" title="{{ $student->healthProfile->chronic_conditions }}">
                            <i class="fas fa-notes-medical"></i> Chronic
                        </span>
                    @endif
                    @if(!$student->healthProfile || (!$student->healthProfile->allergies && !$student->healthProfile->chronic_conditions))
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="text-center text-nowrap">
                    <a href="{{ route('school.students.health.show', $student->id) }}" class="btn tpl-btn-primary btn-sm">
                        <i class="fas fa-stethoscope mr-1"></i> Manage Records
                    </a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@stop

@section('css')
<style>
    .hr-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1px solid var(--tpl-border); flex-shrink: 0; }
    .hr-name { font-weight: 600; color: var(--tpl-text); }
    .hr-bmi { font-size: 11px; color: var(--tpl-text-3); margin-top: 2px; }
    .tpl-chip i { font-size: .62rem; }
</style>
@stop

@push('js')
<script>
    $(function () {
        var table = tplDataTable('#health-table', {
            tplTitle: '<i class="fas fa-heartbeat"></i> Health Overview',
            tplView: {
                key: 'school-student-health',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + d[2] + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">@term('class') &amp; @term('section')</span><div class="tpl-gc-value">' + d[3] + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Blood Group</span><div class="tpl-gc-value">' + d[4] + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Latest Checkup</span><div class="tpl-gc-value">' + d[5] + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Allergies / Alerts</span><div class="tpl-gc-value">' + d[6] + '</div></div>' +
                        '<div class="tpl-gc-actions">' + d[7] + '</div>' +
                    '</div>';
                }
            },
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: -1, orderable: false, searchable: false }
            ],
            order: [[1, 'asc']],
            language: { searchPlaceholder: 'Search students…' },
            drawCallback: function () {
                $('[data-toggle="tooltip"]').tooltip();
            }
        });
    });
</script>
@endpush
