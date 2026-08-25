@extends('adminlte::page')

@section('title', 'Enter Report Card Remarks')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="m-0 text-dark font-weight-bold">Enter Report Card Remarks</h3>
    <button type="button" class="btn btn-outline-info bg-white shadow-sm font-weight-bold" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1 text-info"></i> How Remarks Work
    </button>
</div>
@stop

@section('content')
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle mr-2"></i>{{ session('success') }}<button type="button" class="close text-white" data-dismiss="alert"><span>&times;</span></button></div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}<button type="button" class="close text-white" data-dismiss="alert"><span>&times;</span></button></div>
@endif

<div class="card card-outline card-info shadow-sm">
    <div class="card-header border-bottom-0 pb-0">
        <h3 class="card-title text-info font-weight-bold"><i class="fas fa-search mr-2"></i> Select @term('class') & @term('section')</h3>
    </div>
    <div class="card-body pt-3 pb-2">
        <form method="GET" action="{{ route('school.marksheet-remarks.index') }}">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group mb-3">
                        <label>@term('class') <span class="text-danger">*</span></label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3">
                        <label>@term('section') <span class="text-danger">*</span></label>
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
                    <div class="form-group mb-3">
                        <label>Term (Exam)</label>
                        <select name="exam_id" class="form-control">
                            <option value="">-- Session Level (Final / All Terms) --</option>
                            @if(isset($exams) && $exams->isNotEmpty())
                            @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" {{ (isset($selectedExamId) && $selectedExamId == $exam->id) ? 'selected' : '' }}>{{ $exam->name }}</option>
                            @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3">
                        @include('school.exams.partials.enrollment_scope_filter', ['scope' => $enrollmentScope ?? 'register'])
                    </div>
                </div>
                <div class="col-md-3 align-self-end">
                    <div class="form-group mb-3">
                        <button type="submit" class="btn btn-info btn-block shadow-sm"><i class="fas fa-search mr-1"></i> Search Students</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($students->count() > 0)
<form method="POST" action="{{ route('school.marksheet-remarks.store') }}">
    @csrf
    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
    <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
    <input type="hidden" name="exam_id" value="{{ $selectedExamId ?? '' }}">
    <div class="card card-outline card-primary shadow-sm mt-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold"><i class="fas fa-comment-dots text-primary mr-2"></i> Enter Remarks for @term('section')</h3>
            <div class="card-tools ml-auto">
                <span class="badge badge-primary px-3 py-2 shadow-sm" style="font-size: 0.9rem;">{{ $students->count() }} Students Listed</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0" id="remarks-table">
                    <thead class="bg-info text-white">
                        <tr>
                            <th width="5%" class="text-center align-middle">#</th>
                            <th width="10%" class="align-middle">Roll No</th>
                            <th width="15%" class="align-middle">Adm. No</th>
                            <th width="20%" class="align-middle">Student Name</th>
                            <th width="25%" class="text-center align-middle">@term('class') Teacher Remark</th>
                            <th width="25%" class="text-center align-middle">Principal Remark</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                        <tr>
                            <td class="text-center align-middle">{{ $loop->iteration }}</td>
                            <td class="align-middle"><span class="badge badge-secondary shadow-sm">{{ $student->roll_no ?? '--' }}</span></td>
                            <td class="align-middle"><code>{{ $student->admission_no ?? '--' }}</code></td>
                            <td class="font-weight-bold align-middle">{{ $student->full_name }}@include('school.exams.partials.enrollment_badge', ['student' => $student])</td>

                            @php
                            $teacherRemark = $existingRemarks->get($student->id . '-class_teacher');
                            $principalRemark = $existingRemarks->get($student->id . '-principal');
                            @endphp

                            <td class="align-middle p-2">
                                <input type="text" name="remarks[{{ $student->id }}][class_teacher]"
                                    class="form-control"
                                    placeholder="e.g. Needs to improve handwriting..."
                                    title="{{ term('class') }} Teacher Remark"
                                    value="{{ optional($teacherRemark)->remark }}">
                            </td>
                            <td class="align-middle p-2 bg-light">
                                <input type="text" name="remarks[{{ $student->id }}][principal]"
                                    class="form-control border-info"
                                    placeholder="e.g. Excellent academic progress!"
                                    title="Principal Remark"
                                    value="{{ optional($principalRemark)->remark }}">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white text-right py-3 border-top">
            <button type="submit" class="btn btn-success btn-lg shadow-sm px-5"><i class="fas fa-save mr-2"></i> Save All Remarks</button>
        </div>
    </div>
