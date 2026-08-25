@extends('adminlte::page')
@section('title', 'Promote Students')

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'promote'])

@php
    $mode = request('mode') === 'transfer' ? 'transfer' : 'promote';
@endphp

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
        <form action="{{ $mode === 'transfer' ? route('school.transfer-students.store') : route('school.promote-students.store') }}"
              method="POST" id="promote-form"
              data-promote-url="{{ route('school.promote-students.store') }}"
              data-transfer-url="{{ route('school.transfer-students.store') }}"
              data-preflight-url="{{ route('school.transfer-students.preflight') }}">
            @csrf
            <input type="hidden" name="from_class_id" value="{{ request('class_id') }}">
            <input type="hidden" name="from_section_id" value="{{ request('section_id') }}">
            <input type="hidden" name="roll_strategy" id="roll_strategy" value="reassign">
            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-arrow-circle-up"></i> Step 2 — Choose destination</h5>
                    <span class="tpl-chip is-indigo">{{ $students->count() }} student(s) found</span>
                </div>
                <div class="tpl-card-body">
                    {{-- Mode switch: move to a NEW session (promote) vs move within THIS session (transfer) --}}
                    <div class="tpl-seg mb-3">
                        <button type="button" class="tpl-seg-btn {{ $mode === 'promote' ? 'active' : '' }}" data-mode="promote">
                            <i class="fas fa-arrow-circle-up"></i> Promote to next session
                        </button>
                        <button type="button" class="tpl-seg-btn {{ $mode === 'transfer' ? 'active' : '' }}" data-mode="transfer">
                            <i class="fas fa-exchange-alt"></i> Transfer within {{ $currentSession->name ?? 'this session' }}
                        </button>
                    </div>

                    {{-- Destination Selectors — Promote (cross-session) --}}
                    <div class="dest-panel" id="dest-promote" style="{{ $mode === 'promote' ? '' : 'display:none;' }}">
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

                    {{-- Destination Selectors — Transfer (same session) --}}
                    <div class="dest-panel" id="dest-transfer" style="{{ $mode === 'transfer' ? '' : 'display:none;' }}">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-chalkboard text-muted mr-1"></i> Move to @term('class') <span class="text-danger">*</span></label>
                                <select name="transfer_to_class_id" id="transfer_to_class_id" class="form-control" required>
                                    <option value="">-- Select @term('class') --</option>
                                    @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-users text-muted mr-1"></i> Move to @term('section') <span class="text-danger">*</span></label>
                                <select name="transfer_to_section_id" id="transfer_to_section_id" class="form-control" required>
                                    <option value="">-- Select @term('class') First --</option>
                                </select>
                            </div>
                        </div>
                        <div class="tpl-banner mb-0">
                            <i class="fas fa-info-circle"></i> Students stay in <strong>{{ $currentSession->name ?? 'the current session' }}</strong>. Their enrolment is edited in place — the year is <strong>not</strong> closed and nobody is marked "promoted", so there is no need to switch the current session and come back.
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
                    <button type="button" class="btn tpl-btn-primary" id="promote-btn"
                            {{ $mode === 'promote' && $sessions->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-arrow-up mr-1" id="submit-icon"></i> <span id="submit-label">{{ $mode === 'transfer' ? 'Transfer Selected Students' : 'Promote Selected Students' }}</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Confirmation Modal --}}
        <div class="modal fade" id="confirmPromoteModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header tpl-modal-head">
                        <h5 class="modal-title"><i class="fas fa-exclamation-circle mr-1"></i> <span id="confirm-title">Confirm Promotion</span></h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <div class="tpl-ico is-green mx-auto" style="width:52px;height:52px;font-size:22px;"><i class="fas fa-arrow-circle-up" id="confirm-icon"></i></div>
                        </div>
                        <p>You are about to <span id="confirm-verb">promote</span> <strong id="confirm-count">0</strong> student(s):</p>
                        <table class="table tpl-table mb-3">
                            <tr><th style="width:40%;" id="confirm-from-label">From Session</th><td>{{ $currentSession->name ?? 'N/A' }}</td></tr>
                            <tr id="row-to-session"><th>To Session</th><td id="confirm-session">—</td></tr>
                            <tr><th>To @term('class')</th><td id="confirm-class">—</td></tr>
                            <tr><th>To @term('section')</th><td id="confirm-section">—</td></tr>
                        </table>

                        {{-- Roll-number collisions — transfer mode only, and only when there are any --}}
                        <div class="tpl-banner is-warning mb-3" id="collision-panel" style="display:none;">
                            <strong><i class="fas fa-exclamation-triangle mr-1"></i> Duplicate roll numbers in the destination @term('section', lower: true)</strong>
                            <p class="mb-1 mt-1">Roll numbers belong to the student, not the @term('section', lower: true) — these already exist there:</p>
                            <ul class="mb-2 mt-0" id="collision-list"></ul>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="roll_choice" id="roll-reassign" value="reassign" checked>
                                <label class="form-check-label" for="roll-reassign">Give them the next free roll numbers in the destination @term('section', lower: true)</label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="roll_choice" id="roll-keep" value="keep">
                                <label class="form-check-label" for="roll-keep">Keep their current roll numbers (duplicates will exist)</label>
                            </div>
                        </div>

                        <div class="tpl-banner is-warning mb-0" id="what-promote">
                            <strong><i class="fas fa-info-circle mr-1"></i> What happens:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Current session enrollment is marked as <strong>"promoted"</strong></li>
                                <li>New enrollment is created in the destination session/class</li>
                                <li>All existing data (attendance, fees, exams) remains <strong>untouched</strong></li>
                            </ul>
                        </div>

                        <div class="tpl-banner is-warning mb-0" id="what-transfer" style="display:none;">
                            <strong><i class="fas fa-info-circle mr-1"></i> What happens:</strong>
                            <ul class="mb-0 mt-1">
                                <li>The existing enrollment is <strong>edited in place</strong> — the session does not change and nobody is marked "promoted"</li>
                                <li>Attendance already recorded stays filed under the <strong>old</strong> @term('class', lower: true)/@term('section', lower: true) — that is the historical record, so @term('section', lower: true)-wise reports will show them there for past dates</li>
                                <li>If the @term('class', lower: true) changes, fee groups tied to the new @term('class', lower: true) are <strong>not</strong> assigned automatically — do that under Finance &amp; Fees → Assign Fees</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn tpl-btn-primary" id="confirm-promote-btn">
                            <i class="fas fa-check mr-1"></i> <span id="confirm-btn-label">Yes, Promote Now</span>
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
                    <li><strong>1. Pick the right mode</strong> — <em>Promote</em> moves students into the <strong>next</strong> session (end of year). <em>Transfer</em> moves them to another @term('class', lower: true)/@term('section', lower: true) <strong>inside the session you are already in</strong> (mid-year section change), with no session switching.</li>
                    <li><strong>2. Pre-requisite (promote only)</strong> — create the <strong>next Academic Session</strong> first (<a href="{{ route('school.academic-sessions.create') }}">Sessions → Add New</a>). Transfer needs nothing.</li>
                    <li><strong>3. Select source</strong> — pick the current @term('class', lower: true) &amp; @term('section', lower: true) to load eligible students.</li>
                    <li><strong>4. Choose destination</strong> — select the target @term('class', lower: true) and @term('section', lower: true) (plus the session, when promoting). All checked students move there.</li>
                    <li><strong>5. Review &amp; confirm</strong> — uncheck anyone who should <strong>not</strong> move, then confirm.</li>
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
                    <p class="text-muted small mb-2"><i class="fas fa-lock text-danger"></i> <strong>@term('class') editing is locked.</strong> Students' {{ term('class', lower: true) }}/{{ term('section', lower: true) }} can only be changed here — <strong>Promote</strong> for the next session, <strong>Transfer</strong> for a move inside the current one.</p>
                    <p class="text-muted small mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> <strong>Don't switch "Current Session"</strong> until all promotions are complete. A <strong>Transfer</strong> never needs a session switch.</p>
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
    /* Segmented control for the promote / transfer mode switch */
    .tpl-seg { display: inline-flex; flex-wrap: wrap; gap: 4px; padding: 4px; border-radius: var(--tpl-radius); background: var(--tpl-divider); }
    .tpl-seg-btn {
        border: 0; background: transparent; color: var(--tpl-text-3);
        font-size: 13.5px; font-weight: 600; padding: 7px 14px;
        border-radius: calc(var(--tpl-radius) - 4px); cursor: pointer; transition: all .15s ease;
    }
    .tpl-seg-btn i { margin-right: 6px; }
    .tpl-seg-btn:hover { color: var(--tpl-text); }
    .tpl-seg-btn.active { background: #fff; color: var(--tpl-primary); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
    #collision-list { padding-left: 20px; }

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

    // Dynamic section loader for both destination pickers (promote + transfer)
    function bindDestinationSectionLoader(classSelector, sectionSelector) {
        $(classSelector).change(function() {
            var classId = $(this).val();
            var sectionSelect = $(sectionSelector);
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
    }
    bindDestinationSectionLoader('#promote_to_class_id', '#promote_to_section_id');
    bindDestinationSectionLoader('#transfer_to_class_id', '#transfer_to_section_id');

    // ── Mode switch: promote (new session) vs transfer (this session) ──────────
    var form = $('#promote-form');
    var currentMode = '{{ $mode }}';
    var noOtherSessions = {{ $sessions->isEmpty() ? 'true' : 'false' }};

    function applyMode(mode) {
        currentMode = mode;
        var isTransfer = mode === 'transfer';

        $('.tpl-seg-btn').removeClass('active').filter('[data-mode="' + mode + '"]').addClass('active');
        $('#dest-promote').toggle(!isTransfer);
        $('#dest-transfer').toggle(isTransfer);

        // A hidden `required` select blocks submission, so park the inactive
        // panel's fields entirely — disabled fields are not posted either.
        $('#dest-promote select').prop('disabled', isTransfer);
        $('#dest-transfer select').prop('disabled', !isTransfer);

        form.attr('action', isTransfer ? form.data('transfer-url') : form.data('promote-url'));
        $('#submit-label').text(isTransfer ? 'Transfer Selected Students' : 'Promote Selected Students');
        $('#submit-icon').attr('class', isTransfer ? 'fas fa-exchange-alt mr-1' : 'fas fa-arrow-up mr-1');

        // Transfer needs no second session, so the "no other sessions" lock
        // must not apply to it.
        updateSelectedCount();
    }

    $('.tpl-seg-btn').on('click', function() {
        applyMode($(this).data('mode'));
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
        $('#promote-btn').prop('disabled', count === 0 || (currentMode === 'promote' && noOtherSessions));
    }

    // Initialize mode (which also initialises the count) on page load
    applyMode(currentMode);

    // Disable check-all if there are no student-check boxes
    if ($('.student-check').length === 0) {
        $('#check-all').prop('disabled', true);
        $('#check-all').prop('checked', false);
    }

    // Submit button → show confirmation modal (transfer runs a preflight first)
    $('#promote-btn').on('click', function(e) {
        e.preventDefault();
        var count = $('.student-check:checked').length;
        if (count === 0) {
            alert('Please select at least one student.');
            return;
        }

        if (currentMode === 'transfer') {
            prepareTransferConfirm(count);
        } else {
            preparePromoteConfirm(count);
        }
    });

    function preparePromoteConfirm(count) {
        if (!$('#promote_to_session_id').val() || !$('#promote_to_class_id').val() || !$('#promote_to_section_id').val()) {
            alert('Please select the destination Session, @term('class'), and @term('section') before promoting.');
            return;
        }

        $('#confirm-title').text('Confirm Promotion');
        $('#confirm-verb').text('promote');
        $('#confirm-icon').attr('class', 'fas fa-arrow-circle-up');
        $('#confirm-from-label').text('From Session');
        $('#confirm-btn-label').text('Yes, Promote Now');
        $('#row-to-session').show();
        $('#what-promote').show();
        $('#what-transfer').hide();
        $('#collision-panel').hide();

        $('#confirm-count').text(count);
        $('#confirm-session').text($('#promote_to_session_id option:selected').text());
        $('#confirm-class').text($('#promote_to_class_id option:selected').text());
        $('#confirm-section').text($('#promote_to_section_id option:selected').text());
        $('#confirmPromoteModal').modal('show');
    }

    function prepareTransferConfirm(count) {
        var classId = $('#transfer_to_class_id').val();
        var sectionId = $('#transfer_to_section_id').val();

        if (!classId || !sectionId) {
            alert('Please select the destination @term('class') and @term('section') before transferring.');
            return;
        }

        $('#confirm-title').text('Confirm Transfer');
        $('#confirm-verb').text('transfer');
        $('#confirm-icon').attr('class', 'fas fa-exchange-alt');
        $('#confirm-from-label').text('Session (unchanged)');
        $('#confirm-btn-label').text('Yes, Transfer Now');
        $('#row-to-session').hide();
        $('#what-promote').hide();
        $('#what-transfer').show();
        $('#collision-panel').hide();

        $('#confirm-count').text(count);
        $('#confirm-class').text($('#transfer_to_class_id option:selected').text());
        $('#confirm-section').text($('#transfer_to_section_id option:selected').text());

        var btn = $('#promote-btn');
        var originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Checking...');

        $.ajax({
            url: form.data('preflight-url'),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                transfer_to_class_id: classId,
                transfer_to_section_id: sectionId,
                student_ids: $('.student-check:checked').map(function() { return this.value; }).get()
            }
        }).done(function(res) {
            if (res.movable === 0) {
                alert('Nothing to transfer — the selected students are already in that @term('class', lower: true)/@term('section', lower: true), or have no active enrolment in this session.');
                return;
            }

            $('#confirm-count').text(res.movable);

            if (res.collisions && res.collisions.length) {
                var list = $('#collision-list').empty();
                $.each(res.collisions, function(i, c) {
                    list.append($('<li>').text(c.name + ' — roll no ' + c.roll_no));
                });
                $('#roll-reassign').prop('checked', true);
                $('#collision-panel').show();
            }

            $('#confirmPromoteModal').modal('show');
        }).fail(function() {
            // The preflight is a convenience, not a gate — let the admin proceed;
            // the server re-checks everything anyway.
            $('#confirmPromoteModal').modal('show');
        }).always(function() {
            btn.prop('disabled', false).html(originalHtml);
            updateSelectedCount();
        });
    }

    // Final confirm → submit the form
    $('#confirm-promote-btn').on('click', function() {
        var isTransfer = currentMode === 'transfer';
        $('#roll_strategy').val($('#collision-panel').is(':visible') ? $('input[name="roll_choice"]:checked').val() : 'keep');
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + (isTransfer ? 'Transferring...' : 'Promoting...'));
        $('#promote-form').submit();
    });
});
</script>
@stop
