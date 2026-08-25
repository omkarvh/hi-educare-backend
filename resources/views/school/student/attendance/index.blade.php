@extends('adminlte::page')

@section('title', 'Student Attendance')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Student Attendance</h3>
    <small class="text-muted">Mark daily attendance by @term('class') &amp; @term('section')</small>
</div>
@stop

@section('css')
<style>
    /* Selected-status row tints (JS toggles .attendance-row-<Status>) */
    .attendance-row-Present { background-color: var(--tpl-green-soft) !important; }
    .attendance-row-Absent { background-color: var(--tpl-red-soft) !important; }
    .attendance-row-Late { background-color: var(--tpl-amber-soft) !important; }
    .attendance-row-Half-Day { background-color: var(--tpl-blue-soft) !important; }

    .sticky-save-footer {
        position: sticky; bottom: 0; background: #fff; padding: 14px 16px;
        border-top: 1px solid var(--tpl-border); z-index: 1030;
        box-shadow: 0 -6px 20px rgba(17, 24, 39, .06);
    }

    .attendance-options { white-space: nowrap; }
    .attendance-options .form-check { cursor: pointer; padding: 4px 10px; border-radius: 6px; transition: background-color .15s ease; margin-right: 4px; }
    .attendance-options .form-check:hover { background: var(--tpl-bg-soft); }

    .punch-time { font-size: 11px; font-weight: 600; white-space: nowrap; }
    .punch-time i { width: 14px; text-align: center; }
    .att-method-label { font-size: 9px; color: var(--tpl-text-3); }

    /* Mark-All quick buttons (keep .mark-all for JS) */
    .att-markall-label { color: var(--tpl-text-3); font-size: 12.5px; font-weight: 600; }
    .mark-all {
        border: 1px solid var(--tpl-border-strong); background: #fff; color: var(--tpl-text-2);
        border-radius: var(--tpl-radius-sm); padding: 4px 13px; font-size: 12.5px; font-weight: 600;
        cursor: pointer; transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .mark-all[data-status="Present"]:hover  { background: var(--tpl-green-soft); color: var(--tpl-green); border-color: var(--tpl-green-soft); }
    .mark-all[data-status="Absent"]:hover   { background: var(--tpl-red-soft);   color: var(--tpl-red);   border-color: var(--tpl-red-soft); }
    .mark-all[data-status="Late"]:hover     { background: var(--tpl-amber-soft); color: var(--tpl-amber); border-color: var(--tpl-amber-border); }
    .mark-all[data-status="Half Day"]:hover { background: var(--tpl-blue-soft);  color: var(--tpl-blue);  border-color: var(--tpl-blue-soft); }

    .att-btn-danger { color: var(--tpl-red) !important; border-color: var(--tpl-red-soft) !important; }
    .att-btn-danger:hover { background: var(--tpl-red-soft) !important; border-color: var(--tpl-red) !important; }
</style>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Filter Card --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-filter"></i> Mark Attendance</h5>
    </div>
    <div class="tpl-card-body">
        <form action="{{ route('school.student-attendance.index') }}" method="GET">
            <div class="row align-items-end">
                <div class="col-md-3">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="class_id">@term('class')</label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">-- Select @term('class') --</option>
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $selectedClass == $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="section_id">@term('section')</label>
                        <select name="section_id" id="section_id" class="form-control" required>
                            <option value="">-- Select @term('class') First --</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="date">Date</label>
                        <input type="date" name="date" id="date" class="form-control" value="{{ $selectedDate->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex flex-wrap justify-content-md-end align-items-center" style="gap: 8px;">
                        <button type="submit" class="btn tpl-btn-primary">
                            <i class="fas fa-search mr-1"></i> Find Students
                        </button>
                        @if($students->isNotEmpty())
                        <a href="{{ route('school.student-attendance.bulk.export', ['class_id' => $selectedClass, 'section_id' => $selectedSection, 'date' => $selectedDate->format('Y-m-d')]) }}" class="btn tpl-btn-ghost" title="Export Template">
                            <i class="fas fa-file-csv mr-1"></i> Template
                        </a>
                        @endif
                        <a href="{{ route('school.student-attendance.bulk.create') }}" class="btn tpl-btn-ghost" title="Bulk Import">
                            <i class="fas fa-upload mr-1"></i> Import
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(!empty($sectionDenied))
<div class="tpl-banner is-warning d-flex align-items-center mb-3">
    <i class="fas fa-lock fa-lg mr-3"></i>
    <div>
        <strong>{{ $sectionDenied }}</strong>
        <br><small>Pick one of your own @term('section', lower: true) from the dropdown above.</small>
    </div>
</div>
@endif

@if($students->isNotEmpty())
@php
    $alreadyTaken = $attendances->isNotEmpty();
@endphp

{{-- Status Banner --}}
@if($alreadyTaken)
<div class="tpl-banner is-warning d-flex align-items-center mb-3">
    <i class="fas fa-exclamation-triangle fa-lg mr-3"></i>
    <div>
        <strong>Attendance already recorded for {{ $selectedDate->format('d M, Y') }}.</strong>
        <br><small>The statuses shown below reflect previously saved data. Any changes will overwrite existing records.</small>
    </div>
    <span class="tpl-chip is-amber ml-auto">{{ $attendances->count() }}/{{ $students->count() }} Recorded</span>
</div>
@else
<div class="tpl-banner d-flex align-items-center mb-3">
    <i class="fas fa-info-circle fa-lg mr-3"></i>
    <div>
        <strong>No attendance recorded yet for {{ $selectedDate->format('d M, Y') }}.</strong>
        <br><small>Select the status for each student and click "Save Attendance". Use "Mark All" buttons for quick bulk actions.</small>
    </div>
</div>
@endif

{{-- Attendance List Card (overflow visible so the sticky save footer can stick) --}}
<div class="tpl-card no-hover" style="overflow: visible;">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <i class="fas fa-user-check"></i> Student List ({{ $students->count() }})
            @if($alreadyTaken)
                <span class="tpl-chip is-amber ml-1"><i class="fas fa-check-double"></i> Previously Saved</span>
            @endif
        </h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <span class="att-markall-label">Mark All:</span>
            <button type="button" class="mark-all" data-status="Present">Present</button>
            <button type="button" class="mark-all" data-status="Absent">Absent</button>
            <button type="button" class="mark-all" data-status="Late">Late</button>
            <button type="button" class="mark-all" data-status="Half Day">Half Day</button>
        </div>
    </div>
    <form action="{{ route('school.student-attendance.store') }}" method="POST" id="attendance-form">
        @csrf
        <input type="hidden" name="class_id" value="{{ $selectedClass }}">
        <input type="hidden" name="section_id" value="{{ $selectedSection }}">
        <input type="hidden" name="date" value="{{ $selectedDate->format('Y-m-d') }}">
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 10%;">Adm No.</th>
                        <th style="width: 6%;">Roll</th>
                        <th>Name</th>
                        <th>Attendance Status</th>
                        <th style="width: 8%;" class="text-center">Method</th>
                        <th style="width: 12%;" class="text-center">Punch In / Out</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                    @php
                        $record = $attendances->get($student->id);
                        $existingStatus = $record->status ?? null;
                        $existingRemark = $record->remarks ?? '';
                        $method = $record->method ?? null;
                        $punchIn = $record && $record->punch_in_time ? \Carbon\Carbon::parse($record->punch_in_time)->format('h:i A') : null;
                        $punchOut = $record && $record->punch_out_time ? \Carbon\Carbon::parse($record->punch_out_time)->format('h:i A') : null;
                        $hasPunch = $record && ($record->punch_in_time || $method === 'biometric');

                        $methodIcon = match($method) {
                            'biometric' => '<i class="fas fa-fingerprint text-primary"></i>',
                            'card' => '<i class="fas fa-id-card text-info"></i>',
                            'app' => '<i class="fas fa-mobile-alt text-success"></i>',
                            'manual' => '<i class="fas fa-hand-paper text-secondary"></i>',
                            'csv' => '<i class="fas fa-file-csv text-warning"></i>',
                            default => null,
                        };
                        $methodLabel = $method ? ucfirst($method) : null;
                    @endphp
                    <tr id="row_{{ $student->id }}">
                        <td>{{ $student->admission_no }}</td>
                        <td>{{ $student->roll_no }}</td>
                        <td>
                            <strong>{{ $student->full_name }}</strong>
                            @if($hasPunch)
                                <span class="tpl-chip is-green ml-1" title="Recorded via {{ $methodLabel }}">
                                    <i class="fas fa-check-circle"></i> Punched
                                </span>
                            @elseif($existingStatus)
                                @php
                                    $statusChip = $existingStatus == 'Present' ? 'is-green' : ($existingStatus == 'Absent' ? 'is-red' : ($existingStatus == 'Late' ? 'is-amber' : 'is-blue'));
                                @endphp
                                <span class="tpl-chip {{ $statusChip }} ml-1" title="Previously recorded">
                                    <i class="fas fa-history"></i> {{ $existingStatus }}
                                </span>
                            @endif
                        </td>
                        <td class="attendance-options">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input attendance-radio" type="radio"
                                    name="attendance[{{ $student->id }}]" id="present_{{ $student->id }}"
                                    value="Present" data-student-id="{{ $student->id }}" {{ $existingStatus == 'Present' ? 'checked' : '' }}>
                                <label class="form-check-label" for="present_{{ $student->id }}">Present</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input attendance-radio" type="radio"
                                    name="attendance[{{ $student->id }}]" id="absent_{{ $student->id }}"
                                    value="Absent" data-student-id="{{ $student->id }}" {{ $existingStatus == 'Absent' ? 'checked' : '' }}>
                                <label class="form-check-label text-danger" for="absent_{{ $student->id }}">Absent</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input attendance-radio" type="radio"
                                    name="attendance[{{ $student->id }}]" id="late_{{ $student->id }}"
                                    value="Late" data-student-id="{{ $student->id }}" {{ $existingStatus == 'Late' ? 'checked' : '' }}>
                                <label class="form-check-label text-warning" for="late_{{ $student->id }}">Late</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input attendance-radio" type="radio"
                                    name="attendance[{{ $student->id }}]" id="half_day_{{ $student->id }}"
                                    value="Half Day" data-student-id="{{ $student->id }}" {{ $existingStatus == 'Half Day' ? 'checked' : '' }}>
                                <label class="form-check-label text-info" for="half_day_{{ $student->id }}">Half Day</label>
                            </div>
                        </td>
                        <td class="text-center">
                            @if($methodIcon)
                                <span title="{{ $methodLabel }}">{!! $methodIcon !!}</span>
                                <div class="att-method-label">{{ $methodLabel }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($punchIn || $punchOut)
                                @if($punchIn)
                                    <div class="punch-time text-success"><i class="fas fa-sign-in-alt"></i> {{ $punchIn }}</div>
                                @endif
                                @if($punchOut)
                                    <div class="punch-time text-danger"><i class="fas fa-sign-out-alt"></i> {{ $punchOut }}</div>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <input type="text" name="remarks[{{ $student->id }}]" class="form-control form-control-sm" placeholder="Optional notes..." value="{{ $existingRemark }}">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{-- Sticky Save Footer --}}
        <div class="sticky-save-footer d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
            <div>
                @if($alreadyTaken)
                    <span class="text-warning small"><i class="fas fa-exclamation-triangle mr-1"></i> This will <strong>update</strong> existing attendance records.</span>
                    <button type="submit" form="clear-attendance-form" class="btn tpl-btn-ghost att-btn-danger ml-2">
                        <i class="fas fa-undo mr-1"></i> Clear / Reset Day
                    </button>
                @else
                    <span class="text-muted d-none d-md-inline small">
                        <i class="fas fa-info-circle mr-1"></i> Tip: Use "Mark All" to save time.
                    </span>
                @endif
            </div>
            <div class="d-flex align-items-center" style="gap: 12px;">
                <span class="text-muted small" id="unmarked-count"></span>
                <button type="submit" class="btn tpl-btn-primary px-4" id="saveBtn">
                    <i class="fas fa-save mr-1"></i> {{ $alreadyTaken ? 'Update Attendance' : 'Save Attendance' }}
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Separate form used by the "Clear / Reset Day" button (kept outside the main form) --}}
@if($alreadyTaken)
<form action="{{ route('school.student-attendance.clear') }}" method="POST" id="clear-attendance-form"
      onsubmit="return confirm('Clear ALL attendance for this class/section on {{ $selectedDate->format('d M, Y') }}? The day will be marked as not taken. This cannot be undone.');">
    @csrf
    <input type="hidden" name="class_id" value="{{ $selectedClass }}">
    <input type="hidden" name="section_id" value="{{ $selectedSection }}">
    <input type="hidden" name="date" value="{{ $selectedDate->format('Y-m-d') }}">
