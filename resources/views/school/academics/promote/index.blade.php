@extends('adminlte::page')
@section('title', 'Promote Students')

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'promote'])

<div class="row">
    {{-- Main Content --}}
    <div class="col-lg-8">
        @include('school.partials._alerts')

        {{-- Step 1: Select Source Class --}}
        <div class="tpl-card no-hover tpl-form mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-search"></i> Step 1 — Select @term('class') to promote from</h5>
            </div>
            <form method="GET" action="{{ route('school.promote-students.index') }}">
                <div class="tpl-card-body">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <div class="form-group mb-3 mb-md-0">
                                <label>Current @term('class') <span class="text-danger">*</span></label>
                                <select name="class_id" id="class_id" class="form-control" required>
                                    <option value="">-- Select @term('class') --</option>
                                    @foreach($classes as $class)
                                    <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group mb-3 mb-md-0">
                                <label>Current @term('section') <span class="text-danger">*</span></label>
                                <select name="section_id" id="section_id" class="form-control" required>
                                    <option value="">-- Select @term('class') First --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-search mr-1"></i> Find</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- Step 2: Promotion Form --}}
        @if($students->count() > 0)
        <form action="{{ route('school.promote-students.store') }}" method="POST" id="promote-form">
            @csrf
            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-arrow-circle-up"></i> Step 2 — Choose destination &amp; promote</h5>
                    <span class="tpl-chip is-indigo">{{ $students->count() }} student(s) found</span>
                </div>
                <div class="tpl-card-body">
                    {{-- Destination Selectors --}}
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label><i class="fas fa-calendar-alt text-muted mr-1"></i> Promote to Session <span class="text-danger">*</span></label>
                            <select name="promote_to_session_id" class="form-control" required id="promote_to_session_id">
                                <option value="">-- Select Session --</option>
                                @forelse($sessions as $session)
                                <option value="{{ $session->id }}">{{ $session->name }}</option>
                                @empty
                                <option value="" disabled>No other sessions available</option>
                                @endforelse
                            </select>
                            @if($sessions->isEmpty())
                            <small class="text-danger"><i class="fas fa-exclamation-circle"></i> You need to <a href="{{ route('school.academic-sessions.create') }}">create a new Academic Session</a> first!</small>
                            @endif
                        </div>
                        <div class="form-group col-md-4">
                            <label><i class="fas fa-chalkboard text-muted mr-1"></i> Promote to @term('class') <span class="text-danger">*</span></label>
                            <select name="promote_to_class_id" id="promote_to_class_id" class="form-control" required>
                                <option value="">-- Select @term('class') --</option>
                                @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4 mb-0">
                            <label><i class="fas fa-users text-muted mr-1"></i> Promote to @term('section') <span class="text-danger">*</span></label>
                            <select name="promote_to_section_id" id="promote_to_section_id" class="form-control" required>
                                <option value="">-- Select @term('class') First --</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Student Table --}}
                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="check-all" checked></th>
                                <th>Adm No</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Parent Name</th>
                                <th style="width: 90px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($students as $student)
                            @php
                                $alreadyPromoted = $student->sessions
                                    ->where('status', 'promoted')
                                    ->where('academic_session_id', $currentSession->id ?? 0)
                                    ->isNotEmpty();
                            @endphp
                            <tr class="{{ $alreadyPromoted ? 'text-muted' : '' }}">
                                <td>
                                    @if($alreadyPromoted)
                                        <i class="fas fa-check-circle text-success" title="Already promoted"></i>
                                    @else
                                        <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-check" checked>
                                    @endif
                                </td>
                                <td>{{ $student->admission_no }}</td>
                                <td><strong>{{ $student->first_name }} {{ $student->last_name }}</strong></td>
                                <td>{{ $student->roll_no }}</td>
                                <td>{{ $student->parent_name }}</td>
                                <td>
                                    @if($alreadyPromoted)
                                        <span class="tpl-chip is-green"><i class="fas fa-check"></i> Promoted</span>
                                    @else
                                        <span class="tpl-chip is-amber">Active</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="tpl-card-foot justify-content-between">
                    <span class="text-muted" id="selected-count">Loading...</span>
                    <button type="button" class="btn tpl-btn-primary" id="promote-btn" {{ $sessions->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-arrow-up mr-1"></i> Promote Selected Students
                    </button>
                </div>
            </div>
        </form>

        {{-- Confirmation Modal --}}
        <div class="modal fade" id="confirmPromoteModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header tpl-modal-head">
                        <h5 class="modal-title"><i class="fas fa-exclamation-circle mr-1"></i> Confirm Promotion</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <div class="tpl-ico is-green mx-auto" style="width:52px;height:52px;font-size:22px;"><i class="fas fa-arrow-circle-up"></i></div>
                        </div>
                        <p>You are about to promote <strong id="confirm-count">0</strong> student(s):</p>
                        <table class="table tpl-table mb-3">
                            <tr><th style="width:40%;">From Session</th><td>{{ $currentSession->name ?? 'N/A' }}</td></tr>
                            <tr><th>To Session</th><td id="confirm-session">—</td></tr>
                            <tr><th>To @term('class')</th><td id="confirm-class">—</td></tr>
                            <tr><th>To @term('section')</th><td id="confirm-section">—</td></tr>
                        </table>
                        <div class="tpl-banner is-warning mb-0">
                            <strong><i class="fas fa-info-circle mr-1"></i> What happens:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Current session enrollment is marked as <strong>"promoted"</strong></li>
                                <li>New enrollment is created in the destination session/class</li>
                                <li>All existing data (attendance, fees, exams) remains <strong>untouched</strong></li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn tpl-btn-primary" id="confirm-promote-btn">
                            <i class="fas fa-check mr-1"></i> Yes, Promote Now
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @elseif(request()->filled('class_id'))
            <div class="tpl-banner is-warning">
                <i class="fas fa-info-circle mr-1"></i> No <strong>active</strong> students found in the selected @term('class', lower: true)/@term('section', lower: true) for the current academic session. Students who have already been promoted will not appear here.
            </div>
        @endif
    </div>

    {{-- Sidebar Guide --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover sticky-top" style="top: 20px;">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-book-open"></i></div> Promotion guide</div>
                <ul class="tpl-tips">
                    <li><strong>1. Pre-requisite</strong> — create the <strong>next Academic Session</strong> before promoting (<a href="{{ route('school.academic-sessions.create') }}">Sessions → Add New</a>).</li>
                    <li><strong>2. Select source</strong> — pick the current @term('class', lower: true) &amp; @term('section', lower: true) to load eligible students.</li>
                    <li><strong>3. Choose destination</strong> — select the target session, @term('class', lower: true) and @term('section', lower: true). All checked students move there.</li>
                    <li><strong>4. Review &amp; confirm</strong> — uncheck anyone who should <strong>not</strong> be promoted (failing or leaving), then confirm.</li>
                </ul>
            </div>
        </div>

        {{-- Safety Information — Collapsible --}}
        <div class="tpl-card no-hover mt-3">
            <div class="tpl-card-head" style="cursor:pointer;" data-toggle="collapse" data-target="#safety-body">
                <h5 class="tpl-card-title"><i class="fas fa-shield-alt" style="color: var(--tpl-amber);"></i> Safety Information</h5>
                <i class="fas fa-chevron-down text-muted"></i>
            </div>
            <div class="collapse show" id="safety-body">
                <div class="tpl-card-body">
                    <p class="text-muted small mb-2"><i class="fas fa-check-circle text-success"></i> <strong>Promotion is non-destructive.</strong> No attendance, fees, or exam data is deleted or modified.</p>
                    <p class="text-muted small mb-2"><i class="fas fa-undo text-info"></i> <strong>Reversible.</strong> If you promote by mistake, the old session record is preserved. Contact support to restore.</p>
                    <p class="text-muted small mb-2"><i class="fas fa-lock text-danger"></i> <strong>@term('class') editing is locked.</strong> Students' {{ term('class', lower: true) }}/{{ term('section', lower: true) }} can only be changed through this Promotion page or the upcoming Transfer feature.</p>
                    <p class="text-muted small mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> <strong>Don't switch "Current Session"</strong> until all promotions are complete.</p>
                </div>
            </div>
        </div>

        {{-- Fees After Promotion — Collapsible (collapsed by default) --}}
        <div class="tpl-card no-hover mt-3">
            <div class="tpl-card-head" style="cursor:pointer;" data-toggle="collapse" data-target="#fees-body">
                <h5 class="tpl-card-title"><i class="fas fa-rupee-sign" style="color: var(--tpl-green);"></i> Fees After Promotion</h5>
                <i class="fas fa-chevron-down text-muted"></i>
            </div>
            <div class="collapse" id="fees-body">
                <div class="tpl-card-body">
                    <p class="mb-1" style="font-weight:600; color:var(--tpl-text);"><i class="fas fa-check-circle text-success"></i> Don't worry about pending fees!</p>
                    <p class="text-muted small">When a student moves from @term('class') 1 to @term('class') 2, all their <strong>unpaid fees stay on their ledger</strong>. Nothing is lost or hidden. You can continue collecting old dues even after promotion.</p>
                    <ul class="tpl-tips">
                        <li><strong>Collect old fees</strong> — Finance &amp; Fees → Collect Fees, search by name or admission number; all fees (old + new) appear on the ledger.</li>
                        <li><strong>Find all dues</strong> — Finance &amp; Fees → Search Due Fees, use "Full Due (All Time)" to see every pending balance across sessions.</li>
                        <li><strong>Name fee groups by year</strong> — e.g. "Tuition Fees {{ $currentSession->name ?? '2026-2027' }}" so it's clear which year is pending.</li>
                        <li><strong>After promotion</strong> — Finance &amp; Fees → Assign Fees to give new-session fee groups to students in their new @term('class', lower: true).</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Session Status — Collapsible (collapsed by default) --}}
        <div class="tpl-card no-hover mt-3">
            <div class="tpl-card-head" style="cursor:pointer;" data-toggle="collapse" data-target="#session-body">
                <h5 class="tpl-card-title"><i class="fas fa-calendar-check"></i> Session Status</h5>
                <i class="fas fa-chevron-down text-muted"></i>
            </div>
            <div class="collapse" id="session-body">
                <div class="tpl-card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Current Session</td>
                            <td><strong>{{ $currentSession->name ?? 'N/A' }}</strong>
                                @if($currentSession)<span class="tpl-chip is-green ml-1">Active</span>@endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Other Sessions</td>
                            <td>
                                @forelse($sessions as $s)
                                    <span class="tpl-chip is-muted">{{ $s->name }}</span>
                                @empty
                                    <span class="text-danger"><i class="fas fa-exclamation-circle"></i> None — <a href="{{ route('school.academic-sessions.create') }}">Create one</a></span>
                                @endforelse
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tpl-modal-head { background: var(--tpl-grad); color: #fff; border-bottom: 0; }
    .tpl-modal-head .modal-title { font-weight: 600; }
    .tpl-modal-head .close { color: #fff; opacity: .9; text-shadow: none; }
    .modal-content { border: 0; border-radius: var(--tpl-radius); overflow: hidden; }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Dynamic section loader for 'From' filter
    $('#class_id').change(function() {
        var classId = $(this).val();
        var sectionSelect = $('#section_id');
        sectionSelect.empty().append('<option value="">-- Loading... --</option>');
        if (classId) {
            var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
            $.getJSON(url, function(data) {
                sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                $.each(data, function(key, value) {
                    let isSelected = value.id == '{{ request("section_id") }}' ? 'selected' : '';
                    sectionSelect.append(`<option value="${value.id}" ${isSelected}>${value.name}</option>`);
                });
            });
        } else {
            sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
        }
    });
    if ($('#class_id').val()) { $('#class_id').trigger('change'); }

    // Dynamic section loader for 'To' destination
    $('#promote_to_class_id').change(function() {
        var classId = $(this).val();
        var sectionSelect = $('#promote_to_section_id');
        sectionSelect.empty().append('<option value="">-- Loading... --</option>');
        if (classId) {
            var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
            $.getJSON(url, function(data) {
                sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                $.each(data, function(key, value) {
                    sectionSelect.append('<option value="'+ value.id +'">' + value.name + '</option>');
                });
            });
        } else {
            sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
        }
    });

    // Check-all toggle
    $('#check-all').click(function() {
        $('.student-check').prop('checked', this.checked);
        updateSelectedCount();
    });

    $(document).on('change', '.student-check', function() {
        var total = $('.student-check').length;
        var checked = $('.student-check:checked').length;
        $('#check-all').prop('checked', total === checked);
        updateSelectedCount();
    });

    function updateSelectedCount() {
        var count = $('.student-check:checked').length;
        $('#selected-count').text(count + ' selected');
        $('#promote-btn').prop('disabled', count === 0);
    }

    // Initialize count and disable button if needed on page load
    updateSelectedCount();

    // Disable check-all if there are no student-check boxes
    if ($('.student-check').length === 0) {
        $('#check-all').prop('disabled', true);
        $('#check-all').prop('checked', false);
    }

    // Promote button → show confirmation modal
    $('#promote-btn').on('click', function(e) {
        e.preventDefault();
        var count = $('.student-check:checked').length;
        if (count === 0) {
            alert('Please select at least one student to promote.');
            return;
        }

        var sessionText = $('#promote_to_session_id option:selected').text();
        var classText = $('#promote_to_class_id option:selected').text();
        var sectionText = $('#promote_to_section_id option:selected').text();

        if (!$('#promote_to_session_id').val() || !$('#promote_to_class_id').val() || !$('#promote_to_section_id').val()) {
            alert('Please select the destination Session, @term('class'), and @term('section') before promoting.');
            return;
        }

        $('#confirm-count').text(count);
        $('#confirm-session').text(sessionText);
        $('#confirm-class').text(classText);
        $('#confirm-section').text(sectionText);
        $('#confirmPromoteModal').modal('show');
    });

    // Final confirm → submit the form
    $('#confirm-promote-btn').on('click', function() {
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Promoting...');
        $('#promote-form').submit();
    });
});
</script>
@stop