</form>
@elseif($selectedClassId && $selectedSectionId)
<div class="alert alert-warning shadow-sm"><i class="fas fa-exclamation-triangle mr-2"></i>No active students were found in this section.</div>
@elseif($selectedClassId && !$selectedSectionId)
<div class="alert alert-info shadow-sm"><i class="fas fa-info-circle mr-2"></i>Please select both a @term('class') and @term('section') to load the student list.</div>
@endif

<!-- Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-comment-dots text-info mr-2"></i> Understanding Report Card Remarks</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">
        
        <p class="lead text-dark mb-4">Remarks are the personalized, qualitative feedback printed at the bottom of a student's final physical marksheet.</p>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-primary border-bottom pb-2"><i class="fas fa-chalkboard-teacher mr-2"></i> Dual-Layer Feedback</h6>
                        <p class="text-sm mb-0 text-muted">The system supports two distinct remark layers dynamically printed on the PDFs:
                        <br><br>
                        <strong>1. @term('class') Teacher:</strong> For daily behavioral & academic observations.
                        <br><strong>2. Principal:</strong> For high-level, official school endorsements.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card border-info shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-info border-bottom pb-2"><i class="fas fa-calendar-alt mr-2"></i> Term vs. Session Level</h6>
                        <ul class="text-sm text-muted pl-3 mb-0">
                            <li class="mb-2"><strong>Term Level:</strong> If you select a specific Term (e.g., "Term 1"), these remarks will <em>only</em> print on the Term 1 specific report card.</li>
                            <li><strong>Session Level:</strong> If you leave the Exam dropdown blank, it applies to the "Session Level". This means the remark will print on massive, consolidated Year-End summary report cards.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-warning shadow-sm mt-2">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-warning border-bottom pb-2"><i class="fas fa-ban mr-2"></i> Do I have to fill all of them?</h6>
                <p class="text-sm mb-0 text-dark">
                    <strong>Absolutely not!</strong> You do not need to fill out remarks for every single student. If you leave a row blank, the system simply will not print a remarks section on that specific student's report card. It handles empty data elegantly.
                </p>
            </div>
        </div>

      </div>
      <div class="modal-footer pb-3 border-top-0 d-flex justify-content-center">
        <button type="button" class="btn btn-secondary px-5 shadow-sm" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop

@push('js')
<script>
    $(document).ready(function() {
        if ($('#remarks-table').length) {
            $('#remarks-table').DataTable({
                paging: false,
                info: true,
                searching: true,
                ordering: true,
                order: [
                    [1, 'asc']
                ],
                columnDefs: [{
                    orderable: false,
                    targets: [4, 5]
                }],
                language: {
                    search: "Quick Filter:",
                    info: "Showing _TOTAL_ students",
                    infoEmpty: "No students found",
                }
            });
        }

        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            if (classId) {
                var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.getJSON(url, function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                    if (data.length > 0) {
                        $.each(data, function(key, section) {
                            sectionSelect.append('<option value="' + section.id + '">' + section.name + '</option>');
                        });
                    } else {
                        sectionSelect.empty().append('<option value="">-- No @terms('section') Found --</option>');
                    }
                }).fail(function() {
                    alert('Error loading sections. Please try again.');
                    sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
            }
        });
    });
</script>
@endpush