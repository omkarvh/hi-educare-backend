@extends('adminlte::page')

@section('title', 'Enter Exam Marks')

@section('content_header')
<h3>Enter Exam Marks</h3>
@stop

@section('content')
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Select Criteria</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('school.exam-marks.entry') }}" id="filter-form">
            <div class="row">
                <div class="col-md-2">
                    <div class="form-group"><label>Exam</label><select name="exam_id" id="exam_id" class="form-control" required>
                            <option value="">Select Exam</option>@foreach($exams as $exam)<option value="{{ $exam->id }}" {{ $selectedExamId == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>@endforeach
                        </select></div>
                </div>
                <div class="col-md-2">
                    <div class="form-group"><label>@term('class')</label><select name="class_id" id="class_id" class="form-control" required>
                            <option value="">Select @term('class')</option>@foreach($classes as $class)<option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>@endforeach
                        </select></div>
                </div>
                <div class="col-md-2">
                    <div class="form-group"><label>@term('section')</label><select name="section_id" id="section_id" class="form-control" required>@if($sections->isNotEmpty()) @foreach($sections as $section)<option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>@endforeach @else<option value="">-- Select @term('class') --</option>@endif</select></div>
                </div>
                <div class="col-md-2">
                    <div class="form-group"><label>@term('subject')</label><select name="subject_id" id="subject_id" class="form-control" required>@if($subjects->isNotEmpty()) <option value="">Select @term('subject')</option> @foreach($subjects as $subject)<option value="{{ $subject->id }}" {{ $selectedSubjectId == $subject->id ? 'selected' : '' }}>{{ $subject->name }} ({{ $subject->subject_code }})</option>@endforeach @else<option value="">-- Select @term('section') --</option>@endif</select></div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        @include('school.exams.partials.enrollment_scope_filter', ['scope' => $enrollmentScope ?? 'register'])
                    </div>
                </div>
                <div class="col-md-2 align-self-end">
                    <div class="form-group"><button type="submit" class="btn btn-primary btn-block">Load Students</button></div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($selectedExamId && $selectedClassId && $selectedSectionId && $selectedSubjectId)
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Enter Marks (@term('subject'): {{ optional($subjects->find($selectedSubjectId))->name ?? \App\Models\Subject::find($selectedSubjectId)?->name ?? 'Unknown' }})</h3>
        <div class="card-tools">
            @if($isLocked)
                <span class="badge badge-danger mr-2"><i class="fas fa-lock"></i> Finalised &amp; Locked</span>
            @elseif($isSubmitted)
                <span class="badge badge-warning mr-2"><i class="fas fa-paper-plane"></i> Submitted for review</span>
            @else
                <span class="badge badge-info mr-2">Auto-saving enabled</span>
            @endif
        </div>
    </div>
    <div class="card-body">
        {{-- Finalisation status & actions --}}
        @php($lockParams = ['exam_id' => $selectedExamId, 'class_id' => $selectedClassId, 'section_id' => $selectedSectionId, 'subject_id' => $selectedSubjectId])
        <div class="alert {{ $isLocked ? 'alert-danger' : ($isSubmitted ? 'alert-warning' : 'alert-light border') }} d-flex flex-wrap justify-content-between align-items-center">
            <span>
                @if($isLocked)
                    <i class="fas fa-lock"></i> These marks are <strong>finalised &amp; locked</strong> — read-only until an administrator unlocks them.
                @elseif($isSubmitted)
                    <i class="fas fa-paper-plane"></i> Marks have been <strong>submitted for review</strong>.@if(!$canLock) They are read-only for you.@endif
                @else
                    <i class="fas fa-pen"></i> Marks are <strong>open</strong> for entry.
                @endif
            </span>
            <span>
                @if(!$isLocked)
                    <form method="POST" action="{{ route('school.exam-marks.submit') }}" class="d-inline"
                          onsubmit="return confirm('Submit these marks for review? You will not be able to edit them afterwards.');">
                        @csrf
                        @foreach($lockParams as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-paper-plane"></i> Submit for Review</button>
                    </form>
                @endif
                @if($canLock && !$isLocked)
                    <form method="POST" action="{{ route('school.exam-marks.lock') }}" class="d-inline"
                          onsubmit="return confirm('Finalise and lock these marks? They become read-only for everyone.');">
                        @csrf
                        @foreach($lockParams as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-lock"></i> Finalise &amp; Lock</button>
                    </form>
                @endif
                @if($canLock && $isLocked)
                    <form method="POST" action="{{ route('school.exam-marks.unlock') }}" class="d-inline"
                          onsubmit="return confirm('Unlock these marks for editing?');">
                        @csrf
                        @foreach($lockParams as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <button type="submit" class="btn btn-sm btn-outline-light text-dark border"><i class="fas fa-unlock"></i> Unlock</button>
                    </form>
                @endif
            </span>
        </div>
        {{-- Excel Import/Export Buttons --}}
        <div class="mb-3 d-flex gap-2">
            <a href="{{ route('school.exam-marks.export-template', ['exam_id' => $selectedExamId, 'class_id' => $selectedClassId, 'section_id' => $selectedSectionId, 'subject_id' => $selectedSubjectId, 'include_marks' => 0]) }}"
                class="btn btn-success btn-sm">
                <i class="fas fa-file-excel"></i> Download Template
            </a>
            <a href="{{ route('school.exam-marks.export-template', ['exam_id' => $selectedExamId, 'class_id' => $selectedClassId, 'section_id' => $selectedSectionId, 'subject_id' => $selectedSubjectId, 'include_marks' => 1]) }}"
                class="btn btn-info btn-sm">
                <i class="fas fa-download"></i> Export Marks
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importModal">
                <i class="fas fa-file-upload"></i> Import Marks
            </button>
        </div>

        {{-- Import Modal --}}
        <div class="modal fade" id="importModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-file-upload"></i> Import Marks from Excel</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="importForm" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="importFile">Select Excel File (.xlsx)</label>
                                <input type="file" class="form-control-file" id="importFile" name="file" accept=".xlsx,.xls" required>
                                <small class="form-text text-muted">Use the downloaded template to ensure correct format.</small>
                            </div>
                        </form>
                        <div id="importResult" class="mt-2" style="display:none;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="doImportBtn">
                            <i class="fas fa-upload"></i> Import
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <table class="table table-bordered table-striped" id="marks-table" style="width: 100%;">
            <thead>
                <tr>
                    <th width="30%">Student Name</th>
                    @foreach($distributions as $dist)
                    <th class="text-center">{{ $dist->examType->name }} (Max: {{ $dist->max_marks }})</th>
                    @endforeach
                </tr>
            </thead>
        </table>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    $(document).ready(function() {
        // --- DEPENDENT DROPDOWNS ---
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            var subjectSelect = $('#subject_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            subjectSelect.empty().append('<option value="">-- Select @term('section') --</option>');

            if (classId) {
                var url = '{{ route("school.get-sections", ["class_id" => ":class_id", "scope" => "marks"]) }}'.replace(':class_id', classId);
                $.getJSON(url, function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                    $.each(data, function(key, value) {
                        sectionSelect.append('<option value="' + value.id + '">' + value.name + '</option>');
                    });
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') --</option>');
            }
        });

        $('#section_id').change(function() {
            var sectionId = $(this).val();
            var classId = $('#class_id').val();
            var subjectSelect = $('#subject_id');

            if (sectionId && classId) {
                subjectSelect.empty().append('<option value="">-- Loading... --</option>');
                $.getJSON('{{ route("school.exam-marks.get-subjects") }}', {
                    class_id: classId,
                    section_id: sectionId
                }, function(data) {
                    subjectSelect.empty().append('<option value="">-- Select @term('subject') --</option>');
                    $.each(data, function(key, subject) {
                        subjectSelect.append('<option value="' + subject.id + '">' + subject.name + ' (' + subject.subject_code + ')</option>');
                    });
                }).fail(function() {
                    subjectSelect.empty().append('<option value="">-- Error Loading --</option>');
                });
            } else {
                subjectSelect.empty().append('<option value="">-- Select @term('section') First --</option>');
            }
        });

        // --- DATATABLE IMPLEMENTATION ---
        @if($selectedExamId && $selectedClassId && $selectedSectionId && $selectedSubjectId)
        var table = $('#marks-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("school.exam-marks.data") }}',
                data: {
                    exam_id: '{{ $selectedExamId }}',
                    class_id: '{{ $selectedClassId }}',
                    section_id: '{{ $selectedSectionId }}',
                    subject_id: '{{ $selectedSubjectId }}',
                    enrollment_scope: '{{ $enrollmentScope ?? 'register' }}'
                }
            },
            columns: [{
                    data: 'student_info',
                    name: 'student_info',
                    orderable: true
                },
                @foreach($distributions as $dist) {
                    data: 'dist_{{ $dist->id }}',
                    name: 'dist_{{ $dist->id }}',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                @endforeach
            ],
            pageLength: 50,
            autoWidth: false,
            order: [
                [0, 'asc']
            ],
            drawCallback: function() {
                $('.mark-input').off('keydown').on('keydown', function(e) {
                    if (e.key === "Enter") {
                        e.preventDefault();
                        $(this).blur();
                    }
                });
            }
        });

        // --- AJAX SAVING ---
        $(document).on('change', '.mark-input', function() {
            var input = $(this);
            var studentId = input.data('student-id');
            var distId = input.data('dist-id');
            var marks = input.val();

            input.addClass('border-warning');

            $.ajax({
                url: '{{ route("school.exam-marks.save-ajax") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    student_id: studentId,
                    distribution_id: distId,
                    marks_obtained: marks,
                    attendance: 'present'
                },
                success: function(response) {
                    input.removeClass('border-warning').addClass('is-valid');
                    setTimeout(() => input.removeClass('is-valid'), 1500);
                },
                error: function(xhr) {
                    input.removeClass('border-warning').addClass('is-invalid');
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    }
                }
            });
        });

        $(document).on('change', '.absent-check', function() {
            var checkbox = $(this);
            var studentId = checkbox.data('student-id');
            var distId = checkbox.data('dist-id');
            var isAbsent = checkbox.is(':checked');
            var input = $('input.mark-input[data-student-id="' + studentId + '"][data-dist-id="' + distId + '"]');

            if (isAbsent) {
                input.prop('disabled', true).val('');
            } else {
                input.prop('disabled', false);
            }

            input.addClass('border-warning');

            $.ajax({
                url: '{{ route("school.exam-marks.save-ajax") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    student_id: studentId,
                    distribution_id: distId,
                    marks_obtained: isAbsent ? null : input.val(),
                    attendance: isAbsent ? 'absent' : 'present'
                },
                success: function(response) {
                    input.removeClass('border-warning').addClass('is-valid');
                    setTimeout(() => input.removeClass('is-valid'), 1500);
                },
                error: function(xhr) {
                    input.removeClass('border-warning').addClass('is-invalid');
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    }
                }
            });
        });
        @endif

        // --- EXCEL IMPORT HANDLER ---
        $('#doImportBtn').on('click', function() {
            var formData = new FormData($('#importForm')[0]);
            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Importing...');
            $('#importResult').hide();

            $.ajax({
                url: '{{ route("school.exam-marks.import") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Import');
                    var html = '<div class="alert alert-' + (res.errors && res.errors.length ? 'warning' : 'success') + '">';
                    html += '<strong>' + res.message + '</strong>';
                    if (res.errors && res.errors.length) {
                        html += '<ul class="mt-2 mb-0">';
                        res.errors.forEach(function(e) {
                            html += '<li>' + e + '</li>';
                        });
                        html += '</ul>';
                    }
                    html += '</div>';
                    $('#importResult').html(html).show();
                    toastr.success(res.message);
                    if (typeof table !== 'undefined') table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Import');
                    var msg = xhr.responseJSON ? (xhr.responseJSON.message || 'Import failed.') : 'Server error.';
                    $('#importResult').html('<div class="alert alert-danger">' + msg + '</div>').show();
                    toastr.error(msg);
                }
            });
        });
    });
</script>
<style>
    .mark-input.border-warning {
        border-width: 2px !important;
    }

    .mark-input.is-valid {
        border-color: #28a745 !important;
        box-shadow: 0 0 5px rgba(40, 167, 69, 0.5);
    }

    .mark-input.is-invalid {
        border-color: #dc3545 !important;
    }

    #marks-table_wrapper .dataTables_filter {
        text-align: right;
    }
</style>
@endpush