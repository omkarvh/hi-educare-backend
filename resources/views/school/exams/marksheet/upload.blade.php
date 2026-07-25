@extends('adminlte::page')

@section('title', 'Upload Marksheet')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="m-0 text-dark font-weight-bold">Upload External Marksheet</h3>
    <button type="button" class="btn btn-outline-info bg-white shadow-sm font-weight-bold" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1 text-info"></i> How Uploads Work
    </button>
</div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header border-bottom-0 pb-0">
            <h3 class="card-title text-primary font-weight-bold"><i class="fas fa-file-pdf mr-2"></i> Upload a PDF Marksheet for a Student</h3>
        </div>
        <form action="{{ route('school.marksheet.upload.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body pt-3 pb-2">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show shadow-sm">
                        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                        <button type="button" class="close text-white" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                        <i class="fas fa-exclamation-circle mr-2a"></i>{{ session('error') }}
                        <button type="button" class="close text-white" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif
                
                <div class="row">
                    <div class="form-group col-md-4 mb-4">
                        <label for="class_id">@term('class') <span class="text-danger">*</span></label>
                        <select id="class_id" name="class_id" class="form-control" required>
                            <option value="">-- Select @term('class') --</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group col-md-4 mb-4">
                        <label for="section_id">@term('section') <span class="text-danger">*</span></label>
                        <select id="section_id" name="section_id" class="form-control" required>
                            <option value="">-- Select @term('class') First --</option>
                        </select>
                    </div>
                    
                    <div class="form-group col-md-4 mb-4">
                        <label for="student_id">Student <span class="text-danger">*</span></label>
                        <select id="student_id" name="student_id" class="form-control" required>
                            <option value="">-- Select @term('section') First --</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-6 mb-4">
                        <label for="exam_id">Exam / Term Link <span class="text-danger">*</span></label>
                        <select id="exam_id" name="exam_id" class="form-control" required>
                            <option value="">-- Select Corresponding Exam --</option>
                             @foreach($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }} ({{ $exam->academicSession->name }})</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted"><i class="fas fa-info-circle text-info"></i> This ties the PDF to a specific examination history record.</small>
                    </div>
                    <div class="form-group col-md-6 mb-4">
                        <label for="title">Document Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Mid-Term Report Card 2025" required>
                        <small class="form-text text-muted"><i class="fas fa-eye text-success"></i> This exact title is what the parents will see inside their Mobile App.</small>
                    </div>
                </div>
                
                <div class="form-group mb-2">
                    <label for="marksheet_file">Marksheet PDF File <span class="text-danger">*</span></label>
                    <x-adminlte-input-file name="marksheet_file" placeholder="Choose a highly optimized PDF file..." required>
                        <x-slot name="prependSlot">
                            <div class="input-group-text bg-lightblue border-0">
                                <i class="fas fa-cloud-upload-alt px-1"></i>
                            </div>
                        </x-slot>
                    </x-adminlte-input-file>
                </div>
            </div>
            <div class="card-footer bg-white border-top text-right py-3">
                <button type="submit" class="btn btn-primary px-5 shadow-sm"><i class="fas fa-upload mr-2"></i> Securely Upload Marksheet</button>
            </div>
        </form>
    </div>

<!-- Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-file-pdf text-info mr-2"></i> Understanding External Marksheets</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">
        
        <p class="lead text-dark mb-4">Most schools fully automate their report cards using our built-in <em>Report Card Setups</em> system. However, this fallback tool exists for absolute override scenarios.</p>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-primary border-bottom pb-2"><i class="fas fa-hand-paper mr-2"></i> What is this for?</h6>
                        <p class="text-sm mb-0 text-muted">This module allows you to completely bypass the automatic generation engine and manually upload a static, pre-designed PDF directly to a student's profile. 
                        <br><br>
                        <em>Note: Because this bypasses automation, you must unfortunately upload these PDFs completely manually, one student at a time.</em></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-success border-bottom pb-2"><i class="fas fa-mobile-alt mr-2"></i> Parent App Integration</h6>
                        <p class="text-sm mb-0 text-muted">Once successfully uploaded here, this PDF is instantly beamed to the connected Parent Mobile App. It will beautifully appear under the <strong>Report Cards</strong> section precisely locked to the Exam/Term you tied it to.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-warning shadow-sm mt-2">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-warning border-bottom pb-2"><i class="fas fa-eye mr-2"></i> Document Title Visibility</h6>
                <p class="text-sm mb-0 text-dark">
                    The <strong>Document Title</strong> you provide here (e.g. <em>"Mid-Term 2025 Marksheet"</em>) is not just for your internal records—it is the exact button-label the parent will click to open the document on their phone. Ensure the name is clear and professional!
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

@section('js')
<script>
$(document).ready(function() {
    // Dynamic Section Loader
    $('#class_id').change(function(){
        let classId = $(this).val();
        let sectionSelect = $('#section_id');
        sectionSelect.empty().append('<option value="">-- Loading... --</option>');
        $('#student_id').empty().append('<option value="">-- Select @term('section') First --</option>'); // Reset student dropdown

        if (classId) {
            let url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
            $.getJSON(url, function(data) {
                sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                if(data.length > 0){
                    $.each(data, function(key, value){
                        sectionSelect.append(`<option value="${value.id}">${value.name}</option>`);
                    });
                } else {
                    sectionSelect.empty().append('<option value="">-- No @terms('section') Found --</option>');
                }
            });
        } else {
            sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
        }
    });

    // Dynamic Student Loader
    $('#section_id').change(function(){
        let sectionId = $(this).val();
        let studentSelect = $('#student_id');
        studentSelect.empty().append('<option value="">-- Loading... --</option>');

        if (sectionId) {
            // NOTE: You will need to create this route similar to the get-sections one
            let url = '{{ url("school/get-students-by-section") }}/' + sectionId; 
            $.getJSON(url, function(data) {
                studentSelect.empty().append('<option value="">-- Select Student --</option>');
                if(data.length > 0){
                    $.each(data, function(key, value){
                        studentSelect.append(`<option value="${value.id}">${value.roll_no} - ${value.first_name} ${value.last_name}</option>`);
                    });
                } else {
                    studentSelect.empty().append('<option value="">-- No Students Found --</option>');
                }
            });
        } else {
            studentSelect.empty().append('<option value="">-- Select @term('section') First --</option>');
        }
    });

    // Custom File Input Label Update
    $('.custom-file-input').on('change', function() {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
    });
});
</script>
@stop