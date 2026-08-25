@extends('adminlte::page')

@section('title', 'Generate Marksheet')

@section('content_header')
<h3>Generate Marksheet</h3>
@stop

@section('content')
@if(session('success'))<x-adminlte-alert theme="success" title="Success" dismissable>{{ session('success') }}</x-adminlte-alert>@endif
@if(session('error'))<x-adminlte-alert theme="danger" title="Error" dismissable>{{ session('error') }}</x-adminlte-alert>@endif
@if(session('info'))<x-adminlte-alert theme="info" title="Info" dismissable>{{ session('info') }}</x-adminlte-alert>@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Select Criteria</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('school.marksheet.index') }}">
            <div class="row">
                {{-- THE CHANGE: Replaced Exam dropdown with Report Card Setup dropdown --}}
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="report_card_setup_id">Report Card Type</label>
                        <select name="report_card_setup_id" id="report_card_setup_id" class="form-control" required>
                            <option value="">Select Report Card Type</option>
                            @foreach($reportCardSetups as $setup)
                            <option value="{{ $setup->id }}" {{ $selectedSetupId == $setup->id ? 'selected' : '' }}>{{ $setup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="class_id">@term('class')</label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="section_id">@term('section')</label>
                        <select name="section_id" id="section_id" class="form-control" required>
                            @if($sections->isNotEmpty())
                            @foreach($sections as $section)
                            <option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                            @endforeach
                            @else
                            <option value="">-- Select @term('class') First --</option>
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        @include('school.exams.partials.enrollment_scope_filter', ['scope' => $enrollmentScope ?? 'register'])
                    </div>
                </div>
                <div class="col-md-2 align-self-end">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($students->count() > 0)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h3 class="card-title mb-0">Student List</h3>
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="archiveMarksheet" value="1">
            <label class="custom-control-label" for="archiveMarksheet">
                <i class="fas fa-archive text-success mr-1"></i> Archive Report Card to System (HTML Trace)
            </label>
            <small class="form-text text-muted mb-0">
                When on, generating a report card saves a digital replica — viewable &amp; printable from Student 360.
            </small>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="studentTable">
            <thead class="bg-info">
                <tr>
                    <th>Roll No</th>
                    <th>Admission No</th>
                    <th>Student Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                <tr>
                    <td>{{ $student->roll_no }}</td>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->full_name }}@include('school.exams.partials.enrollment_badge', ['student' => $student])</td>
                    <td>
                        <form action="{{ route('school.marksheet.generate') }}" method="GET" target="_blank">
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
                            <input type="hidden" name="report_card_setup_id" value="{{ $selectedSetupId }}">
                            <button type="submit" class="btn btn-success">Generate Report Card</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif($selectedSetupId)
<p class="text-info">No students found for the selected criteria.</p>
@endif

{{-- ============================================================
     BULK DOWNLOAD PANEL
     Shown whenever a setup + class + section are selected.
     Two options:
       A) Queued (background) — recommended for full classes
       B) Synchronous (old) — kept for small/quick scenarios
     ============================================================ --}}
@if($selectedSetupId && $selectedClassId && $selectedSectionId)
<div class="card mt-3">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><i class="fas fa-file-pdf"></i> Bulk Download — All Students</h3>
    </div>
    <div class="card-body">

        @if($hasPdfEngine)
        {{-- Async / Queued option (recommended) --}}
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Recommended:</strong> Use <em>Generate in Background</em> for full classes.
            A notification with the download link will appear in your notification bell (and email) when the PDF is ready — usually within 2–5 minutes.
            No page timeout, and renders through the browser engine for pixel-perfect output.
        </div>

        <form action="{{ route('school.marksheet.bulk-download-queued') }}" method="POST" id="queuedBulkForm">
            @csrf
            <input type="hidden" name="report_card_setup_id" value="{{ $selectedSetupId }}">
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
            <input type="hidden" name="enrollment_scope" value="{{ $enrollmentScope ?? 'register' }}">
            <button type="submit" class="btn btn-dark" id="queuedBulkBtn">
                <i class="fas fa-cloud-upload-alt"></i> Generate in Background
            </button>
        </form>

        <hr>
        @else
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>PDF Engine Not Detected:</strong> High-quality background PDF generation is currently disabled because no Chrome/Chromium browser was found on this server. Please use the Legacy (Synchronous) download below.
        </div>
        @endif

        {{-- Legacy synchronous option --}}
        <p class="text-muted small mb-1">
            <i class="fas fa-exclamation-triangle text-warning"></i>
            <strong>Legacy (Synchronous):</strong> Downloads immediately but may time out for large classes.
            Uses DomPDF — output quality may differ from individual downloads.
        </p>
        <form action="{{ route('school.marksheet.bulk-download') }}" method="POST" id="syncBulkForm">
            @csrf
            <input type="hidden" name="report_card_setup_id" value="{{ $selectedSetupId }}">
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
            <input type="hidden" name="enrollment_scope" value="{{ $enrollmentScope ?? 'register' }}">
            <button type="submit" class="btn btn-outline-secondary btn-sm" id="syncBulkBtn">
                <i class="fas fa-download"></i> Download Now (Synchronous)
            </button>
        </form>

    </div>
</div>
@endif
@stop

@push('js')
<script>
    $(document).ready(function() {
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            if (classId) {
                var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.getJSON(url, function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                    if (data.length > 0) {
                        $.each(data, function(key, value) {
                            sectionSelect.append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    } else {
                        sectionSelect.empty().append('<option value="">-- No @terms('section') Found --</option>');
                    }
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
            }
        });

        // Initialize DataTables for student list
        $('#studentTable').DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
        });

        // UX: Loading states for bulk download buttons
        $('#queuedBulkForm').on('submit', function() {
            var btn = $('#queuedBulkBtn');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Dispatched to Background...');
        });

        $('#syncBulkForm').on('submit', function() {
            var btn = $('#syncBulkBtn');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating PDF (Please wait)...');
        });

        // Carry the "Archive HTML Trace" toggle into each per-student generate form.
        $(document).on('submit', 'form[action="{{ route('school.marksheet.generate') }}"]', function () {
            var $form = $(this);
            $form.find('input[name="archive_document"]').remove();
            if ($('#archiveMarksheet').is(':checked')) {
                $form.append('<input type="hidden" name="archive_document" value="1">');
            }
        });
    });
</script>
@endpush