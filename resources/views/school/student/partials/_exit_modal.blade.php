{{--
    Hold vs Exit — the one modal both entry points use.

    These used to be the same action, hardcoded to `inactive`, which meant a
    student who had genuinely left stayed enrolled in their class, on the roster
    and counted against the plan limit. Temporary hold is the default so the
    existing habit still does the existing (safe) thing; leaving for good is now
    something you have to deliberately choose.

    CSS is inlined, NOT @push('css'): in this AdminLTE layout @stack('css') sits
    in <head> and is captured before the body renders, so a push from a
    body-included partial silently vanishes. @push('js') is fine — that stack is
    captured after the body.

    @see docs/student-exit-tc-plan.md
--}}
<style>
    .ex-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media (max-width: 640px) { .ex-choice { grid-template-columns: 1fr; } }
    .ex-opt { display: block; margin: 0; cursor: pointer; border: 2px solid #dee2e6; border-radius: 8px; padding: 12px 14px; transition: border-color .15s, background .15s; }
    .ex-opt:hover { border-color: #adb5bd; }
    .ex-opt input { position: absolute; opacity: 0; }
    .ex-opt.is-picked { border-color: #ffc107; background: #fffdf5; }
    .ex-opt-title { display: block; font-weight: 700; margin-bottom: 4px; }
    .ex-opt-desc { display: block; font-size: 12px; color: #6c757d; line-height: 1.45; }
</style>

<div class="modal fade" id="disableStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-slash mr-1"></i> Remove Student from Active Roll</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <form method="POST" id="disable-student-form"> @csrf
                <div class="modal-body">

                    <div class="ex-choice">
                        <label class="ex-opt is-picked">
                            <input type="radio" name="mode" value="hold" checked>
                            <span class="ex-opt-body">
                                <span class="ex-opt-title"><i class="fas fa-pause-circle mr-1"></i> Temporary hold</span>
                                <span class="ex-opt-desc">
                                    Expected back. Keeps their @term('class') enrolment, so re-enabling puts
                                    them straight back where they were.
                                </span>
                            </span>
                        </label>

                        @can('student.exit.manage')
                        <label class="ex-opt">
                            <input type="radio" name="mode" value="exit">
                            <span class="ex-opt-body">
                                <span class="ex-opt-title"><i class="fas fa-sign-out-alt mr-1"></i> Permanent exit</span>
                                <span class="ex-opt-desc">
                                    They have left the school. Closes the enrolment, removes them from the
                                    roster and frees a student seat on your plan.
                                </span>
                            </span>
                        </label>
                        @endcan
                    </div>

                    {{-- Exit-only fields --}}
                    <div id="ex-fields" style="display:none;">
                        <hr>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Reason for leaving <span class="text-danger">*</span></label>
                                <select name="exit_type" class="form-control" id="ex-type">
                                    <option value="">— Select —</option>
                                    @foreach(\App\Models\Student::EXIT_TYPES as $key => $meta)
                                        <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted" id="ex-type-hint">&nbsp;</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Last day on roll <span class="text-danger">*</span></label>
                                <input type="date" name="leaving_date" class="form-control"
                                       max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}">
                                <small class="form-text text-muted">The date that goes on the certificate — not today's date, if they left earlier.</small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>TC / Certificate number <span class="text-muted">(optional)</span></label>
                                <input type="text" name="tc_number" class="form-control" maxlength="40"
                                       placeholder="Type it exactly as printed">
                                <small class="form-text text-muted">Leave blank if no certificate was issued.</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Certificate issued on <span class="text-muted">(optional)</span></label>
                                <input type="date" name="tc_issued_on" class="form-control">
                            </div>
                        </div>

                        <div class="alert alert-warning mb-0 py-2">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            Attendance, fees and exam records are <strong>kept</strong> — the student stays on the
                            register for reports and certificate reprints. Only the active roll changes.
                        </div>
                    </div>

                    <div class="form-group mt-3 mb-0">
                        <label>Note <span class="text-muted">(optional)</span></label>
                        <textarea name="reason_for_leaving" class="form-control" rows="2"
                                  placeholder="Anything the office should know"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" id="ex-submit">Put on hold</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
<script>
$(function () {
    // Which student the form acts on — set when a row button opens the modal.
    $(document).on('click', '.disable-btn', function () {
        var url = '{{ url('school/students') }}/' + $(this).data('student-id') + '/update-status';
        $('#disable-student-form').attr('action', url);
    });

    var HINTS = @json(collect(\App\Models\Student::EXIT_TYPES)->map(fn ($m) => $m['status'] === \App\Models\Student::STATUS_PASSED_OUT
        ? 'Recorded as a graduate of the final class.'
        : 'Recorded as having left the school.'));

    function sync() {
        var isExit = $('input[name=mode]:checked').val() === 'exit';

        $('.ex-opt').removeClass('is-picked');
        $('input[name=mode]:checked').closest('.ex-opt').addClass('is-picked');

        $('#ex-fields').toggle(isExit);
        $('#ex-submit')
            .toggleClass('btn-warning', !isExit)
            .toggleClass('btn-danger', isExit)
            .text(isExit ? 'Record exit' : 'Put on hold');

        // Require the exit fields only while they are visible, so a hidden empty
        // date can never block a plain hold.
        $('#ex-type, input[name=leaving_date]').prop('required', isExit);
    }

    $(document).on('change', 'input[name=mode]', sync);
    $(document).on('change', '#ex-type', function () {
        $('#ex-type-hint').text(HINTS[$(this).val()] || ' ');
    });

    // Reset to the safe default every time the modal opens.
    $('#disableStudentModal').on('show.bs.modal', function () {
        $('#disable-student-form')[0].reset();
        $('input[name=mode][value=hold]').prop('checked', true);
        $('#ex-type-hint').html('&nbsp;');
        sync();
    });

    sync();
});
</script>
@endpush
