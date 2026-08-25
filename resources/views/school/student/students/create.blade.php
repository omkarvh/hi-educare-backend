@extends('adminlte::page')
@section('title', 'Student Admission')

{{-- Enable the Select2 plugin for this page --}}
@section('plugins.Select2', true)
@section('plugins.BsCustomFileInput', true)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>Student Admission</h1>

    <div class="d-flex gap-2"> {{-- Using Bootstrap's gap utility for spacing --}}
        <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#guideModal">
            <i class="fas fa-question-circle mr-1"></i> How to Guide
        </button>
        <a href="{{ route('school.students.bulk-upload.create') }}" class="btn tpl-btn-primary ml-2"> {{-- ml-2 for margin-left --}}
            <i class="fas fa-upload"></i> Bulk Upload
        </a>
    </div>

</div>
@stop

@section('content')

{{-- Display Validation Errors and Session Messages --}}
@if(session('success'))
<x-adminlte-alert theme="success" title="Success" dismissable>{{ session('success') }}</x-adminlte-alert>
@endif
@if(session('error'))
<x-adminlte-alert theme="danger" title="Error" dismissable>{{ session('error') }}</x-adminlte-alert>
@endif
@include('school.student.students._error-summary')

{{-- Plan limit is enforced inside the admission transaction, so surface it BEFORE
     the admin fills five steps only to be turned away at the final click. --}}
@if(!empty($limitReached))
<div class="alert alert-warning border shadow-sm">
    <h5 class="mb-1"><i class="fas fa-exclamation-triangle mr-2"></i>Student limit reached — this admission cannot be saved</h5>
    <p class="mb-0">
        Your <strong>{{ $plan->name }}</strong> plan allows <strong>{{ $plan->max_students }}</strong> active students,
        and that limit is already in use. Upgrade the plan, or disable students who have left, then admit again.
    </p>
</div>
@endif

<form action="{{ route('school.students.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        {{-- Main Form Column (Full Width) --}}
        <div class="col-md-12">
            {{-- The form partial contains all the tabs and fields for a clean separation of concerns --}}
            @include('school.student.students._form')
        </div>
    </div>
</form>

{{-- How to Guide Modal --}}
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-labelledby="guideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: var(--tpl-primary);">
                <h5 class="modal-title" id="guideModalLabel"><i class="fas fa-info-circle mr-2"></i> Getting Started Guide</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Follow these steps to complete the student admission process. Fields marked with a red asterisk (<span class="text-danger">*</span>) are mandatory.</p>
                <hr>
                <ul class="list-unstyled">
                    <li class="mb-3">
                        <i class="fas fa-user-graduate text-primary fa-fw mr-2"></i>
                        <strong>Student Details:</strong>
                        <p class="text-muted small pl-4">Fill in the student's personal and academic information in the first tab.</p>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-hashtag text-primary fa-fw mr-2"></i>
                        <strong>Admission Number:</strong>
                        <p class="text-muted small pl-4">
                            Click <strong>Auto</strong> to take the next number in your sequence, or type your own —
                            either way it is checked for you as you type. The admission number also generates the
                            student's login, so it must be unique. You can set your school's format and prefix under
                            <a href="{{ route('school.settings.index') }}" target="_blank">Settings → System &amp; Formats</a>.
                        </p>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-chalkboard-teacher text-info fa-fw mr-2"></i>
                        <strong>@term('class') & @term('section'):</strong>
                        <p class="text-muted small pl-4">You must select a class to load its sections. If a class or section is missing, you can manage them <a href="{{ route('school.classes.index') }}" target="_blank">here</a>.</p>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-user-friends text-success fa-fw mr-2"></i>
                        <strong>Parent/Guardian Account:</strong>
                        <ul class="text-muted small pl-4" style="list-style-type: disc; margin-left: 20px;">
                            <li>Choose <strong>'Create New Parent'</strong> for new admissions. A login will be created automatically.</li>
                            <li>Choose <strong>'Link to Existing Parent'</strong> if admitting a sibling to link them to the same parent account.</li>
                        </ul>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-money-bill-wave text-warning fa-fw mr-2"></i>
                        <strong>Assign Fees:</strong>
                        <p class="text-muted small pl-4">Optionally, you can assign pre-defined fee groups during admission. You can manage fee groups <a href="{{ route('school.fee-groups.index') }}" target="_blank">here</a>.</p>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-folder-open text-secondary fa-fw mr-2"></i>
                        <strong>Upload Documents:</strong>
                        <p class="text-muted small pl-4">Attach relevant documents like Birth Certificates. You can add multiple files by clicking the "+ Add More" button.</p>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-plus-square text-purple fa-fw mr-2"></i>
                        <strong>Additional Details:</strong>
                        <p class="text-muted small pl-4">If you have created custom fields for students, you can fill them in under the 'Additional Details' tab. You can manage custom fields <a href="{{ route('school.custom-fields.index') }}" target="_blank">here</a>.</p>
                    </li>
                </ul>
                <hr>
                <p>Once all required information is filled, click the <strong>"Admit Student"</strong> button at the bottom of the form to save the record.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
{{-- This JavaScript block contains all the dynamic functionality for the form --}}
<script>
    $(document).ready(function() {
        // Initialize Select2 for all dropdowns with the 'select2' class
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });

        // Function to fetch sections based on the selected class
        function fetchSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');

            if (classId) {
                let url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.ajax({
                    url: url,
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                        if (data.length > 0) {
                            $.each(data, function(key, value) {
                                let selected = selectedSectionId == value.id ? 'selected' : '';
                                sectionSelect.append(`<option value="${value.id}" ${selected}>${value.name}</option>`);
                            });
                        } else {
                            sectionSelect.empty().append('<option value="">-- No @terms('section') Found --</option>');
                        }
                    }
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
            }
        }

        // On page load, restore the section list for a class that came back from
        // old() after a failed submit. Without this the class is reselected but
        // the section dropdown stays empty, so the admin silently loses their
        // section and gets a second "section is required" error.
        var initialClassId = $('#school_class_id').val();
        if (initialClassId) {
            fetchSections(initialClassId, '{{ old('section_id') }}');
        }

        // Trigger the fetchSections function when the class dropdown changes
        $('#school_class_id').change(function() {
            fetchSections($(this).val());
        });

        // Show/hide 'Other Guardian' fields based on radio button selection
        $('input[name="guardian_is"]').change(function() {
            $('#other_guardian_details').slideToggle(this.value === 'other');
        });

        // Initialize Select2 for searching existing parents
        $('#existing_parent_selector').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: "Search by Parent's Name, Email or Phone...",
            ajax: {
                url: '{{ route("school.parents.search") }}',
                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return data;
                }
            }
        });

        // Toggle between creating a new parent and linking to an existing one
        // Toggle between creating a new parent and linking to an existing one
        $('input[name="parent_type"]').change(function() {
            if ($('input[name="parent_type"]:checked').val() === 'existing') {
                $('#existing_parent_section').slideDown();
                $('#new_parent_fields').slideUp();

                // --- FIX STARTS HERE ---
                // When linking to an existing parent, remove the 'required' attribute
                // from the new parent fields so the form can submit.
                $('#new_parent_fields').find('input[required]').prop('required', false);

                // Also, make the existing parent selector required.
                $('#existing_parent_selector').prop('required', true);
                // --- FIX ENDS HERE ---

            } else { // This is the 'new' parent option
                $('#existing_parent_section').slideUp();
                $('#new_parent_fields').slideDown();

                // --- FIX STARTS HERE ---
                // When creating a new parent, add the 'required' attribute back.
                // Note: This only adds it back to the specific fields that should be required.
                $('#father_name').prop('required', true);
                $('#father_phone').prop('required', true);
                // Add any other required fields from this section here.

                // And make the existing parent selector NOT required.
                $('#existing_parent_selector').prop('required', false);
                // --- FIX ENDS HERE ---
            }
        });
        $('input[name="parent_type"]:checked').trigger('change'); // Use .trigger('change') on the checked element to set the initial state correctly.






        // ==========================================
        // MISC LOGIC
        // ==========================================

        // Address Copy
        $('#copy_address_checkbox').change(function() {
            if (this.checked) {
                $('#permanent_address').val($('textarea[name="guardian_address"]').val()); // Changed to copy from guardian address based on common flow
            } else {
                $('#permanent_address').val('');
            }
        });





        // Logic to dynamically add and remove document upload rows
        let docRowIndex = 1;
        $('#add_doc_row').click(function() {
            $('#documents_table tbody').append(`<tr><td><input type="text" name="documents[${docRowIndex}][name]" class="form-control"></td><td><input type="file" name="documents[${docRowIndex}][file]" class="form-control-file"></td><td><button type="button" class="btn btn-sm btn-danger remove-doc-row">X</button></td></tr>`);
            docRowIndex++;
        });
        $(document).on('click', '.remove-doc-row', function() {
            if ($('#documents_table tbody tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                // If it's the last row, just clear the inputs
                $(this).closest('tr').find('input').val('');
            }
        });
    });
</script>
@stop