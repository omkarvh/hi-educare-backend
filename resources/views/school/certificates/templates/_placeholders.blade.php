@php
    $isCollapsed = $isCollapsed ?? true;
@endphp
{{-- Single collapsible placeholder reference — collapsed by default --}}
<div class="card card-outline card-secondary {{ $isCollapsed ? 'collapsed-card' : '' }}" id="placeholders-card">
    <div class="card-header" data-card-widget="collapse" style="cursor: pointer;">
        <h3 class="card-title"><i class="fas fa-code mr-1"></i> Available Placeholders <span class="text-muted small">(Click to expand)</span></h3>
        <div class="card-tools">
            <button type="button" class="btn btn-xs btn-outline-primary mr-1" id="btn-ai-prompt" data-toggle="modal" data-target="#aiPromptModal" title="Generate with AI">
                <i class="fas fa-robot"></i> AI Assist
            </button>
            <span class="badge badge-info" id="placeholder-count-badge">60+ tags</span>
            <button type="button" class="btn btn-tool"><i class="fas {{ $isCollapsed ? 'fa-plus' : 'fa-minus' }}"></i></button>
        </div>
    </div>
    <div class="card-body" style="{{ $isCollapsed ? 'display: none;' : '' }} padding-top: 10px; max-height: 600px; overflow-y: auto;">
        {{-- Search --}}
        <div class="input-group input-group-sm mb-3">
            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
            <input type="text" id="placeholder-search" class="form-control" placeholder="Search placeholders... e.g. father, photo, class">
        </div>

        {{-- Grouped tags --}}
        <div id="placeholder-groups">
            <div class="placeholder-group mb-2" data-group="student">
                <strong class="text-primary"><i class="fas fa-user-graduate fa-fw mr-1"></i>Student</strong>
                <div class="mt-1">
                    <kbd data-desc="Full name (First + Last)">​[student_name]</kbd>
                    <kbd data-desc="First name only">​[first_name]</kbd>
                    <kbd data-desc="Middle name">​[middle_name]</kbd>
                    <kbd data-desc="Last name only">​[last_name]</kbd>
                    <kbd data-desc="Date of birth">​[dob]</kbd>
                    <kbd data-desc="Date of birth in words">​[dob_words]</kbd>
                    <kbd data-desc="Male / Female / Other">​[gender]</kbd>
                    <kbd data-desc="Admission number">​[admission_no]</kbd>
                    <kbd data-desc="Date of admission">​[admission_date]</kbd>
                    <kbd data-desc="Mother tongue">​[mother_tongue]</kbd>
                    <kbd data-desc="Place of birth">​[place_of_birth]</kbd>
                    <kbd data-desc="Nationality">​[nationality]</kbd>
                    <kbd data-desc="Student phone number">​[student_phone]</kbd>
                    <kbd data-desc="Student email address">​[student_email]</kbd>
                    <kbd data-desc="Student category">​[category]</kbd>
                    <kbd data-desc="Religion">​[religion]</kbd>
                    <kbd data-desc="Caste">​[caste]</kbd>
                    <kbd data-desc="Sub-caste">​[sub_caste]</kbd>
                    <kbd data-desc="Blood group">​[blood_group]</kbd>
                    <kbd data-desc="National ID number">​[national_id]</kbd>
                    <kbd data-desc="PEN / SSSM ID">​[pen_number]</kbd>
                    <kbd data-desc="Below Poverty Line (Yes/No)">​[is_bpl]</kbd>
                    <kbd data-desc="Right to Education (Yes/No)">​[is_rte]</kbd>
                    <kbd data-desc="House name">​[house]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="parents">
                <strong class="text-success"><i class="fas fa-user-friends fa-fw mr-1"></i>Parents & Guardian</strong>
                <div class="mt-1">
                    <kbd data-desc="Father's full name">​[father_name]</kbd>
                    <kbd data-desc="Father's middle name">​[father_middle_name]</kbd>
                    <kbd data-desc="Father's phone">​[father_phone]</kbd>
                    <kbd data-desc="Father's email">​[father_email]</kbd>
                    <kbd data-desc="Father's occupation">​[father_occupation]</kbd>
                    <kbd data-desc="Father's qualification">​[father_qualification]</kbd>
                    <kbd data-desc="Father's annual income">​[father_annual_income]</kbd>
                    <kbd data-desc="Father's Aadhaar">​[father_aadhaar]</kbd>
                    <kbd data-desc="Mother's full name">​[mother_name]</kbd>
                    <kbd data-desc="Mother's middle name">​[mother_middle_name]</kbd>
                    <kbd data-desc="Mother's phone">​[mother_phone]</kbd>
                    <kbd data-desc="Mother's occupation">​[mother_occupation]</kbd>
                    <kbd data-desc="Mother's qualification">​[mother_qualification]</kbd>
                    <kbd data-desc="Mother's Aadhaar">​[mother_aadhaar]</kbd>
                    <kbd data-desc="Guardian's full name">​[guardian_name]</kbd>
                    <kbd data-desc="Guardian's phone">​[guardian_phone]</kbd>
                    <kbd data-desc="Guardian's email">​[guardian_email]</kbd>
                    <kbd data-desc="Guardian's relation to student">​[guardian_relation]</kbd>
                    <kbd data-desc="Emergency contact number">​[emergency_contact]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="academic">
                <strong class="text-info"><i class="fas fa-chart-bar fa-fw mr-1"></i>Academic & Performance</strong>
                <div class="mt-1">
                    <kbd data-desc="Roll number">​[roll_no]</kbd>
                    <kbd data-desc="{{ term('class') }} name">​[class]</kbd>
                    <kbd data-desc="{{ term('section') }} name">​[section]</kbd>
                    <kbd data-desc="{{ term('class') }} + {{ term('section') }} combined">​[class_section]</kbd>
                    <kbd data-desc="Academic session (e.g. 2025-26)">​[academic_session]</kbd>
                    <kbd data-desc="{{ term('class') }} rank">​[rank]</kbd>
                    <kbd data-desc="Pass / Fail / Promoted">​[result_status]</kbd>
                    <kbd data-desc="Attendance %">​[attendance_percentage]</kbd>
                    <kbd data-desc="Total present days">​[present_days]</kbd>
                    <kbd data-desc="Total working days">​[total_days]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="exit">
                <strong class="text-danger"><i class="fas fa-sign-out-alt fa-fw mr-1"></i>Transfer / Leaving Certificate</strong>
                <div class="mt-1">
                    <kbd data-desc="TC number recorded against the exit">​[tc_number]</kbd>
                    <kbd data-desc="Date the certificate was issued">​[tc_issue_date]</kbd>
                    <kbd data-desc="Last day on roll">​[leaving_date]</kbd>
                    <kbd data-desc="Last day on roll, spelled out">​[leaving_date_words]</kbd>
                    <kbd data-desc="Reason recorded for leaving">​[reason_for_leaving]</kbd>
                    <kbd data-desc="Transfer Out / Withdrawn / Passed Out / Struck Off">​[exit_type_label]</kbd>
                    <kbd data-desc="{{ term('class') }} they left from">​[last_class]</kbd>
                    <kbd data-desc="Session they left in">​[last_session]</kbd>
                </div>
                <p class="small text-muted mb-0 mt-1">
                    These fill in once the exit is recorded under <strong>Student Information &rarr; TC &amp; Exit</strong>.
                    They are optional — if you prefer typing the number on the certificate itself,
                    keep using <kbd>[input:TC_Number]</kbd> and nothing changes.
                </p>
            </div>

            <div class="placeholder-group mb-2" data-group="admit_card">
                <strong class="text-success"><i class="fas fa-id-card-alt fa-fw mr-1"></i>Admit Card / Hall Ticket</strong>
                <div class="mt-1">
                    <kbd data-desc="Exam name">​[exam_name]</kbd>
                    <kbd data-desc="Exam name in capitals">​[exam_name_upper]</kbd>
                    <kbd data-desc="Academic session of the exam">​[exam_session]</kbd>
                    <kbd data-desc="First exam date">​[exam_start_date]</kbd>
                    <kbd data-desc="Last exam date">​[exam_end_date]</kbd>
                    <kbd data-desc="Number of {{ terms('subject', lower: true) }} scheduled">​[exam_subject_count]</kbd>
                    <kbd data-desc="Hall ticket number (prefix + roll number)">​[hall_ticket_no]</kbd>
                    <kbd data-desc="Exam centre from Admit Card Settings">​[exam_centre]</kbd>
                    <kbd data-desc="Reporting time from Admit Card Settings">​[reporting_time]</kbd>
                    <kbd data-desc="Whoever signs the card: Controller of Exams, else Principal">​[signatory_name]</kbd>
                    <kbd data-desc="Instructions as a numbered list (falls back to the standard five)">​[instructions]</kbd>
                    <kbd data-desc="Instructions exactly as typed, unformatted">​[instructions_raw]</kbd>
                    <kbd data-desc="Complete exam timetable table — date, code, {{ term('subject', lower: true) }}, time, room">​[exam_schedule_table]</kbd>
                    <kbd data-desc="Verification QR — scanning it opens a signed page confirming the card is genuine">​[admit_card_qr]</kbd>
                    <kbd data-desc="The verification URL itself, if you would rather print it as text">​[admit_card_verify_url]</kbd>
                </div>
                <p class="small text-muted mt-1 mb-0">
                    Want your own timetable markup? Wrap one row in
                    <code>&lt;!-- LOOP:SCHEDULE --&gt;</code> … <code>&lt;!-- ENDLOOP --&gt;</code> and use
                    <kbd>[schedule.date]</kbd> <kbd>[schedule.day]</kbd> <kbd>[schedule.subject]</kbd>
                    <kbd>[schedule.code]</kbd> <kbd>[schedule.time]</kbd> <kbd>[schedule.start_time]</kbd>
                    <kbd>[schedule.end_time]</kbd> <kbd>[schedule.room]</kbd> inside it.<br>
                    Hide a region when a setting is off with
                    <code>&lt;!-- IF:show_photo --&gt;</code> … <code>&lt;!-- ELSE --&gt;</code> … <code>&lt;!-- ENDIF --&gt;</code>
                    (also <code>show_signature</code>, <code>has_photo</code>, <code>has_logo</code>,
                    <code>exam_centre</code>, <code>reporting_time</code>, <code>has_schedule</code>).
                </p>
            </div>

            <div class="placeholder-group mb-2" data-group="visual">
                <strong class="text-purple"><i class="fas fa-table fa-fw mr-1"></i>Visual Components</strong>
                <div class="mt-1">
                    <kbd data-desc="Full marks table with all subjects">​[consolidated_marks_table]</kbd>
                    <kbd data-desc="Grading scale reference">​[grading_scale_table]</kbd>
                    <kbd data-desc="Co-curricular activities table">​[cocurricular_table]</kbd>
                    <kbd data-desc="Health status component block">​[component:health_status]</kbd>
                    <kbd data-desc="Personal qualities rating block">​[component:personal_qualities]</kbd>
                    <kbd data-desc="Abbreviations key">​[component:abbreviations]</kbd>
                    <kbd data-desc="Attendance summary block">​[component:attendance]</kbd>
                    <kbd data-desc="Modern total marks summary table">​[total_marks_table_modern]</kbd>
                    <kbd data-desc="QR code image">​[qr_code]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="images">
                <strong class="text-warning"><i class="fas fa-image fa-fw mr-1"></i>Images & Dynamic</strong>
                <div class="mt-1">
                    <kbd data-desc="Student passport photo URL">​[student_photo_url]</kbd>
                    <kbd data-desc="Father photo URL">​[father_photo_url]</kbd>
                    <kbd data-desc="Mother photo URL">​[mother_photo_url]</kbd>
                    <kbd data-desc="School logo image URL">​[school_logo_url]</kbd>
                    <kbd data-desc="Principal signature image URL">​[principal_signature_url]</kbd>
                    <kbd data-desc="QR code verification URL">​[qr_code_url]</kbd>
                    <kbd data-desc="Secure signed QR for QR-attendance scanning (use on ID cards)">​[secure_attendance_qr]</kbd>
                    <kbd data-desc="Today's date">​[current_date]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="fees">
                <strong class="text-danger"><i class="fas fa-money-bill fa-fw mr-1"></i>Fees & Receipts</strong>
                <div class="mt-1">
                    <kbd data-desc="Fee receipt number">​[receipt_no]</kbd>
                    <kbd data-desc="School physical receipt number">​[school_receipt_no]</kbd>
                    <kbd data-desc="Special note/remarks">​[special_note]</kbd>
                    <kbd data-desc="Payment date">​[payment_date]</kbd>
                    <kbd data-desc="Payment mode (Cash/Online)">​[payment_mode]</kbd>
                    <kbd data-desc="Transaction reference ID">​[transaction_id]</kbd>
                    <kbd data-desc="Total amount paid">​[total_paid]</kbd>
                    <kbd data-desc="Amount in words">​[total_in_words]</kbd>
                    <kbd data-desc="Outstanding balance due">​[student_overall_balance_due]</kbd>
                    <kbd data-desc="Wallet balance">​[wallet_balance]</kbd>
                    <kbd data-desc="Currency symbol (₹, $, etc.)">​[currency_symbol]</kbd>
                    <kbd data-desc="Currency code (INR, USD, etc.)">​[currency_code]</kbd>
                    <kbd data-desc="Detailed fee breakdown table">​[fee_group_breakdown_table]</kbd>
                    <kbd data-desc="Grouped fee breakdown table (DPS Style)">​[fee_breakdown_grouped_table]</kbd>
                    <kbd data-desc="Detailed fee table: Total Assign | Concession | Fine | Paid | Total Due">​[fee_breakdown_detailed_table]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="address">
                <strong class="text-secondary"><i class="fas fa-map-marker-alt fa-fw mr-1"></i>Address & Transport</strong>
                <div class="mt-1">
                    <kbd data-desc="Current residential address">​[current_address]</kbd>
                    <kbd data-desc="Permanent address">​[permanent_address]</kbd>
                    <kbd data-desc="Transport route name">​[transport_route]</kbd>
                    <kbd data-desc="Transport stop name">​[transport_stop]</kbd>
                    <kbd data-desc="Hostel name">​[hostel_name]</kbd>
                    <kbd data-desc="Room number">​[room_number]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="bank">
                <strong class="text-primary"><i class="fas fa-university fa-fw mr-1"></i>Bank & Health</strong>
                <div class="mt-1">
                    <kbd data-desc="Bank account number">​[account_no]</kbd>
                    <kbd data-desc="Bank name">​[bank_name]</kbd>
                    <kbd data-desc="Bank IFSC code">​[ifsc]</kbd>
                    <kbd data-desc="Student height">​[height]</kbd>
                    <kbd data-desc="Student weight">​[weight]</kbd>
                    <kbd data-desc="Medical history">​[medical_history]</kbd>
                </div>
            </div>

            <div class="placeholder-group mb-2" data-group="staff">
                <strong class="text-dark"><i class="fas fa-id-badge fa-fw mr-1"></i>Staff (ID Cards Only)</strong>
                <div class="mt-1">
                    <kbd data-desc="Staff full name">​[staff_name]</kbd>
                    <kbd data-desc="Staff employee number">​[staff_no]</kbd>
                    <kbd data-desc="Staff designation">​[designation]</kbd>
                    <kbd data-desc="Staff department">​[department]</kbd>
                    <kbd data-desc="Staff phone number">​[phone]</kbd>
                    <kbd data-desc="Date of joining">​[date_of_joining]</kbd>
                    <kbd data-desc="Blood group">​[blood_group]</kbd>
                    <kbd data-desc="Staff photo URL">​[staff_photo_url]</kbd>
                    <kbd data-desc="QR code URL">​[qr_code_url]</kbd>
                    <kbd data-desc="Barcode URL">​[barcode_url]</kbd>
                </div>
            </div>
            <div class="placeholder-group mb-2" data-group="interactive">
                <strong class="text-danger"><i class="fas fa-keyboard fa-fw mr-1"></i>Interactive / Manual Inputs</strong>
                <div class="mt-1">
                    <p class="small text-muted mb-1">Use <kbd>[input:Your_Label_Name]</kbd> to create custom fields that you must fill out <strong>manually</strong> every time you generate this certificate. Ideal for ad-hoc data like Transfer Certificate Seat Numbers.</p>
                    <kbd data-desc="Example Manual Input">​[input:Examination Seat No]</kbd>
                    <kbd data-desc="Example Manual Input">​[input:Special Subject]</kbd>
                    <p class="small text-danger mt-1 mb-0"><i class="fas fa-exclamation-triangle mr-1"></i> Templates with <code>[input:*]</code> tags can only be generated for <strong>one student at a time</strong>.</p>
                </div>
            </div>
        </div>

        <p class="text-muted small mt-2 mb-0"><i class="fas fa-info-circle mr-1"></i>Custom field placeholders are also available as <kbd>[cf_field_name]</kbd>. Click any tag to insert it at cursor position in the editor.</p>
    </div>