</form>
@endif
@endif
@stop

@section('js')
<script>
    $(document).ready(function() {
        var TOTAL_STUDENTS = {{ $students->count() }};

        function updateRowColor(studentId, status) {
            var row = $('#row_' + studentId);
            row.removeClass('attendance-row-Present attendance-row-Absent attendance-row-Late attendance-row-Half-Day');
            if (status) {
                row.addClass('attendance-row-' + status.replace(' ', '-'));
            }
        }

        $('.attendance-radio').change(function() {
            updateRowColor($(this).data('student-id'), $(this).val());
            updateUnmarkedCount();
        });

        $('.mark-all').click(function() {
            var status = $(this).data('status');
            $('input[value="' + status + '"]').prop('checked', true).trigger('change');
            var btn = $(this);
            var originalText = btn.text();
            btn.text('Marking...');
            setTimeout(function() { btn.text(originalText); }, 500);
        });

        // Initialize colors on load
        $('.attendance-radio:checked').each(function() {
            updateRowColor($(this).data('student-id'), $(this).val());
        });

        // Unmarked count tracker
        function updateUnmarkedCount() {
            var markedCount = $('input.attendance-radio:checked').length;
            var unmarked = TOTAL_STUDENTS - markedCount;
            var el = $('#unmarked-count');
            if (unmarked > 0) {
                el.html('<span class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i>' + unmarked + ' student(s) unmarked</span>');
            } else {
                el.html('<span class="text-success"><i class="fas fa-check-circle mr-1"></i>All students marked</span>');
            }
        }
        updateUnmarkedCount();

        // Form validation
        $('#attendance-form').on('submit', function(e) {
            var markedCount = $('input.attendance-radio:checked').length;
            if (markedCount < TOTAL_STUDENTS) {
                var unmarked = TOTAL_STUDENTS - markedCount;
                if (!confirm(unmarked + ' student(s) have no attendance status selected. They will NOT be saved.\n\nDo you want to continue?')) {
                    e.preventDefault();
                    return false;
                }
            }
            $(this).find('#saveBtn').attr('disabled', 'disabled').html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        });

        // Section fetch logic
        function fetchSections(classId, selectedSectionId) {
            selectedSectionId = selectedSectionId || null;
            var sectionSelect = $('#section_id');
            if (!classId) {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
                return;
            }
            // scope=attendance so a teacher is only offered the sections they
            // may actually mark — otherwise picking a sibling section landed on
            // a bare 403 page.
            var url = '{{ route("school.get-sections", ["class_id" => ":class_id", "scope" => "attendance"]) }}'.replace(':class_id', classId);
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            $.ajax({
                url: url, type: "GET", dataType: "json",
                success: function(data) {
                    sectionSelect.empty();
                    if (data.length > 0) {
                        sectionSelect.append('<option value="">-- Select @term('section') --</option>');
                        $.each(data, function(key, value) {
                            var selected = selectedSectionId == value.id ? 'selected' : '';
                            sectionSelect.append('<option value="' + value.id + '" ' + selected + '>' + value.name + '</option>');
                        });
                    } else {
                        sectionSelect.append('<option value="">-- No @term('section', lower: true) assigned to you --</option>');
                    }
                }
            });
        }

        var initialClassId = $('#class_id').val();
        var initialSectionId = '{{ $selectedSection }}';
        if (initialClassId) {
            fetchSections(initialClassId, initialSectionId);
        }

        $('#class_id').change(function() {
            fetchSections($(this).val());
        });
    });
</script>
@stop
