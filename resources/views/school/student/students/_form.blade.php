<style>
    /* ── Nav Pills (Vertical Tab Sidebar) ── */
    .nav-pills-custom .nav-link {
        color: #495057;
        background: #fff;
        border: 1px solid #dee2e6;
        border-left: 4px solid transparent;
        border-radius: 0.25rem;
        margin-bottom: 0.5rem;
        padding: 0.85rem 1rem;
        font-weight: 500;
        transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
    }
    .nav-pills-custom .nav-link:hover {
        background: var(--tpl-primary-soft);
        border-left-color: var(--tpl-primary-border);
        color: var(--tpl-primary-deep);
    }
    .nav-pills-custom .nav-link.active {
        color: #fff;
        background: var(--tpl-primary);
        border-color: var(--tpl-primary);
        border-left-color: var(--tpl-primary-deep);
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    }
    .nav-pills-custom .nav-link i {
        width: 24px;
        text-align: center;
        margin-right: 10px;
    }

    /* ── Primary Section Headers (top of each tab) ── */
    .section-header {
        background: var(--tpl-primary-soft);
        padding: 12px 18px;
        border-radius: 6px;
        border-left: 5px solid var(--tpl-primary);
        color: var(--tpl-primary-deep);
        font-weight: 700;
        text-transform: uppercase;
        font-size: 1.05rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .section-header i {
        margin-right: 12px;
        font-size: 1.25rem;
        opacity: 0.8;
    }
    .section-header.header-danger {
        border-left-color: #dc3545;
        color: #dc3545;
        background: #fdf3f4;
    }
    .section-header.header-success {
        border-left-color: #28a745;
        color: #28a745;
        background: #f4fdf6;
    }
    .section-header.header-dark {
        border-left-color: #343a40;
        color: #343a40;
        background: #f8f9fa;
    }
    .section-header.header-warning {
        border-left-color: #ffc107;
        color: #d39e00;
        background: #fff8e5;
    }
    .section-header.header-info {
        border-left-color: #17a2b8;
        color: #117a8b;
        background: #eaf8fb;
    }

    /* ── Sub-Section Headers (within tabs, e.g. Father/Mother/Address) ── */
    .sub-section-header {
        display: flex;
        align-items: center;
        padding: 8px 14px;
        margin-top: 1.5rem;
        margin-bottom: 1rem;
        border-radius: 4px;
        border-left: 4px solid var(--tpl-primary);
        background: #f8f9fa;
        font-weight: 600;
        font-size: 0.95rem;
        color: #343a40;
    }
    .sub-section-header i {
        margin-right: 10px;
        opacity: 0.7;
        font-size: 1.1rem;
    }
    .sub-section-header.sub-primary   { border-left-color: var(--tpl-primary); color: var(--tpl-primary-deep); }
    .sub-section-header.sub-danger    { border-left-color: #dc3545; color: #b02a37; }
    .sub-section-header.sub-info      { border-left-color: #17a2b8; color: #117a8b; }
    .sub-section-header.sub-warning   { border-left-color: #ffc107; color: #c69500; }
    .sub-section-header.sub-secondary { border-left-color: #6c757d; color: #495057; }

    /* ── Photo Upload Sections ── */
    .photo-upload-box {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1rem 1.25rem;
        margin-top: 0.5rem;
    }
    .photo-upload-box .photo-circle {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #e9ecef;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }

    /* ── Photo Upload Validation Feedback ── */
    .photo-upload-feedback {
        font-size: 0.85rem;
        padding: 6px 12px;
        border-radius: 4px;
        margin-top: 8px;
        font-weight: 500;
    }
    .photo-upload-error {
        background: #fff3f3;
        color: #dc3545;
        border: 1px solid #f5c6cb;
    }
    .photo-upload-success {
        background: #f0fff4;
        color: #28a745;
        border: 1px solid #c3e6cb;
    }

    /* ── Documents Table ── */
    #documents_table {
        border-radius: 6px;
        overflow: hidden;
        border: 1px solid #dee2e6;
    }
    #documents_table thead th {
        background: #e9ecef;
        color: #495057;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border-bottom: 2px solid #dee2e6;
        padding: 10px 12px;
    }
    #documents_table tbody td {
        vertical-align: middle;
        padding: 8px 12px;
    }

    /* ── Fee Group Checkboxes ── */
    .fee-group-item {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        padding: 10px 14px 10px 2.5rem;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .fee-group-item:hover {
        border-color: var(--tpl-primary-border);
        background: var(--tpl-primary-soft);
    }
    .fee-group-item .custom-control-label {
        font-weight: 500;
        cursor: pointer;
    }

    /* ── Smooth Tab Transitions ── */
    .tab-content > .tab-pane {
        transition: opacity 0.15s ease-in-out;
    }

    /* ── Server-side validation feedback ── */
    /* Own class rather than Bootstrap's .invalid-feedback: that one only renders
       as a sibling of the .is-invalid control, which breaks for fields wrapped in
       an .input-group (Admission No, Roll No) and for Select2-backed selects. */
    .pw-field-error {
        font-size: 0.85rem;
        font-weight: 500;
        color: #dc3545;
        margin-top: 0.3rem;
    }
    .form-group.pw-invalid .select2-container--bootstrap4 .select2-selection {
        border-color: #dc3545;
    }
    /* ── Live field check (AJAX) ── */
    .pw-live-feedback {
        font-size: 0.85rem;
        margin-top: 0.35rem;
        line-height: 1.45;
    }
    .pw-live-feedback.is-checking { color: #6c757d; }
    .pw-live-feedback.is-ok       { color: #28a745; font-weight: 500; }
    .pw-live-feedback.is-taken    { color: #dc3545; font-weight: 500; }
    .pw-live-feedback.is-warn     { color: #b8860b; font-weight: 500; }
    .pw-live-feedback.is-info {
        color: #0c5460;
        background: #eaf8fb;
        border: 1px solid #bee5eb;
        border-left: 4px solid #17a2b8;
        border-radius: 4px;
        padding: 10px 12px;
        font-weight: 400;
    }
    .pw-live-feedback .pw-live-action {
        margin-top: 0.5rem;
        display: inline-block;
    }
    .form-group.pw-live-taken .form-control { border-color: #dc3545; }
    .form-group.pw-live-warn .form-control  { border-color: #ffc107; }
    .form-group.pw-live-ok .form-control    { border-color: #28a745; }

    .nav-pills-custom .nav-link .pw-tab-error-count {
        float: right;
        background: #dc3545;
        color: #fff;
        border-radius: 10px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 1px 8px;
        margin-top: 2px;
    }

    /* ── Wizard Action Bar (consistent bottom bar) ── */
    .wizard-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 2rem;
        padding-top: 1.25rem;
        border-top: 1px solid #e9ecef;
    }
    .wizard-actions .btn {
        min-width: 130px;
    }
</style>

<div class="row">
    {{-- Vertical Navigation Menu --}}
    <div class="col-md-3">
        <div class="nav flex-column nav-pills nav-pills-custom" id="v-pills-tab" role="tablist" aria-orientation="vertical" style="position: sticky; top: 70px;">
            <a class="nav-link active" id="v-pills-academic-tab" data-toggle="pill" href="#v-pills-academic" role="tab" aria-selected="true"><i class="fas fa-graduation-cap"></i>1. Academic</a>
            <a class="nav-link" id="v-pills-personal-tab" data-toggle="pill" href="#v-pills-personal" role="tab" aria-selected="false"><i class="fas fa-user"></i>2. Personal Info</a>
            <a class="nav-link" id="v-pills-parents-tab" data-toggle="pill" href="#v-pills-parents" role="tab" aria-selected="false"><i class="fas fa-users"></i>3. Parents</a>
            <a class="nav-link" id="v-pills-health-tab" data-toggle="pill" href="#v-pills-health" role="tab" aria-selected="false"><i class="fas fa-heartbeat"></i>4. Health & Bank</a>
            <a class="nav-link" id="v-pills-other-tab" data-toggle="pill" href="#v-pills-other" role="tab" aria-selected="false"><i class="fas fa-folder-open"></i>5. Documents</a>
        </div>
    </div>

    {{-- Form Content Area --}}
    <div class="col-md-9">
        {{-- Progress Bar --}}
        <div class="progress mb-3 shadow-sm" style="height: 10px; border-radius: 5px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated" id="form-progress-bar" role="progressbar" style="width: 20%; background-color: var(--tpl-primary);" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100"></div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="tab-content" id="v-pills-tabContent">

                    {{-- ========================================== --}}
                    {{-- TAB 1: ACADEMIC DETAILS --}}
                    {{-- ========================================== --}}
                    <div class="tab-pane fade show active" id="v-pills-academic" role="tabpanel">
                        <h5 class="section-header"><i class="fas fa-graduation-cap"></i> Academic Details</h5>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Admission No <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="admission_no" id="admission_no" class="form-control" value="{{ old('admission_no', $student->admission_no ?? '') }}" data-live-check="admission_no" required>
                                    @if(!isset($student))
                                    <div class="input-group-append">
                                        <button class="btn tpl-btn-ghost btn-sm" type="button" id="btn-generate-admission" title="Auto Generate"><i class="fas fa-magic"></i> Auto</button>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Roll Number <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="roll_no" id="roll_no" class="form-control" value="{{ old('roll_no', $student->roll_no ?? '') }}" data-live-check="roll_no" required>
                                    <div class="input-group-append">
                                        <button class="btn tpl-btn-ghost btn-sm" type="button" id="btn-generate-roll" title="Auto Generate"><i class="fas fa-magic"></i> Auto</button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Admission Date</label>
                                <input type="date" name="admission_date" class="form-control" value="{{ old('admission_date', isset($student->admission_date) ? $student->admission_date->format('Y-m-d') : date('Y-m-d')) }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>@term('class') <span class="text-danger">*</span></label>
                                @if(isset($student))
                                    <input type="text" class="form-control bg-light" value="{{ $student->currentSession->schoolClass->name ?? 'N/A' }}" readonly>
                                    <input type="hidden" name="school_class_id" value="{{ $student->currentSession->school_class_id ?? '' }}">
                                    <small class="text-warning"><i class="fas fa-lock"></i> Use <strong>Promote</strong> or <strong>Transfer</strong> to change class.</small>
                                @else
                                    <select name="school_class_id" id="school_class_id" class="form-control select2" required style="width: 100%;">
                                        <option value="">Select @term('class')</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}" {{ old('school_class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            <div class="col-md-4 form-group">
                                <label>@term('section') <span class="text-danger">*</span></label>
                                @if(isset($student))
                                    <input type="text" class="form-control bg-light" value="{{ $student->currentSession->section->name ?? 'N/A' }}" readonly>
                                    <input type="hidden" name="section_id" value="{{ $student->currentSession->section_id ?? '' }}">
                                @else
                                    <select name="section_id" id="section_id" class="form-control select2" required style="width: 100%;">
                                        <option value="">-- Select @term('class') First --</option>
                                    </select>
                                @endif
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Biometric ID</label>
                                <input type="text" name="biometric_id" id="biometric_id" class="form-control" value="{{ old('biometric_id', $student->biometric_id ?? '') }}" placeholder="Device User ID" data-live-check="biometric_id">
                            </div>
                        </div>

                        <div class="sub-section-header sub-secondary"><i class="fas fa-school"></i> Previous School Details</div>
                        <div class="form-group">
                            <label>Previous School Name & Details</label>
                            <textarea name="previous_school_details" class="form-control" rows="3" placeholder="Enter previous school name, address, and any relevant details">{{ old('previous_school_details', $student->previous_school_details ?? '') }}</textarea>
                        </div>
                        @if(!isset($student))
                        <div class="form-group">
                            <label>Opening Due Balance (If Any)</label>
                            <input type="number" name="opening_due_balance" class="form-control" value="{{ old('opening_due_balance', 0) }}" min="0" step="0.01" placeholder="Enter previous outstanding balance">
                            <small class="text-muted"><i class="fas fa-info-circle"></i> Outstanding balance from previous school. Will appear as "Opening Due Balance" in the student's fee ledger.</small>
                        </div>
                        @endif

                        {{-- Wizard Actions --}}
                        <div class="wizard-actions">
                            <div></div>
                            <button type="button" class="btn tpl-btn-primary btn-next px-4">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>


                    {{-- ========================================== --}}
                    {{-- TAB 2: PERSONAL INFO --}}
                    {{-- ========================================== --}}
                    <div class="tab-pane fade" id="v-pills-personal" role="tabpanel">
                        <h5 class="section-header"><i class="fas fa-user"></i> Student Details</h5>
                        
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>First Name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name', $student->first_name ?? '') }}" placeholder="Enter first name" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Middle Name</label>
                                <input type="text" name="middle_name" class="form-control" value="{{ old('middle_name', $student->middle_name ?? '') }}" placeholder="Middle name">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Last Name</label>
                                <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name', $student->last_name ?? '') }}" placeholder="Last name">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-control" required>
                                    <option value="">Select</option>
                                    <option value="Male" {{ old('gender', $student->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender', $student->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="{{ old('date_of_birth', isset($student) ? $student->date_of_birth->format('Y-m-d') : '') }}" data-live-check="duplicate_student" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Category</label>
                                <select name="student_category_id" class="form-control select2" style="width:100%;">
                                    <option value="">Select</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('student_category_id', $student->student_category_id ?? '') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>House</label>
                                <select name="student_house_id" class="form-control select2" style="width:100%;">
                                    <option value="">Select</option>
                                    @foreach($houses as $house)
                                        <option value="{{ $house->id }}" {{ old('student_house_id', $student->student_house_id ?? '') == $house->id ? 'selected' : '' }}>{{ $house->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Blood Group</label>
                                <select name="blood_group" class="form-control">
                                    <option value="">Select</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                        <option value="{{ $bg }}" {{ old('blood_group', $student->blood_group ?? '') == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Religion</label>
                                <select name="religion" class="form-control">
                                    <option value="">Select</option>
                                    @foreach(['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Parsi', 'Other'] as $rel)
                                        <option value="{{ $rel }}" {{ old('religion', $student->religion ?? '') == $rel ? 'selected' : '' }}>{{ $rel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Aadhaar / National ID</label>
                                <input type="text" name="national_id_number" class="form-control" value="{{ old('national_id_number', $student->national_id_number ?? '') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>PEN / SSSM ID</label>
                                <input type="text" name="pen_number" class="form-control" value="{{ old('pen_number', $student->pen_number ?? '') }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Caste</label>
                                <input type="text" name="caste" class="form-control" value="{{ old('caste', $student->caste ?? '') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Sub-Caste</label>
                                <input type="text" name="sub_caste" class="form-control" value="{{ old('sub_caste', $student->sub_caste ?? '') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Mother Tongue</label>
                                <input type="text" name="mother_tongue" class="form-control" value="{{ old('mother_tongue', $student->mother_tongue ?? '') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Place of Birth</label>
                                <input type="text" name="place_of_birth" class="form-control" value="{{ old('place_of_birth', $student->place_of_birth ?? '') }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Nationality</label>
                                <input type="text" name="nationality" class="form-control" value="{{ old('nationality', $student->nationality ?? 'Indian') }}">
                            </div>
                            <div class="col-md-6 d-flex align-items-center pt-3">
                                <div class="form-check mr-4">
                                    <input class="form-check-input" type="checkbox" name="is_bpl" id="is_bpl" value="1" {{ old('is_bpl', $student->is_bpl ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label font-weight-bold" for="is_bpl">Below Poverty Line (BPL)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_rte" id="is_rte" value="1" {{ old('is_rte', $student->is_rte ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label font-weight-bold" for="is_rte">RTE (Right to Education)</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Student Phone (Optional)</label>
                                <input type="text" name="student_phone" class="form-control" value="{{ old('student_phone', $student->student_phone ?? '') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Student Email (Optional Login)</label>
                                <input type="text" name="student_email" id="student_email" class="form-control" value="{{ old('student_email', $student->student_email ?? ($student->user->email ?? '')) }}" data-live-check="student_email">
                            </div>
                        </div>

                        <div class="photo-upload-box">
                            <div class="row align-items-center">
                                <div class="col-md-6 form-group mb-0">
                                    <label>@isset($student) Update @else Student @endisset Photo</label>
                                    <x-adminlte-input-file name="photo" id="photo_upload" igroup-size="sm" placeholder="Choose a photo..." accept="image/*" />
                                    <button type="button" class="btn btn-sm tpl-btn-ghost mt-2 js-webcam-open"
                                            data-target="photo_upload" data-title="Student Photo" data-filename="student-photo">
                                        <i class="fas fa-camera mr-1"></i> Take with Webcam
                                    </button>
                                </div>
                                <div class="col-md-6 text-center">
                                    <div id="photo_preview_container">
                                        @isset($student)
                                            @if($student->photo)
                                                <img src="{{ \App\Support\Media::url($student->photo) }}" id="photo_preview" alt="Student Photo" class="photo-circle">
                                            @else
                                                <img src="" id="photo_preview" alt="Preview" class="photo-circle d-none">
                                            @endif
                                        @else
                                            <img src="" id="photo_preview" alt="Preview" class="photo-circle d-none">
                                        @endisset
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Wizard Actions --}}
                        <div class="wizard-actions">
                            <button type="button" class="btn btn-light btn-prev px-4 border"><i class="fas fa-arrow-left mr-1"></i> Previous</button>
                            <button type="button" class="btn tpl-btn-primary btn-next px-4">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>


                    {{-- ========================================== --}}
                    {{-- TAB 3: PARENTS --}}
                    {{-- ========================================== --}}
                    <div class="tab-pane fade" id="v-pills-parents" role="tabpanel">
                        <h5 class="section-header"><i class="fas fa-users"></i> Parent & Guardian Details</h5>
                        
                        <div class="alert alert-info border shadow-sm">
                            <div class="form-group mb-0">
                                <label class="mb-2">Parent Account Options</label>
                                {{-- old() must win here: without it a failed submit flips the choice
                                     back to the default, hides the father/mother block the admin just
                                     filled, and reads as "my input was erased". --}}
                                @php $parentType = old('parent_type', isset($student) ? 'current' : 'existing'); @endphp
                                @if(!isset($student))
                                    <div class="form-check mb-1"><input class="form-check-input" type="radio" name="parent_type" id="parent_new" value="new" {{ $parentType === 'new' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="parent_new">Create New Parent Account</label></div>
                                    <div class="form-check"><input class="form-check-input" type="radio" name="parent_type" id="parent_existing" value="existing" {{ $parentType === 'existing' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="parent_existing">Link to Existing Parent Account</label></div>
                                @else
                                    <div class="form-check mb-1"><input class="form-check-input" type="radio" name="parent_type" id="parent_current" value="current" {{ $parentType !== 'existing' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="parent_current">Keep Current Parent Details</label></div>
                                    <div class="form-check"><input class="form-check-input" type="radio" name="parent_type" id="parent_existing" value="existing" {{ $parentType === 'existing' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="parent_existing">Link to Existing Parent Account (Sibling)</label></div>
                                @endif
                            </div>
                        </div>

                        <div id="existing_parent_section" style="display: none;" class="mb-4 bg-light p-3 border rounded">
                            <div class="form-group mb-0">
                                <label>Search Existing Parent <span class="text-danger">*</span></label>
                                {{-- The Select2 is AJAX-fed and starts empty, so a previously chosen
                                     parent has to be re-rendered server-side or it vanishes on a
                                     failed submit. School-scoped so it can never surface another
                                     tenant's parent. --}}
                                @php
                                    $oldParentId = old('existing_parent_id');
                                    $oldParent = $oldParentId
                                        ? \App\Models\User::where('school_id', auth()->user()->school_id)
                                            ->where('user_type', 'parent')
                                            ->find($oldParentId)
                                        : null;
                                @endphp
                                <select name="existing_parent_id" id="existing_parent_selector" class="form-control" style="width: 100%;">
                                    @if($oldParent)
                                        <option value="{{ $oldParent->id }}" selected>{{ $oldParent->name }} ({{ $oldParent->email }})</option>
                                    @endif
                                </select>
                                @if(isset($student))
                                <small class="text-primary mt-2 d-block"><i class="fas fa-info-circle"></i> Selecting an existing parent will overwrite this student's current parent/guardian details to match the sibling.</small>
                                @endif
                            </div>
                        </div>

                        <div id="new_parent_fields">
                            <div class="mb-4 p-2 rounded bg-light border text-center">
                                <label class="d-inline-block mr-3 mb-0 text-secondary">Primary Guardian is:</label>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="guardian_is" id="is_father" value="father" {{ old('guardian_is', $student->guardian_is ?? 'father') == 'father' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="is_father">Father</label></div>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="guardian_is" id="is_mother" value="mother" {{ old('guardian_is', $student->guardian_is ?? '') == 'mother' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="is_mother">Mother</label></div>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="guardian_is" id="is_other" value="other" {{ old('guardian_is', $student->guardian_is ?? '') == 'other' ? 'checked' : '' }}><label class="form-check-label font-weight-bold" for="is_other">Other</label></div>
                            </div>

                            {{-- Father Details --}}
                            <div class="sub-section-header sub-primary"><i class="fas fa-male"></i> Father Details</div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Father Name <span class="text-danger">*</span></label>
                                    <input type="text" name="father_name" id="father_name" class="form-control" value="{{ old('father_name', $student->father_name ?? '') }}" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Middle Name</label>
                                    <input type="text" name="father_middle_name" class="form-control" value="{{ old('father_middle_name', $student->father_middle_name ?? '') }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Father Phone <span class="text-danger">*</span></label>
                                    <input type="text" name="father_phone" id="father_phone" class="form-control" value="{{ old('father_phone', $student->father_phone ?? '') }}" data-live-check="parent_phone" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>Occupation</label>
                                    <input type="text" name="father_occupation" id="father_occupation" value="{{ old('father_occupation', $student->father_occupation ?? '') }}" class="form-control">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Qualification</label>
                                    <input type="text" name="father_qualification" class="form-control" value="{{ old('father_qualification', $student->father_qualification ?? '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Aadhaar No.</label>
                                    <input type="text" name="father_aadhaar" class="form-control" value="{{ old('father_aadhaar', $student->father_aadhaar ?? '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Annual Income</label>
                                    <input type="text" name="father_annual_income" class="form-control" value="{{ old('father_annual_income', $student->father_annual_income ?? '') }}">
                                </div>
                            </div>
                            <div class="photo-upload-box mb-4">
                                <div class="row align-items-center">
                                    <div class="col-md-6 form-group mb-0">
                                        <label>Father Photo</label>
                                        <x-adminlte-input-file name="father_photo" id="father_photo_upload" igroup-size="sm" placeholder="Choose photo..." accept="image/*" />
                                        <button type="button" class="btn btn-sm tpl-btn-ghost mt-2 js-webcam-open"
                                                data-target="father_photo_upload" data-title="Father Photo" data-filename="father-photo">
                                            <i class="fas fa-camera mr-1"></i> Take with Webcam
                                        </button>
                                    </div>
                                    <div class="col-md-6 text-center">
                                        <div id="father_photo_preview_container">
                                            @isset($student)
                                                @if($student->father_photo)
                                                <img src="{{ \App\Support\Media::url($student->father_photo) }}" id="father_photo_preview" alt="Father Photo" class="photo-circle">
                                                @else
                                                <img src="" id="father_photo_preview" alt="Preview" class="photo-circle d-none">
                                                @endif
                                            @else
                                                <img src="" id="father_photo_preview" alt="Preview" class="photo-circle d-none">
                                            @endisset
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Mother Details --}}
                            <div class="sub-section-header sub-danger"><i class="fas fa-female"></i> Mother Details</div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Mother Name</label>
                                    <input type="text" name="mother_name" id="mother_name" class="form-control" value="{{ old('mother_name', $student->mother_name ?? '') }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Middle Name</label>
                                    <input type="text" name="mother_middle_name" class="form-control" value="{{ old('mother_middle_name', $student->mother_middle_name ?? '') }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Mother Phone</label>
                                    <input type="text" name="mother_phone" id="mother_phone" class="form-control" value="{{ old('mother_phone', $student->mother_phone ?? '') }}" data-live-check="parent_phone">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Occupation</label>
                                    <input type="text" name="mother_occupation" id="mother_occupation" value="{{ old('mother_occupation', $student->mother_occupation ?? '') }}" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Qualification</label>
                                    <input type="text" name="mother_qualification" class="form-control" value="{{ old('mother_qualification', $student->mother_qualification ?? '') }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Aadhaar No.</label>
                                    <input type="text" name="mother_aadhaar" class="form-control" value="{{ old('mother_aadhaar', $student->mother_aadhaar ?? '') }}">
                                </div>
                            </div>
                            <div class="photo-upload-box mb-4">
                                <div class="row align-items-center">
                                    <div class="col-md-6 form-group mb-0">
                                        <label>Mother Photo</label>
                                        <x-adminlte-input-file name="mother_photo" id="mother_photo_upload" igroup-size="sm" placeholder="Choose photo..." accept="image/*" />
                                        <button type="button" class="btn btn-sm tpl-btn-ghost mt-2 js-webcam-open"
                                                data-target="mother_photo_upload" data-title="Mother Photo" data-filename="mother-photo">
                                            <i class="fas fa-camera mr-1"></i> Take with Webcam
                                        </button>
                                    </div>
                                    <div class="col-md-6 text-center">
                                        <div id="mother_photo_preview_container">
                                            @isset($student)
                                                @if($student->mother_photo)
                                                <img src="{{ \App\Support\Media::url($student->mother_photo) }}" id="mother_photo_preview" alt="Mother Photo" class="photo-circle">
                                                @else
                                                <img src="" id="mother_photo_preview" alt="Preview" class="photo-circle d-none">
                                                @endif
                                            @else
                                                <img src="" id="mother_photo_preview" alt="Preview" class="photo-circle d-none">
                                            @endisset
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Other Guardian --}}
                            <div class="form-group bg-light p-3 border rounded">
                                <label>Parent Account Login Email</label>
                                <input type="email" name="parent_email" id="parent_email" class="form-control" value="{{ old('parent_email', $student->parent_email ?? '') }}" data-live-check="parent_email">
                                <small class="text-muted">Used for the Parent Portal Login.</small>
                            </div>

                            <div id="other_guardian_details" style="{{ old('guardian_is', $student->guardian_is ?? '') == 'other' ? '' : 'display: none;' }}" class="mt-4">
                                <div class="sub-section-header sub-info"><i class="fas fa-user-circle"></i> Other Guardian Details</div>
                                <div class="row">
                                    <div class="col-md-3 form-group">
                                        <label>Name <span class="text-danger">*</span></label>
                                        <input type="text" name="guardian_name" class="form-control" value="{{ old('guardian_name', $student->guardian_name ?? '') }}">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Relation <span class="text-danger">*</span></label>
                                        <input type="text" name="guardian_relation" class="form-control" value="{{ old('guardian_relation', $student->guardian_relation ?? '') }}">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Phone <span class="text-danger">*</span></label>
                                        <input type="text" name="guardian_phone" class="form-control" value="{{ old('guardian_phone', $student->guardian_phone ?? '') }}">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Occupation</label>
                                        <input type="text" name="guardian_occupation" class="form-control" value="{{ old('guardian_occupation', $student->guardian_occupation ?? '') }}">
                                    </div>
                                </div>
                            </div>
                            
                            {{-- Emergency Contact --}}
                            <div class="sub-section-header sub-warning"><i class="fas fa-phone-alt"></i> Emergency Contact</div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Emergency Contact Name</label>
                                    <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $student->emergency_contact_name ?? '') }}">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Emergency Contact Phone</label>
                                    <input type="text" name="emergency_contact_phone" class="form-control" value="{{ old('emergency_contact_phone', $student->emergency_contact_phone ?? '') }}">
                                </div>
                            </div>
                            
                            {{-- Addresses --}}
                            <div class="sub-section-header sub-secondary"><i class="fas fa-map-marker-alt"></i> Address</div>
                            <div class="form-group">
                                <label>Guardian Address</label>
                                <textarea name="guardian_address" class="form-control" rows="2">{{ old('guardian_address', $student->guardian_address ?? '') }}</textarea>
                            </div>
                            <div class="form-group mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="copy_address_checkbox">
                                    <label class="form-check-label font-weight-bold" for="copy_address_checkbox">Permanent Address is same as Guardian Address</label>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Current Address</label>
                                    <textarea name="current_address" id="current_address" class="form-control" rows="3">{{ old('current_address', $student->current_address ?? '') }}</textarea>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Permanent Address</label>
                                    <textarea name="permanent_address" id="permanent_address" class="form-control" rows="3">{{ old('permanent_address', $student->permanent_address ?? '') }}</textarea>
                                </div>
                            </div>

                        </div>

                        {{-- Wizard Actions --}}
                        <div class="wizard-actions">
                            <button type="button" class="btn btn-light btn-prev px-4 border"><i class="fas fa-arrow-left mr-1"></i> Previous</button>
                            <button type="button" class="btn tpl-btn-primary btn-next px-4">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>


                    {{-- ========================================== --}}
                    {{-- TAB 4: HEALTH & BANK --}}
                    {{-- ========================================== --}}
                    <div class="tab-pane fade" id="v-pills-health" role="tabpanel">
                        <h5 class="section-header header-danger"><i class="fas fa-heartbeat"></i> Health & Medical Info</h5>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Height (cm)</label>
                                <input type="text" name="height" class="form-control" value="{{ old('height', $student->height ?? '') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Weight (kg)</label>
                                <input type="text" name="weight" class="form-control" value="{{ old('weight', $student->weight ?? '') }}">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>Medical History / Allergies</label>
                                <textarea name="medical_history" class="form-control" rows="3" placeholder="Enter any medical history, allergies, or special requirements">{{ old('medical_history', $student->medical_history ?? '') }}</textarea>
                            </div>
                        </div>

                        <div class="sub-section-header sub-primary" style="margin-top: 2rem;"><i class="fas fa-university"></i> Bank Details</div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Bank Name</label>
                                <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $student->bank_name ?? '') }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Account Number</label>
                                <input type="text" name="bank_account_no" class="form-control" value="{{ old('bank_account_no', $student->bank_account_no ?? '') }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>IFSC Code</label>
                                <input type="text" name="ifsc_code" class="form-control" value="{{ old('ifsc_code', $student->ifsc_code ?? '') }}">
                            </div>
                        </div>

                        {{-- Wizard Actions --}}
                        <div class="wizard-actions">
                            <button type="button" class="btn btn-light btn-prev px-4 border"><i class="fas fa-arrow-left mr-1"></i> Previous</button>
                            <button type="button" class="btn tpl-btn-primary btn-next px-4">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>


                    {{-- ========================================== --}}
                    {{-- TAB 5: FEES & DOCUMENTS --}}
                    {{-- ========================================== --}}
                    <div class="tab-pane fade" id="v-pills-other" role="tabpanel">
                        <h5 class="section-header header-warning"><i class="fas fa-money-bill-wave"></i> Assign Fee Groups</h5>
                        <div class="d-flex align-items-center mb-3">
                            <div class="input-group input-group-sm" style="max-width: 320px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                </div>
                                <input type="text" class="form-control" id="fee-group-search" placeholder="Search fee groups...">
                            </div>
                            <div class="ml-auto">
                                <button type="button" class="btn tpl-btn-ghost btn-sm mr-1" id="fee-select-all"><i class="fas fa-check-double mr-1"></i>Select All</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="fee-deselect-all"><i class="fas fa-times mr-1"></i>Clear All</button>
                            </div>
                        </div>

                        <div class="row mb-4" id="fee-group-list">
                            @forelse($feeGroups as $group)
                            <div class="col-md-6 mb-2 fee-group-col" data-name="{{ strtolower($group->name) }}">
                                <div class="fee-group-item custom-control custom-checkbox">
                                    <input class="custom-control-input fee-group-checkbox" type="checkbox" name="fee_group_ids[]" value="{{ $group->id }}" id="fee_group_{{ $group->id }}" @if(isset($assignedFeeGroupIds) && in_array($group->id, $assignedFeeGroupIds)) checked @endif>
                                    <label class="custom-control-label" for="fee_group_{{ $group->id }}">{{ $group->name }}</label>
                                </div>
                            </div>
                            @empty
                            <div class="col-md-12">
                                <p class="text-info">No fee groups found. <a href="{{ route('school.fee-groups.create') }}">Create one</a>.</p>
                            </div>
                            @endforelse
                        </div>
                        <p class="text-muted small mb-0" id="fee-group-count">{{ $feeGroups->count() }} fee group(s) available</p>

                        @if($customFields->count() > 0)
                        <div class="sub-section-header sub-info" style="margin-top: 2rem;"><i class="fas fa-list-alt"></i> Additional Details</div>
                        <div class="row">
                            @foreach($customFields as $field)
                            <div class="col-md-6 form-group">
                                <label>{{ $field->name }} @if($field->is_required)<span class="text-danger">*</span>@endif</label>
                                @php
                                $fieldName = 'custom_fields[' . $field->id . ']';
                                $fieldValue = old('custom_fields.' . $field->id, $customFieldValues[$field->id] ?? '');
                                @endphp
                                @if($field->type == 'textarea')
                                    <textarea name="{{ $fieldName }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>{{ $fieldValue }}</textarea>
                                @elseif($field->type == 'dropdown')
                                    <select name="{{ $fieldName }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>
                                        <option value="">Select {{ $field->name }}</option>
                                        @if(is_array($field->options))
                                            @foreach($field->options as $option)
                                                <option value="{{ $option }}" {{ $fieldValue == $option ? 'selected' : '' }}>{{ $option }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                @elseif($field->type == 'file')
                                    <input type="file" name="{{ $fieldName }}" class="form-control-file" {{ $field->is_required && !$fieldValue ? 'required' : '' }}>
                                    @if($fieldValue)
                                        <small class="form-text text-muted mt-1">
                                            Current: <a href="{{ \App\Support\Media::url($fieldValue) }}" target="_blank">View File</a>
                                        </small>
                                    @endif
                                @else
                                    <input type="{{ $field->type }}" name="{{ $fieldName }}" value="{{ $fieldValue }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <div class="sub-section-header sub-secondary" style="margin-top: 2rem;"><i class="fas fa-folder-open"></i> Upload Documents</div>
                        <div class="bg-light p-3 border rounded">
                            @isset($student)
                                @if($student->documents->isNotEmpty())
                                <p class="font-weight-bold">Existing Documents:</p>
                                <ul class="list-group list-group-flush mb-4 shadow-sm" id="existing-documents-list">
                                    @foreach($student->documents as $document)
                                    <li class="list-group-item d-flex justify-content-between align-items-center py-2" id="doc-row-{{ $document->id }}">
                                        <a href="{{ \App\Support\Media::url($document->file_path) }}" target="_blank"><i class="fas fa-file-alt mr-2 text-primary"></i> {{ $document->name }}</a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-existing-doc-btn"
                                                data-doc-id="{{ $document->id }}"
                                                data-doc-url="{{ route('school.students.documents.destroy', $document->id) }}"
                                                title="Delete Document">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </li>
                                    @endforeach
                                </ul>
                                <p class="font-weight-bold">Upload New Documents:</p>
                                @endif
                            @endisset
                            
                            <table class="table table-sm table-bordered bg-white" id="documents_table">
                                <thead>
                                    <tr>
                                        <th>Document Name (e.g. Birth Certificate)</th>
                                        <th>Choose File</th>
                                        <th style="width: 50px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><input type="text" name="documents[0][name]" class="form-control form-control-sm"></td>
                                        <td><x-adminlte-input-file name="documents[0][file]" igroup-size="sm" /></td>
                                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-doc-row"><i class="fas fa-times"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="btn tpl-btn-ghost btn-sm mt-2 font-weight-bold" id="add_doc_row"><i class="fas fa-plus mr-1"></i> Add Document</button>
                        </div>

                        {{-- Wizard Actions - FINAL --}}
                        <div class="wizard-actions">
                            <button type="button" class="btn btn-light btn-prev px-4 border"><i class="fas fa-arrow-left mr-1"></i> Previous</button>
                            {{-- $limitReached is only defined on create; the plan cap is enforced
                                 inside the admission transaction, so block the click up front. --}}
                            <button type="button" class="btn btn-success px-5 shadow-sm font-weight-bold" id="final-submit-btn"
                                    @if(!empty($limitReached)) disabled title="Student limit reached for your plan" @endif>
                                @isset($student) <i class="fas fa-save mr-1"></i> Update Student @else <i class="fas fa-check-circle mr-1"></i> Admit Student @endisset
                            </button>
                        </div>
                    </div>

                </div> {{-- End tab-content --}}
            </div> {{-- End card-body --}}
        </div> {{-- End card --}}
    </div> {{-- End col-md-9 --}}
</div> {{-- End row --}}

<!-- Hidden actual submit button. The wizard handles the click -->
<div class="d-none">
    <button type="submit" id="real-submit-btn">Submit</button>
</div>

{{-- ==========================================================
     Webcam capture — shared by the student / father / mother
     photo fields. The capture is written straight into the
     matching file input, so it travels through exactly the same
     validation and upload path as a chosen file; nothing about
     the server side changes.
     ========================================================== --}}
<div class="modal fade" id="webcamModal" tabindex="-1" role="dialog" aria-labelledby="webcamModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: var(--tpl-primary);">
                <h5 class="modal-title" id="webcamModalLabel"><i class="fas fa-camera mr-2"></i> Take Photo</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="webcam-error" class="alert alert-warning d-none"></div>

                <div id="webcam-stage" class="text-center bg-dark rounded" style="overflow: hidden;">
                    {{-- Mirrored live view: an un-mirrored self-view is disorienting to
                         sit in front of. The capture itself is NOT mirrored, so the
                         saved photo reads the right way round. --}}
                    <video id="webcam-video" autoplay playsinline muted
                           style="max-width: 100%; max-height: 60vh; transform: scaleX(-1);"></video>
                    <img id="webcam-still" alt="Captured photo" class="d-none" style="max-width: 100%; max-height: 60vh;">
                </div>

                <div class="form-group mt-3 mb-0 d-none" id="webcam-device-wrap">
                    <label class="small text-muted mb-1">Camera</label>
                    <select id="webcam-device" class="form-control form-control-sm"></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-light border d-none" id="webcam-retake">
                    <i class="fas fa-redo mr-1"></i> Retake
                </button>
                <button type="button" class="btn tpl-btn-primary" id="webcam-capture">
                    <i class="fas fa-camera mr-1"></i> Capture
                </button>
                <button type="button" class="btn btn-success d-none" id="webcam-use">
                    <i class="fas fa-check mr-1"></i> Use This Photo
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Helper for Live Photo Previews with instant validation
    function bindPhotoPreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;

        // Create a feedback element next to the input's upload box
        var feedbackEl = document.createElement('div');
        feedbackEl.className = 'photo-upload-feedback';
        feedbackEl.style.display = 'none';
        // Insert the feedback element after the input's closest form-group or photo-upload-box
        var parentBox = input.closest('.photo-upload-box') || input.closest('.form-group');
        if (parentBox) {
            parentBox.appendChild(feedbackEl);
        }

        // Keep this list IDENTICAL to the backend rule:
        //   nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048
        // SVG is intentionally excluded — Laravel's `image` rule rejects it by
        // default (XSS hardening), so allowing it here would pass the frontend
        // check but be rejected by the server.
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        var maxSizeBytes = 2 * 1024 * 1024; // 2MB — matches backend |max:2048

        input.addEventListener('change', function(event) {
            var file = event.target.files[0];
            feedbackEl.style.display = 'none';
            feedbackEl.textContent = '';
            feedbackEl.className = 'photo-upload-feedback';

            if (!file) {
                preview.src = '';
                preview.classList.add('d-none');
                return;
            }

            // Validate file type
            if (!file.type.startsWith('image/') || allowedTypes.indexOf(file.type) === -1) {
                feedbackEl.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i> "' + file.name + '" is not a valid image. Allowed formats: JPG, PNG, GIF, WebP, or BMP.';
                feedbackEl.className = 'photo-upload-feedback photo-upload-error';
                feedbackEl.style.display = 'block';
                preview.src = '';
                preview.classList.add('d-none');
                // Clear the file input
                input.value = '';
                // For AdminLTE custom file input, also reset the label text
                var label = input.closest('.input-group') ? input.closest('.input-group').querySelector('.custom-file-label') : null;
                if (label) label.textContent = 'Choose a photo...';
                return;
            }

            // Validate file size
            if (file.size > maxSizeBytes) {
                var sizeMB = (file.size / (1024 * 1024)).toFixed(1);
                feedbackEl.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i> File is too large (' + sizeMB + ' MB). Maximum allowed size is 2 MB.';
                feedbackEl.className = 'photo-upload-feedback photo-upload-error';
                feedbackEl.style.display = 'block';
                preview.src = '';
                preview.classList.add('d-none');
                input.value = '';
                var label = input.closest('.input-group') ? input.closest('.input-group').querySelector('.custom-file-label') : null;
                if (label) label.textContent = 'Choose a photo...';
                return;
            }

            // Valid image — show preview and success feedback
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
            }
            reader.readAsDataURL(file);

            feedbackEl.innerHTML = '<i class="fas fa-check-circle mr-1"></i> ' + file.name + ' — ready to upload';
            feedbackEl.className = 'photo-upload-feedback photo-upload-success';
            feedbackEl.style.display = 'block';
        });
    }

    // ==========================================
    // Webcam capture
    // ==========================================
    // The captured frame is written into the file input the button points at, so
    // it goes through the same size/type validation, the same preview, and the
    // same multipart upload as a file the admin picked from disk. No new
    // endpoint, no base64 field, nothing new on the server.
    (function() {
        var stream = null;
        var targetInputId = null;
        var fileBaseName = 'photo';
        var capturedBlob = null;

        // Long edge of the saved image. A 720p frame at this size lands around
        // 100-200 KB as JPEG — comfortably inside the 2 MB server limit.
        var MAX_EDGE = 800;

        function el(id) { return document.getElementById(id); }

        function showError(message) {
            var box = el('webcam-error');
            box.textContent = message;
            box.classList.remove('d-none');
            el('webcam-stage').classList.add('d-none');
            el('webcam-capture').classList.add('d-none');
        }

        function stopStream() {
            if (!stream) return;
            stream.getTracks().forEach(function(track) { track.stop(); });
            stream = null;
        }

        function resetModal() {
            capturedBlob = null;
            el('webcam-error').classList.add('d-none');
            el('webcam-stage').classList.remove('d-none');
            el('webcam-video').classList.remove('d-none');
            el('webcam-still').classList.add('d-none');
            el('webcam-capture').classList.remove('d-none');
            el('webcam-retake').classList.add('d-none');
            el('webcam-use').classList.add('d-none');
        }

        function start(deviceId) {
            stopStream();

            var constraints = {
                video: deviceId
                    ? { deviceId: { exact: deviceId } }
                    : { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }
            };

            return navigator.mediaDevices.getUserMedia(constraints).then(function(media) {
                stream = media;
                el('webcam-video').srcObject = media;
                return listDevices();
            }).catch(function(error) {
                // Device labels are only readable after permission is granted, so
                // these names are all we get to explain a failure.
                var messages = {
                    NotAllowedError: 'Camera access was blocked. Allow camera permission for this site in your browser, then try again.',
                    NotFoundError: 'No camera was found on this computer. Connect one, or choose a photo file instead.',
                    NotReadableError: 'The camera is already in use by another application. Close it and try again.',
                    OverconstrainedError: 'That camera could not be started. Pick a different one from the list.'
                };
                showError(messages[error.name] || 'The camera could not be started. Please choose a photo file instead.');
            });
        }

        /** Offer a picker only when there is an actual choice to make. */
        function listDevices() {
            if (!navigator.mediaDevices.enumerateDevices) return;

            return navigator.mediaDevices.enumerateDevices().then(function(devices) {
                var cameras = devices.filter(function(d) { return d.kind === 'videoinput'; });
                if (cameras.length < 2) return;

                var select = el('webcam-device');
                var current = stream && stream.getVideoTracks()[0]
                    ? stream.getVideoTracks()[0].getSettings().deviceId
                    : null;

                select.innerHTML = '';
                cameras.forEach(function(camera, index) {
                    var option = new Option(camera.label || ('Camera ' + (index + 1)), camera.deviceId);
                    if (camera.deviceId === current) option.selected = true;
                    select.add(option);
                });

                el('webcam-device-wrap').classList.remove('d-none');
            });
        }

        function capture() {
            var video = el('webcam-video');
            if (!video.videoWidth) return;

            var scale = Math.min(1, MAX_EDGE / Math.max(video.videoWidth, video.videoHeight));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);

            // Drawn un-mirrored on purpose — the preview is flipped for comfort,
            // but an ID photo with reversed text on a uniform badge is wrong.
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            el('webcam-still').src = canvas.toDataURL('image/jpeg', 0.9);
            el('webcam-still').classList.remove('d-none');
            el('webcam-video').classList.add('d-none');
            el('webcam-capture').classList.add('d-none');
            el('webcam-retake').classList.remove('d-none');
            el('webcam-use').classList.remove('d-none');

            // toBlob is async — keep "Use This Photo" disabled until the file
            // actually exists, so an eager click can't quietly do nothing.
            el('webcam-use').disabled = true;
            canvas.toBlob(function(blob) {
                capturedBlob = blob;
                el('webcam-use').disabled = false;
            }, 'image/jpeg', 0.9);
        }

        function useCapture() {
            var input = el(targetInputId);
            if (!capturedBlob || !input) return;

            var file = new File([capturedBlob], fileBaseName + '-' + Date.now() + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            // DataTransfer is the only way to put a File into an <input type=file>.
            var transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;

            // AdminLTE's custom file input shows the name from its own label.
            var label = input.closest('.input-group')
                ? input.closest('.input-group').querySelector('.custom-file-label')
                : null;
            if (label) label.textContent = file.name;

            // Hand off to the existing validation + preview binding.
            input.dispatchEvent(new Event('change', { bubbles: true }));

            $('#webcamModal').modal('hide');
        }

        document.addEventListener('DOMContentLoaded', function() {
            var supported = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);

            document.querySelectorAll('.js-webcam-open').forEach(function(button) {
                if (!supported) {
                    // getUserMedia needs a secure context — https, or localhost in
                    // development. Say why rather than showing a button that
                    // silently does nothing.
                    button.disabled = true;
                    button.title = window.isSecureContext
                        ? 'This browser does not support camera capture.'
                        : 'Camera capture needs a secure (https) connection.';
                    return;
                }

                button.addEventListener('click', function() {
                    targetInputId = button.getAttribute('data-target');
                    fileBaseName = button.getAttribute('data-filename') || 'photo';
                    el('webcamModalLabel').innerHTML = '<i class="fas fa-camera mr-2"></i>';
                    el('webcamModalLabel').append(button.getAttribute('data-title') || 'Take Photo');

                    resetModal();
                    $('#webcamModal').modal('show');
                    start(null);
                });
            });

            if (!supported) return;

            el('webcam-capture').addEventListener('click', capture);
            el('webcam-use').addEventListener('click', useCapture);
            el('webcam-retake').addEventListener('click', resetModal);
            el('webcam-device').addEventListener('change', function() {
                resetModal();
                start(this.value);
            });

            // Releasing the camera when the dialog closes is not optional — the
            // light staying on after "Cancel" reads as the app spying.
            $('#webcamModal').on('hidden.bs.modal', function() {
                stopStream();
                el('webcam-video').srcObject = null;
                capturedBlob = null;
            });
        });
    })();

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Previews
        bindPhotoPreview('photo_upload', 'photo_preview');
        bindPhotoPreview('father_photo_upload', 'father_photo_preview');
        bindPhotoPreview('mother_photo_upload', 'mother_photo_preview');

        // ==========================================
        // Wizard & Progress Bar Logic
        // ==========================================
        const steps = ['#v-pills-academic-tab', '#v-pills-personal-tab', '#v-pills-parents-tab', '#v-pills-health-tab', '#v-pills-other-tab'];
        
        function updateProgress(index) {
            let percent = ((index + 1) / steps.length) * 100;
            $('#form-progress-bar').css('width', percent + '%').attr('aria-valuenow', percent);
            $('#v-pills-tab .nav-link').removeClass('active');
            $(steps[index]).addClass('active');
        }

        // Navigate via Next Button
        $('.btn-next').click(function(e) {
            e.preventDefault();
            let activeTab = $('#v-pills-tab .active');
            let index = steps.indexOf('#' + activeTab.attr('id'));
            let currentPane = $($(activeTab).attr('href'));
            
            // Validate the current pane
            let isValid = true;
            currentPane.find('input[required], select[required], textarea[required]').each(function() {
                if (!this.checkValidity()) {
                    isValid = false;
                    this.reportValidity(); // Show native browser warning
                    return false; // Break loop
                }
            });

            if (!isValid) return;

            // Don't let a known-blocking field scroll off behind the admin — a
            // taken admission number found on step 1 has to be dealt with there.
            var $blockedHere = currentPane.find('[data-live-check]').filter(function() {
                var key = $(this).attr('id') || $(this).attr('name');
                return window.pwFieldState[key] === 'taken' && isFieldActive($(this));
            }).first();

            if ($blockedHere.length) {
                goToField($blockedHere);
                return;
            }

            if (index < steps.length - 1) {
                $(steps[index + 1]).tab('show');
                updateProgress(index + 1);
                $('html, body').animate({ scrollTop: $(".content-header").offset().top }, 300);
            }
        });

        // Navigate via Previous Button
        $('.btn-prev').click(function(e) {
            e.preventDefault();
            let activeTab = $('#v-pills-tab .active');
            let index = steps.indexOf('#' + activeTab.attr('id'));
            if (index > 0) {
                $(steps[index - 1]).tab('show');
                updateProgress(index - 1);
                $('html, body').animate({ scrollTop: $(".content-header").offset().top }, 300);
            }
        });

        // Allow click on left tabs to also update progress bar
        $('#v-pills-tab a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
            let index = steps.indexOf('#' + $(e.target).attr('id'));
            updateProgress(index);
        });

        // Final Submit Button Click
        $('#final-submit-btn').click(function(e) {
            e.preventDefault();
            
            let form = $(this).closest('form');
            let firstInvalidField = null;

            // Check the constraints of ALL controls in the ENTIRE form — not just
            // [required] ones. Optional fields can still be invalid (e.g. a
            // type="email" / pattern / number field with a malformed value). If we
            // only checked [required], native submit would later choke on such a
            // field while it sits in a hidden tab and throw the un-recoverable
            // "An invalid form control ... is not focusable" error.
            form.find('input, select, textarea').each(function() {
                if (this.willValidate && !this.checkValidity()) {
                    if (!firstInvalidField) {
                        firstInvalidField = this;
                    }
                }
            });

            if (firstInvalidField) {
                // We found an invalid field!
                let pane = $(firstInvalidField).closest('.tab-pane');
                if (pane.length) {
                    let paneId = pane.attr('id');
                    let targetTab = $('#v-pills-tab a[href="#' + paneId + '"]');
                    
                    // If the field is in a hidden tab, switch to it
                    if (!targetTab.hasClass('active')) {
                        targetTab.tab('show');
                        let index = steps.indexOf('#' + targetTab.attr('id'));
                        if(index !== -1) updateProgress(index);
                        
                        // Wait a tiny bit for the tab to become visible before reporting validity
                        setTimeout(function() {
                            firstInvalidField.focus();
                            firstInvalidField.reportValidity();
                        }, 250);
                        return false;
                    }
                }
                
                // If it's already visible or no pane found, just report validity
                firstInvalidField.focus();
                firstInvalidField.reportValidity();
                return false;
            }

            // Native constraints pass — now the live checks get their say. The
            // admin has been filling five steps, so values that were free when
            // they were typed may have been taken by another admin since:
            // re-run the volatile ones and only submit on a clean answer.
            var $btn = $(this);
            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Checking…');

            revalidateVolatileFields().always(function() {
                $btn.prop('disabled', false).html(originalHtml);

                var $blocked = firstBlockedField();
                if ($blocked) {
                    goToField($blocked);
                    return;
                }

                submitForm($btn, originalHtml);
            });
        });

        /**
         * Post the form over fetch so a rejected submit never navigates away.
         *
         * A redirect-back loses every uploaded file — browsers cannot restore a
         * file input — so an error on step 5 used to mean re-attaching the photo
         * and every document. Staying on the page keeps the uploads, the tab
         * position and the scroll intact; only the messages change.
         */
        function submitForm($btn, originalHtml) {
            var form = $btn.closest('form')[0];
            var formData = new FormData(form);

            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving…');

            fetch(form.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function(response) {
                return response.json()
                    .catch(function() { return {}; })
                    .then(function(payload) { return { status: response.status, payload: payload }; });
            }).then(function(result) {
                if (result.status >= 200 && result.status < 300 && result.payload.redirect) {
                    // Success still goes through the normal redirect + flash.
                    window.location = result.payload.redirect;
                    return;
                }

                $btn.prop('disabled', false).html(originalHtml);

                if (result.status === 422) {
                    applyServerErrors(result.payload.errors || {}, result.payload.message);
                    return;
                }

                if (result.status === 419) {
                    // Session expired — a reload is the only honest fix, and the
                    // admin must be told before their work disappears.
                    showFormAlert('Your session expired. Open this page again in a new tab and re-enter the admission — this tab can no longer save.');
                    return;
                }

                showFormAlert(result.payload.message || 'Could not save. Please try again.');
            }).catch(function() {
                // Network or CORS failure: fall back to a normal submit rather
                // than leaving the admin with a dead button.
                $btn.prop('disabled', false).html(originalHtml);
                $('#real-submit-btn').click();
            });
        }

        /** Paint a 422 onto the fields, exactly like a redirect-back used to. */
        function applyServerErrors(errors, message) {
            $('.pw-field-error').remove();
            $('.is-invalid').removeClass('is-invalid');
            $('.pw-invalid').removeClass('pw-invalid');

            var fields = Object.keys(errors);

            fields.forEach(function(field) {
                markFieldInvalid(field, errors[field][0]);
            });

            renderErrorSummary(errors, message);
            refreshTabBadges();

            var $first = $('.is-invalid').first();
            if ($first.length) {
                goToField($first);
            } else {
                showFormAlert(message || 'Could not save. Please try again.');
            }
        }

        /** Rebuild the top-of-page summary so its links keep working. */
        function renderErrorSummary(errors, message) {
            var $summary = $('#student-form-errors');
            if (!$summary.length) {
                $summary = $('<div class="alert alert-danger shadow-sm" id="student-form-errors"></div>')
                    .insertBefore($('#final-submit-btn').closest('form'));
            }

            var count = 0;
            Object.keys(errors).forEach(function(field) { count += errors[field].length; });

            $('#student-form-alert').hide();
            $summary.empty().show();
            $('<p class="mb-2"><strong></strong></p>').find('strong')
                .html('<i class="fas fa-exclamation-triangle mr-1"></i>')
                .append(document.createTextNode(
                    count
                        ? 'Please fix ' + count + ' ' + (count === 1 ? 'problem' : 'problems') + ' below — nothing has been saved yet.'
                        : (message || 'Nothing has been saved yet.')
                ))
                .end().appendTo($summary);

            var $list = $('<ul class="mb-0 pl-3"></ul>').appendTo($summary);
            Object.keys(errors).forEach(function(field) {
                errors[field].forEach(function(text) {
                    $('<li></li>').append(
                        $('<a href="javascript:void(0)" class="js-error-jump text-danger font-weight-bold"></a>')
                            .attr('data-field', field)
                            .text(text)
                    ).appendTo($list);
                });
            });

            $('html, body').animate({ scrollTop: Math.max($summary.offset().top - 120, 0) }, 300);
        }

        /** A page-level message for failures that belong to no single field. */
        function showFormAlert(text) {
            var $alert = $('#student-form-alert');
            if (!$alert.length) {
                $alert = $('<div class="alert alert-danger shadow-sm" id="student-form-alert"></div>')
                    .insertBefore($('#final-submit-btn').closest('form'));
            }

            $('#student-form-errors').hide();
            $alert.empty()
                .append('<i class="fas fa-exclamation-triangle mr-1"></i>')
                .append(document.createTextNode(text))
                .show();

            $('html, body').animate({ scrollTop: Math.max($alert.offset().top - 120, 0) }, 300);
        }

        // ==========================================
        // Server-side validation errors → inline, per-field, on the right tab
        // ==========================================
        // The submit round-trip re-renders the whole form, so without this the
        // admin gets a list of messages at the top and has to hunt for the
        // offending field across five tabs — which always reopen on step 1.
        var serverErrors = @json($errors->getMessages(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        // Laravel error keys are dotted (custom_fields.5, documents.0.file) while
        // the inputs are bracketed (custom_fields[5]).
        function fieldSelector(field) {
            var parts = String(field).split('.');
            var name = parts.shift();
            parts.forEach(function(part) { name += '[' + part + ']'; });
            return '[name="' + name.replace(/"/g, '\\"') + '"]';
        }

        function markFieldInvalid(field, message) {
            var $el = $(fieldSelector(field)).first();
            if (!$el.length) return;

            $el.addClass('is-invalid');

            var $group = $el.closest('.form-group');
            if (!$group.length) $group = $el.parent();
            $group.addClass('pw-invalid');

            if (!$group.find('.pw-field-error').length) {
                // Build with .text() — never concatenate a server string into HTML.
                var $msg = $('<div class="pw-field-error"></div>').text(message);
                $msg.prepend('<i class="fas fa-exclamation-circle mr-1"></i>');
                $group.append($msg);
            }
        }

        function goToField($el) {
            if (!$el || !$el.length) return;

            var $pane = $el.closest('.tab-pane');
            if ($pane.length) {
                var $tab = $('#v-pills-tab a[href="#' + $pane.attr('id') + '"]');
                if ($tab.length && !$tab.hasClass('active')) {
                    $tab.tab('show');
                    var index = steps.indexOf('#' + $tab.attr('id'));
                    if (index !== -1) updateProgress(index);
                }
            }

            // Let the tab finish showing before measuring/focusing.
            setTimeout(function() {
                if (!$el.is(':visible')) return;
                $('html, body').animate({ scrollTop: Math.max($el.offset().top - 140, 0) }, 300);
                $el.trigger('focus');
            }, 250);
        }

        if (Object.keys(serverErrors).length) {
            Object.keys(serverErrors).forEach(function(field) {
                markFieldInvalid(field, serverErrors[field][0]);
            });

            // Badge each step with its problem count so an issue on step 3 is
            // visible from step 1. Live verdicts refresh the same badges.
            refreshTabBadges();

            // .first() on a class selector returns document order, so this is the
            // topmost failing field, not just the first key the server sent.
            goToField($('.is-invalid').first());
        }

        // Clear the marker as soon as the admin edits the field.
        $(document).on('input change', '.is-invalid', function() {
            var $el = $(this);
            $el.removeClass('is-invalid');
            $el.closest('.form-group').removeClass('pw-invalid').find('.pw-field-error').remove();
        });

        // Each line of the error summary jumps to its field.
        $(document).on('click', '.js-error-jump', function() {
            goToField($(fieldSelector($(this).attr('data-field'))).first());
        });

        // ==========================================
        // Live field checks (AJAX) — see docs/admission-form-live-validation-plan.md
        // ==========================================
        // Every verdict comes from the same server-side checker the submit-time
        // validation uses, so a field that turns green here will be accepted.
        // window.pwFieldState is read by the submit gate (Phase 2).
        var liveCheckUrl = '{{ route('school.students.field-check') }}';
        var ignoreStudentId = '{{ isset($student) ? $student->id : '' }}';
        var checkTimers = {};
        var checkRequests = {};
        window.pwFieldState = {};

        function liveFeedbackEl($input) {
            var $group = $input.closest('.form-group');
            if (!$group.length) $group = $input.parent();

            var $el = $group.find('.pw-live-feedback');
            if (!$el.length) {
                $el = $('<div class="pw-live-feedback"></div>');
                $group.append($el);
            }
            return $el;
        }

        // A quiet green confirmation is worth it where the admin is actively
        // worried about a clash; silence elsewhere (an unknown phone is not news).
        var okMessages = {
            admission_no:  'Available',
            student_email: 'Available',
            parent_email:  'Available',
            biometric_id:  'Available',
            roll_no:       'Not used in this class yet'
        };

        function renderVerdict($input, verdict) {
            var $group = $input.closest('.form-group');
            var $el = liveFeedbackEl($input);
            var field = $input.attr('data-live-check');

            $group.removeClass('pw-live-ok pw-live-taken pw-live-warn');
            $el.removeClass('is-checking is-ok is-taken is-warn is-info').empty();

            if (!verdict || verdict.status === 'ok') {
                if (verdict && okMessages[field] && $.trim($input.val() || '')) {
                    $el.addClass('is-ok').show()
                        .html('<i class="fas fa-check-circle mr-1"></i>' + okMessages[field]);
                    $group.addClass('pw-live-ok');
                } else {
                    $el.hide();
                }
                refreshTabBadges();
                return;
            }

            // A live verdict is fresher than the message the last submit left
            // behind, and it comes with a fix button — so it replaces it.
            $group.find('.pw-field-error').remove();
            $group.removeClass('pw-invalid');
            $input.removeClass('is-invalid');

            var icons = {
                taken: 'fa-times-circle',
                warn:  'fa-exclamation-triangle',
                info:  'fa-info-circle'
            };

            $el.addClass('is-' + verdict.status).show();
            $group.addClass('pw-live-' + verdict.status);

            var $line = $('<div></div>').text(verdict.message || '');
            $line.prepend('<i class="fas ' + (icons[verdict.status] || 'fa-info-circle') + ' mr-1"></i>');
            $el.append($line);

            if (verdict.suggestion) {
                $('<button type="button" class="btn btn-sm tpl-btn-ghost pw-live-action"></button>')
                    .text(verdict.suggestion.label)
                    .on('click', function() {
                        $input.val(verdict.suggestion.value).trigger('input');
                    })
                    .appendTo($el);
            }

            if (verdict.action && verdict.action.type === 'link_sibling') {
                $('<button type="button" class="btn btn-sm btn-info pw-live-action"></button>')
                    .html('<i class="fas fa-link mr-1"></i>')
                    .append(document.createTextNode(verdict.action.label))
                    .on('click', function() {
                        linkExistingParent(verdict.action.parent_id, verdict.action.text);
                    })
                    .appendTo($el);
            }

            refreshTabBadges();
        }

        // Flip the form to "Link to Existing Parent" and preselect that parent.
        function linkExistingParent(parentId, label) {
            var $selector = $('#existing_parent_selector');
            if (!$selector.find('option[value="' + parentId + '"]').length) {
                $selector.append(new Option(label, parentId, true, true));
            }
            $selector.val(String(parentId)).trigger('change');

            $('#parent_existing').prop('checked', true).trigger('change');
            $('html, body').animate({
                scrollTop: Math.max($('#existing_parent_section').offset().top - 140, 0)
            }, 300);
        }

        // Extra context each check needs beyond its own value.
        function checkParams(field, $input) {
            var params = { field: field, value: $input.val() };

            if (ignoreStudentId) params.ignore_student_id = ignoreStudentId;

            if (field === 'admission_no') {
                params.student_email = $('#student_email').val();
            } else if (field === 'roll_no') {
                params.class_id = $('#school_class_id').length
                    ? $('#school_class_id').val()
                    : $('input[name="school_class_id"]').val();
                params.section_id = $('#section_id').length
                    ? $('#section_id').val()
                    : $('input[name="section_id"]').val();
            } else if (field === 'parent_phone') {
                params.parent_email = $('#parent_email').val();
                // Only the father's number becomes the parent login (P{digits}),
                // so a platform-wide clash is meaningless for the mother's.
                params.derives_login = $input.attr('id') === 'father_phone' ? 1 : 0;
            } else if (field === 'parent_email') {
                params.parent_type = $('input[name="parent_type"]:checked').val() || 'new';
            } else if (field === 'duplicate_student') {
                params.first_name = $('#first_name').val();
                params.last_name = $('#last_name').val();
                params.date_of_birth = $('#date_of_birth').val();
            }

            return params;
        }

        function runCheck($input) {
            var field = $input.attr('data-live-check');
            // Several inputs share one check (father/mother phone), so key the
            // state by the input itself, not by the check name.
            var key = $input.attr('id') || $input.attr('name');

            if (!$.trim($input.val() || '')) {
                window.pwFieldState[key] = 'ok';
                renderVerdict($input, null);
                return $.Deferred().resolve().promise();
            }

            if (checkRequests[key]) checkRequests[key].abort();

            window.pwFieldState[key] = 'checking';
            liveFeedbackEl($input)
                .removeClass('is-ok is-taken is-warn is-info')
                .addClass('is-checking')
                .show()
                .html('<i class="fas fa-spinner fa-spin mr-1"></i>Checking…');

            checkRequests[key] = $.ajax({
                url: liveCheckUrl,
                type: 'GET',
                dataType: 'json',
                data: checkParams(field, $input),
                success: function(verdict) {
                    window.pwFieldState[key] = verdict.status;
                    renderVerdict($input, verdict);
                },
                error: function(xhr, status) {
                    if (status === 'abort') return;
                    // A check that cannot run must never block the admin — the
                    // server still validates on submit.
                    window.pwFieldState[key] = 'ok';
                    renderVerdict($input, null);
                }
            });

            return checkRequests[key];
        }

        /**
         * Will this field actually be submitted?
         *
         * NOT `:visible` — every field on a step the admin isn't looking at sits
         * inside a display:none tab-pane, and those are still very much part of
         * the submission. The only fields that genuinely drop out are the ones in
         * a collapsed block, so test those containers by name. (Their own
         * computed display stays 'block' inside a hidden pane, so this reads the
         * collapse state and nothing else.)
         */
        function isFieldActive($input) {
            var $collapsible = $input.closest('#new_parent_fields, #existing_parent_section, #other_guardian_details');
            return !$collapsible.length || $collapsible.css('display') !== 'none';
        }

        /**
         * The gate. A field is only blocking when the server said `taken` —
         * `warn` is advisory by design (a duplicate roll number is legal) and
         * must never stop an admission.
         */
        function firstBlockedField() {
            var $blocked = null;

            $('[data-live-check]').each(function() {
                var $input = $(this);
                var key = $input.attr('id') || $input.attr('name');

                if (window.pwFieldState[key] === 'taken' && isFieldActive($input) && !$blocked) {
                    $blocked = $input;
                }
            });

            return $blocked;
        }

        /** Re-run the checks whose answer can go stale while the form is open. */
        function revalidateVolatileFields() {
            var pending = [];

            ['#admission_no', '#student_email', '#parent_email', '#father_phone'].forEach(function(selector) {
                var $input = $(selector);
                if ($input.length && isFieldActive($input) && $.trim($input.val() || '')) {
                    clearTimeout(checkTimers[$input.attr('id')]);
                    pending.push(runCheck($input));
                }
            });

            // Also wait on anything else still in flight, so a check that was
            // fired a keystroke before the click still gets to have its say.
            Object.keys(checkRequests).forEach(function(key) {
                var request = checkRequests[key];
                if (request && request.readyState !== 4 && pending.indexOf(request) === -1) {
                    pending.push(request);
                }
            });

            return pending.length ? $.when.apply($, pending) : $.Deferred().resolve().promise();
        }

        /** Count the problems sitting on each step so none of them stay hidden. */
        function refreshTabBadges() {
            $('#v-pills-tab a[data-toggle="pill"]').each(function() {
                var $tab = $(this);
                var $pane = $($tab.attr('href'));
                var count = $pane.find('.is-invalid').length + $pane.find('.pw-live-taken').length;

                $tab.find('.pw-tab-error-count').remove();
                if (count) {
                    $tab.append('<span class="pw-tab-error-count">' + count + '</span>');
                }
            });
        }

        function scheduleCheck($input) {
            var key = $input.attr('id') || $input.attr('name');
            clearTimeout(checkTimers[key]);
            checkTimers[key] = setTimeout(function() { runCheck($input); }, 400);
        }

        $(document).on('input change', '[data-live-check]', function() {
            scheduleCheck($(this));
        });

        // Values these checks depend on live in other fields, so re-run when
        // those change (a roll number is only a duplicate within its class).
        $(document).on('change', '#school_class_id, #section_id', function() {
            if ($.trim($('#roll_no').val() || '')) scheduleCheck($('#roll_no'));
        });
        $(document).on('input', '#first_name, #last_name', function() {
            if ($('#date_of_birth').val()) scheduleCheck($('#date_of_birth'));
        });

        // Sweep the prefilled values only when we came back from a rejected
        // submit — that is when the admin needs to know what is wrong without
        // touching anything. A fresh create has nothing filled, and an edit
        // screen is showing data that already saved once, so sweeping there
        // would just be several queries per page load for no news.
        if (Object.keys(serverErrors).length) {
            $('[data-live-check]').each(function() {
                if ($.trim($(this).val() || '')) runCheck($(this));
            });
        }

        // ==========================================
        // Fee Group Search & Select/Deselect All
        // ==========================================
        $('#fee-group-search').on('keyup', function() {
            let query = $(this).val().toLowerCase().trim();
            let visible = 0;
            $('.fee-group-col').each(function() {
                let name = $(this).data('name');
                if (name.indexOf(query) > -1) {
                    $(this).show();
                    visible++;
                } else {
                    $(this).hide();
                }
            });
            $('#fee-group-count').text(visible + ' fee group(s) ' + (query ? 'matching' : 'available'));
        });

        $('#fee-select-all').click(function(e) {
            e.preventDefault();
            $('.fee-group-col:visible .fee-group-checkbox').prop('checked', true);
        });

        $('#fee-deselect-all').click(function(e) {
            e.preventDefault();
            $('.fee-group-col:visible .fee-group-checkbox').prop('checked', false);
        });


        // ==========================================
        // AJAX & Form Logic 
        // ==========================================
        $('#btn-generate-admission').click(function() {
            let btn = $(this);
            let originalHtml = btn.html();
            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: "{{ route('school.students.generate-numbers') }}",
                type: "GET",
                data: { type: 'admission' },
                success: function(response) {
                    if (response.admission_no) {
                        // 'input' so the live check re-runs on the generated value.
                        $('#admission_no').val(response.admission_no).trigger('input');
                    }
                },
                error: function() {
                    alert('Failed to generate admission number. Please check settings.');
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        });

        $('#btn-generate-roll').click(function() {
            let classId = $('#school_class_id').length ? $('#school_class_id').val() : $('input[name="school_class_id"]').val();
            let sectionId = $('#section_id').length ? $('#section_id').val() : $('input[name="section_id"]').val();

            if (!classId) {
                alert('Please select a @term('class') first to generate a Roll Number.');
                return;
            }

            let btn = $(this);
            let originalHtml = btn.html();
            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: "{{ route('school.students.generate-numbers') }}",
                type: "GET",
                data: { type: 'roll', class_id: classId, section_id: sectionId },
                success: function(response) {
                    if (response.roll_no) {
                        $('#roll_no').val(response.roll_no).trigger('input');
                    }
                },
                error: function() {
                    alert('Failed to generate roll number. Please check settings.');
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        });
        // ==========================================
        // Delete Existing Document (AJAX — avoids nested-form bug)
        // ==========================================
        $(document).on('click', '.delete-existing-doc-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (!confirm('Are you sure you want to delete this document?')) {
                return;
            }

            let btn = $(this);
            let docId = btn.data('doc-id');
            let url = btn.data('doc-url');
            let row = $('#doc-row-' + docId);

            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE'
                },
                success: function() {
                    row.fadeOut(300, function() {
                        $(this).remove();
                        // If no documents left, remove the entire section
                        if ($('#existing-documents-list li').length === 0) {
                            $('#existing-documents-list').prev('p').remove();
                            $('#existing-documents-list').remove();
                        }
                    });
                },
                error: function(xhr) {
                    alert('Failed to delete document. Please try again.');
                    btn.html('<i class="fas fa-trash-alt"></i>').prop('disabled', false);
                }
            });
        });
    });
</script>