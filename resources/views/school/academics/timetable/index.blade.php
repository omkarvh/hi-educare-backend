@extends('adminlte::page')
@section('title', term('class') . ' Timetable')
@section('plugins.Select2', true)
@section('css')
<style>
    /* Reflect a live conflict on Select2-wrapped controls. */
    .tt-cell select.is-invalid + .select2-container .select2-selection {
        border: 1px solid #dc3545 !important;
    }
    .tt-cell .conflict-msg { font-size: 0.72rem; line-height: 1.1; margin-top: 2px; }
    .tt-cell .select2-container { margin-bottom: 4px; }
    /* Shift badge in the (blue) card header — force contrast so it doesn't inherit
       the header's white anchor colour and vanish on the white pill. */
    .tt-shift-badge {
        display: inline-flex; align-items: center; gap: 5px;
        background: #ffffff; color: #1f2d3d !important;
        font-size: 0.72rem; font-weight: 600; line-height: 1;
        padding: 4px 10px; border-radius: 12px; white-space: nowrap;
        box-shadow: 0 1px 2px rgba(0,0,0,.15); text-decoration: none !important;
    }
    .tt-shift-badge:hover { background: #f1f5f9; color: #0b2239 !important; }
    .tt-shift-badge i { color: #2563eb; }
</style>
@stop
@section('content')
@include('school.academics.partials.header', ['activeTab' => 'timetable'])
@if(session('success'))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    {{ session('success') }}
</div>
@endif
@if(session('warning'))
<div class="alert alert-warning alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    <i class="fas fa-exclamation-triangle mr-1"></i>{{ session('warning') }}
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    <i class="fas fa-exclamation-triangle mr-1"></i>{{ session('error') }}
</div>
@endif
<div class="card card-info">
    <div class="card-header">
        <h3 class="card-title">Select @term('class') & @term('section')</h3>
    </div>
    <form method="GET" action="{{ route('school.timetable.index') }}">
        <div class="card-body">
            <div class="row">
                <div class="form-group col-md-6"><label>@term('class')</label><select id="class_id" class="form-control">
                        <option value="">-- Select @term('class') --</option>@foreach($classes as $class)<option value="{{ $class->id }}" {{ optional($selectedSection)->school_class_id == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>@endforeach
                    </select></div>
                <div class="form-group col-md-6"><label>@term('section')</label><select name="section_id" id="section_id" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Select @term('class') First --</option>
                    </select></div>
            </div>
        </div>
    </form>
</div>

@php $school = auth()->user()->school; @endphp
<div class="card card-outline card-secondary collapsed-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-sliders-h mr-1"></i> Load Rules
            @if($school->timetable_max_periods_per_day || $school->timetable_max_consecutive_periods)
            <span class="badge badge-info ml-1">active</span>
            @else
            <small class="text-muted ml-1">(optional)</small>
            @endif
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('school.timetable.rules.update') }}">
            @csrf
            <div class="row align-items-end">
                <div class="form-group col-md-4">
                    <label class="small">Max periods per day, per teacher</label>
                    <input type="number" min="1" max="20" name="timetable_max_periods_per_day" class="form-control form-control-sm"
                           value="{{ $school->timetable_max_periods_per_day }}" placeholder="No limit">
                </div>
                <div class="form-group col-md-4">
                    <label class="small">Max consecutive periods, per teacher</label>
                    <input type="number" min="1" max="20" name="timetable_max_consecutive_periods" class="form-control form-control-sm"
                           value="{{ $school->timetable_max_consecutive_periods }}" placeholder="No limit">
                </div>
                <div class="form-group col-md-4">
                    <button class="btn btn-sm btn-secondary"><i class="fas fa-save mr-1"></i> Save rules</button>
                </div>
            </div>
            <small class="text-muted">Leave blank for no limit. Enforced when saving a timetable — periods that would breach a limit are skipped and reported.</small>
        </form>
    </div>
</div>

@if($selectedSection)
<form action="{{ route('school.timetable.store') }}" method="POST">
    @csrf
    <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
    <div class="card card-primary">
        <div class="card-header d-flex flex-wrap align-items-center">
            <h3 class="card-title mb-0 d-flex align-items-center flex-wrap">
                <span>Timetable for {{ $selectedSection->schoolClass->name }} - @term('section') {{ $selectedSection->name }}</span>
                @if($periodSet)
                <a href="{{ route('school.period-sets.index') }}" class="tt-shift-badge ml-2"
                   title="This {{ term('class', lower: true) }} follows the '{{ $periodSet->name }}' period set — click to manage shifts">
                    <i class="fas fa-clock"></i><span>{{ $periodSet->name }}</span>
                </a>
                @endif
            </h3>
            <div class="ml-auto d-flex align-items-center" style="gap: 6px;">
                <select id="copy-source-day" class="form-control form-control-sm" style="width: auto;">
                    <option value="">Copy a day…</option>
                    @foreach($days as $day)<option value="{{ $day }}">{{ $day }}</option>@endforeach
                </select>
                <button type="button" id="copy-day-btn" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-copy mr-1"></i>Copy to all days
                </button>
                <button type="button" id="clear-all-btn" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-eraser mr-1"></i>Clear all
                </button>
                <span class="border-left mx-1" style="height: 24px;"></span>
                <a class="btn btn-sm btn-outline-light" target="_blank" title="Print this class timetable"
                   href="{{ route('school.timetable.print', ['section_id' => $selectedSection->id]) }}"><i class="fas fa-print"></i></a>
                <a class="btn btn-sm btn-outline-light" target="_blank" title="Download PDF"
                   href="{{ route('school.timetable.print', ['section_id' => $selectedSection->id, 'format' => 'pdf']) }}"><i class="fas fa-file-pdf"></i></a>
                <a class="btn btn-sm btn-outline-light" target="_blank" title="School-wide master grid"
                   href="{{ route('school.timetable.master') }}"><i class="fas fa-th"></i></a>
            </div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-bordered text-center w-100 mb-0">
                <thead>
                    <tr>
                        <th>Time / Period</th>
                        @foreach($days as $day)<th>{{ $day }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    {{-- REFINED: The table rows are now built dynamically from the database --}}
                    @forelse($timeSlots as $slot)
                    @if($slot->type === 'break')
                    {{-- Breaks (recess / lunch) are not assignable: render a single spanning row. --}}
                    <tr class="bg-light">
                        <td>
                            <strong>{{ $slot->name }}</strong><br>
                            <small>{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</small>
                        </td>
                        <td colspan="{{ count($days) }}" class="text-center text-muted align-middle">
                            <i class="fas fa-mug-hot mr-1"></i>{{ $slot->name }}
                        </td>
                    </tr>
                    @else
                    <tr>
                        <td>
                            <strong>{{ $slot->name }}</strong><br>
                            <small>{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</small>
                        </td>
                        @foreach($days as $day)
                        @php
                            $base = "timetable[$day][{$slot->id}]";
                            $entries = $timetable->get($day . '-' . $slot->id) ?? collect();
                            $electiveEntries = $entries->whereNotNull('elective_group_name');
                            $isElective = $electiveEntries->isNotEmpty();
                            $regularEntry = $isElective ? null : $entries->first();
                            $selectedGroup = $isElective ? $electiveEntries->first()->elective_group_name : null;
                            $electiveBySubject = $entries->keyBy('subject_id');
                        @endphp
                        <td class="tt-cell" data-day="{{ $day }}" data-slot="{{ $slot->id }}" style="min-width: 190px;">
                            <select name="{{ $base }}[mode]" class="form-control form-control-sm mb-1 tt-mode">
                                <option value="regular" {{ !$isElective ? 'selected' : '' }}>Regular</option>
                                <option value="elective" {{ $isElective ? 'selected' : '' }} {{ $electiveGroups->isEmpty() ? 'disabled' : '' }}>Elective block</option>
                            </select>

                            {{-- Regular subject --}}
                            <div class="tt-regular" style="{{ $isElective ? 'display:none;' : '' }}">
                                <select name="{{ $base }}[subject_id]" class="form-control form-control-sm mb-1 tt-select2 tt-subject">
                                    <option value="">-- Select @term('subject') --</option>
                                    @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" {{ optional($regularEntry)->subject_id == $subject->id ? 'selected' : '' }}>
                                        {{ $subject->name }} {{ $subject->subject_code ? '(' . $subject->subject_code . ')' : '' }}
                                    </option>
                                    @endforeach
                                </select>
                                <select name="{{ $base }}[staff_id]" class="form-control form-control-sm mb-1 tt-select2 tt-teacher">
                                    <option value="">-- Select Teacher --</option>
                                    @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" {{ optional($regularEntry)->staff_id == $teacher->id ? 'selected' : '' }}>{{ $teacher->user->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="{{ $base }}[room_number]" class="form-control form-control-sm tt-room" placeholder="Room (optional)" value="{{ optional($regularEntry)->room_number }}">
                            </div>

                            {{-- Elective block: parallel subjects in this period --}}
                            @if($electiveGroups->isNotEmpty())
                            <div class="tt-elective" style="{{ $isElective ? '' : 'display:none;' }}">
                                <select name="{{ $base }}[elective_group]" class="form-control form-control-sm mb-1 tt-group">
                                    <option value="">-- Select Elective Group --</option>
                                    @foreach($electiveGroups as $groupName => $groupSubjects)
                                    <option value="{{ $groupName }}" {{ $selectedGroup === (string) $groupName ? 'selected' : '' }}>{{ $groupName ?: 'Ungrouped' }}</option>
                                    @endforeach
                                </select>
                                @foreach($electiveGroups as $groupName => $groupSubjects)
                                <div class="tt-elective-subjects" data-group="{{ $groupName }}" style="{{ $selectedGroup === (string) $groupName ? '' : 'display:none;' }}">
                                    @foreach($groupSubjects as $es)
                                    @php
                                        $eEntry = $electiveBySubject->get($es->id);
                                        $defaultStaff = $eEntry->staff_id ?? ($sectionSubjectStaff[$es->id][0] ?? null);
                                    @endphp
                                    <div class="border rounded p-1 mb-1 text-left">
                                        <div class="custom-control custom-checkbox mb-1">
                                            <input type="checkbox" class="custom-control-input" id="el-{{ $day }}-{{ $slot->id }}-{{ $es->id }}"
                                                   name="{{ $base }}[electives][{{ $es->id }}][enabled]" value="1" {{ $eEntry ? 'checked' : '' }}>
                                            <label class="custom-control-label small font-weight-bold" for="el-{{ $day }}-{{ $slot->id }}-{{ $es->id }}">{{ $es->name }}</label>
                                        </div>
                                        <select name="{{ $base }}[electives][{{ $es->id }}][staff_id]" class="form-control form-control-sm mb-1 tt-select2 tt-teacher">
                                            <option value="">-- Teacher --</option>
                                            @foreach($teachers as $teacher)
                                            <option value="{{ $teacher->id }}" {{ $defaultStaff == $teacher->id ? 'selected' : '' }}>{{ $teacher->user->name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="{{ $base }}[electives][{{ $es->id }}][room_number]" class="form-control form-control-sm tt-room" placeholder="Room" value="{{ $eEntry->room_number ?? '' }}">
                                    </div>
                                    @endforeach
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="{{ count($days) + 1 }}" class="text-center">Please define time slots/periods first in the "Manage Periods" section.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">Save Timetable</button>
        </div>
    </div>
</form>
@endif
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Dynamic section loader JS remains the same and is still correct
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            if (classId) {
                var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.getJSON(url, function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') to Load --</option>');
                    $.each(data, function(key, value) {
                        let isSelected = value.id == '{{ optional($selectedSection)->id }}' ? 'selected' : '';
                        sectionSelect.append(`<option value="${value.id}" ${isSelected}>${value.name}</option>`);
                    });
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
            }
        });
        if ($('#class_id').val()) {
            $('#class_id').trigger('change');
        }

        // Toggle a cell between a regular subject and an elective block.
        $(document).on('change', '.tt-mode', function() {
            var cell = $(this).closest('.tt-cell');
            if ($(this).val() === 'elective') {
                cell.find('.tt-regular').hide();
                cell.find('.tt-elective').show();
            } else {
                cell.find('.tt-elective').hide();
                cell.find('.tt-regular').show();
            }
        });

        // Show only the chosen elective group's subjects within a cell.
        $(document).on('change', '.tt-group', function() {
            var cell = $(this).closest('.tt-cell');
            var group = $(this).val();
            cell.find('.tt-elective-subjects').each(function() {
                $(this).toggle(String($(this).data('group')) === String(group));
            });
        });

        // ===== Phase 3: searchable selects, auto-fill, live conflicts, bulk actions =====
        var SUBJECT_STAFF = @json($sectionSubjectStaff);
        var CHECK_URL = "{{ route('school.timetable.check-conflict') }}";
        var SECTION_ID = "{{ $selectedSection->id ?? '' }}";
        var CSRF = "{{ csrf_token() }}";

        // Turn the subject/teacher dropdowns into searchable Select2 controls.
        $('.tt-select2').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({ width: '100%', dropdownAutoWidth: true });
            }
        });

        // Auto-fill the teacher of record when a regular subject is chosen (only if empty).
        $(document).on('change', '.tt-subject', function() {
            var teacher = $(this).closest('.tt-cell').find('.tt-regular .tt-teacher');
            var subjectId = $(this).val();
            if (subjectId && SUBJECT_STAFF[subjectId] && SUBJECT_STAFF[subjectId].length && !teacher.val()) {
                teacher.val(String(SUBJECT_STAFF[subjectId][0])).trigger('change');
            }
        });

        // Live conflict checks against other sections (overlapping time).
        function showConflict($control, message) {
            var $anchor = $control.next('.select2-container').length ? $control.next('.select2-container') : $control;
            var $msg = $anchor.next('.conflict-msg');
            if (!$msg.length) { $msg = $('<small class="conflict-msg text-danger d-block"></small>'); $anchor.after($msg); }
            if (message) { $control.addClass('is-invalid'); $msg.text(message); }
            else { $control.removeClass('is-invalid'); $msg.text(''); }
        }
        function checkControl($control, payload) {
            var cell = $control.closest('.tt-cell');
            $.post(CHECK_URL, $.extend({ _token: CSRF, section_id: SECTION_ID, day: cell.data('day'), time_slot_id: cell.data('slot') }, payload))
                .done(function(res) {
                    if (payload.staff_id) showConflict($control, res.teacher ? ('Teacher busy in ' + res.teacher) : null);
                    else if (payload.room_number) showConflict($control, res.room ? ('Room booked by ' + res.room) : null);
                });
        }
        $(document).on('change', '.tt-teacher', function() {
            var v = $(this).val();
            if (v) { checkControl($(this), { staff_id: v }); } else { showConflict($(this), null); }
        });
        var roomTimer;
        $(document).on('input change', '.tt-room', function() {
            var $el = $(this);
            clearTimeout(roomTimer);
            roomTimer = setTimeout(function() {
                var v = $el.val().trim();
                if (v) { checkControl($el, { room_number: v }); } else { showConflict($el, null); }
            }, 400);
        });

        // Bulk: copy one day's column to every other day.
        $('#copy-day-btn').on('click', function() {
            var src = $('#copy-source-day').val();
            if (!src) { alert('Pick a day to copy from first.'); return; }
            $('.tt-cell[data-day="' + src + '"]').each(function() {
                var $srcCell = $(this);
                var slot = $srcCell.data('slot');
                var vals = {};
                $srcCell.find('select, input').each(function() {
                    var key = this.name.replace('[' + src + ']', '[*]');
                    vals[key] = (this.type === 'checkbox') ? this.checked : $(this).val();
                });
                $('.tt-cell[data-slot="' + slot + '"]').not($srcCell).each(function() {
                    var tgtDay = $(this).data('day');
                    $(this).find('select, input').each(function() {
                        var key = this.name.replace('[' + tgtDay + ']', '[*]');
                        if (Object.prototype.hasOwnProperty.call(vals, key)) {
                            if (this.type === 'checkbox') { this.checked = vals[key]; }
                            else { $(this).val(vals[key]).trigger('change'); }
                        }
                    });
                });
            });
            alert('Copied ' + src + ' to all other days. Review and click Save Timetable.');
        });

        // Bulk: clear the whole grid (still needs Save to persist).
        $('#clear-all-btn').on('click', function() {
            if (!confirm('Clear every period in this grid? You still need to click Save Timetable to persist.')) { return; }
            $('.tt-cell').each(function() {
                var $c = $(this);
                $c.find('.tt-mode').val('regular').trigger('change');
                $c.find('select').not('.tt-mode').val('').trigger('change');
                $c.find('input[type=checkbox]').prop('checked', false);
                $c.find('input[type=text]').val('');
                $c.find('.is-invalid').removeClass('is-invalid');
                $c.find('.conflict-msg').text('');
            });
        });
    });
</script>
@stop