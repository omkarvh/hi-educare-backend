{{--
    Quick Admit — the admission form collapsed to the decisions a registrar
    actually has to make. Needs $lead, $conversion, $admissionPayload, $readiness.

    It posts to the SAME convert route as the review form, carrying the mapped
    application values as hidden inputs, so StoreStudentRequest validates it
    identically. There is no second creation path and no second rule set: this is
    the review form with everything already answered folded out of sight.
--}}
<div class="modal fade" id="quickAdmitModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('school.leads.convert', $lead->id) }}" method="POST">
                @csrf

                {{-- Everything already captured on the application/lead. --}}
                @foreach($admissionPayload as $field => $value)
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endforeach
                <input type="hidden" name="school_class_id" value="{{ $lead->school_class_id }}">
                @unless(array_key_exists('guardian_is', $admissionPayload))
                    <input type="hidden" name="guardian_is" value="father">
                @endunless

                <div class="modal-header" style="background:#4f46e5;color:#fff">
                    <h5 class="modal-title"><i class="fas fa-bolt mr-2"></i> Admit {{ $lead->student_name }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 form-group mb-3">
                            <label class="small text-muted mb-1">Admission no. <span class="text-danger">*</span></label>
                            <input type="text" name="admission_no" class="form-control form-control-sm" value="{{ $conversion['prefill']['admission_no'] ?? '' }}" required>
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="small text-muted mb-1">Roll no. <span class="text-danger">*</span></label>
                            <input type="text" name="roll_no" class="form-control form-control-sm" value="{{ $conversion['prefill']['roll_no'] ?? '' }}" required>
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="small text-muted mb-1">@term('section') <span class="text-danger">*</span></label>
                            <select name="section_id" class="form-control form-control-sm" required>
                                <option value="">Select @term('section')</option>
                                @foreach($conversion['sections'] as $section)
                                    <option value="{{ $section->id }}" {{ (int) ($conversion['section_id'] ?? 0) === (int) $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- The parent decision is never made silently: linking shares a
                         login and would put this child inside the other family. --}}
                    @if($conversion['sibling'])
                        <div class="p-3 rounded mb-3" style="background:#eff6ff;border:1px solid #bfdbfe">
                            <div style="font-size:.84rem;font-weight:600;color:#1e40af"><i class="fas fa-users mr-1"></i> A parent account already exists for this mobile number</div>
                            <div class="text-muted mt-1" style="font-size:.8rem">{{ $conversion['sibling']['parent']->name }} ({{ $conversion['sibling']['parent']->email }})@if(!empty($conversion['sibling']['children'])) — parent of {{ implode(', ', $conversion['sibling']['children']) }}@endif</div>
                            <div class="mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="parent_type" id="qa_parent_new" value="new" checked>
                                    <label class="form-check-label" for="qa_parent_new" style="font-size:.83rem">Create a new parent login (different family)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="parent_type" id="qa_parent_existing" value="existing">
                                    <label class="form-check-label" for="qa_parent_existing" style="font-size:.83rem">Link to {{ $conversion['sibling']['parent']->name }} (sibling — one login for the family)</label>
                                </div>
                                <input type="hidden" name="existing_parent_id" value="{{ $conversion['sibling']['parent']->id }}">
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="parent_type" value="new">
                    @endif

                    <div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.83rem">
                        <div style="font-weight:700;color:#0f172a;margin-bottom:6px">This will create</div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Student</span><strong>{{ trim(($admissionPayload['first_name'] ?? '') . ' ' . ($admissionPayload['last_name'] ?? '')) ?: $lead->student_name }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">@term('class')</span><strong>{{ optional($lead->schoolClass)->name ?? '—' }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Date of birth</span><strong>{{ $admissionPayload['date_of_birth'] ?? '—' }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Parent</span><strong>{{ $admissionPayload['father_name'] ?? '—' }} · {{ $admissionPayload['father_phone'] ?? '—' }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Session</span><strong>{{ optional($lead->academicSession)->name ?? 'Current' }}</strong></div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Carried over</span>
                            <strong>
                                {{ $conversion['documents']['verified'] }} document(s){{ $conversion['carries_photo'] ? ' + photo' : '' }}
                                @if($conversion['documents']['pending'])<span style="color:#b45309"> · {{ $conversion['documents']['pending'] }} unverified left behind</span>@endif
                            </strong>
                        </div>
                    </div>

                    <p class="text-muted mt-2 mb-0" style="font-size:.75rem">
                        Fees, house, bank details and anything else can be edited on the student record afterwards.
                        <a href="{{ route('school.leads.convert.review', $lead->id) }}">Open the full admission form instead</a>.
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-user-plus mr-1"></i> Admit student</button>
                </div>
            </form>
        </div>
    </div>
</div>