</div>

{{-- AI Prompt Modal --}}
<div class="modal fade" id="aiPromptModal" tabindex="-1" role="dialog" aria-labelledby="aiPromptModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary">
        <h5 class="modal-title" id="aiPromptModalLabel"><i class="fas fa-robot mr-2"></i> Generate/Modify Template with AI</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info small">
            <strong><i class="fas fa-info-circle"></i> How to use this:</strong><br>
            1. <strong>Copy</strong> the generated prompt below.<br>
            2. <strong>Open</strong> Gemini, ChatGPT, or Claude using the buttons below.<br>
            3. <strong>Upload</strong> a screenshot/image of your target certificate/ID card design to the AI.<br>
            4. <strong>Paste</strong> the copied prompt and send it.<br>
            5. Copy the HTML code the AI gives you, and paste it into the editor's <strong>Code View (<code>&lt;/&gt;</code>)</strong>.
        </div>

        <div class="form-group">
            <label for="ai-generated-prompt">Optimized AI Prompt <span class="text-muted font-weight-normal">(Ready to copy)</span></label>
            <textarea id="ai-generated-prompt" class="form-control" rows="12" readonly style="font-family: monospace; font-size: 13px; background-color: #f8f9fa;"></textarea>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <div>
            <a href="https://gemini.google.com/" target="_blank" class="btn btn-outline-secondary mr-2"><i class="fas fa-external-link-alt mr-1"></i> Open Gemini</a>
            <a href="https://chatgpt.com/" target="_blank" class="btn btn-outline-secondary mr-2"><i class="fas fa-external-link-alt mr-1"></i> Open ChatGPT</a>
            <a href="https://claude.ai/" target="_blank" class="btn btn-outline-secondary"><i class="fas fa-external-link-alt mr-1"></i> Open Claude</a>
        </div>
        <div>
            <button type="button" class="btn btn-default mr-2" data-dismiss="modal">Close</button>
            <button type="button" class="btn btn-primary" id="btn-copy-prompt"><i class="fas fa-copy mr-1"></i> Copy Prompt</button>
        </div>
      </div>
    </div>
  </div>
</div>