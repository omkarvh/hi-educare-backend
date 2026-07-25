@extends('adminlte::page')
@section('title', 'Edit Student')

{{-- Enable the Select2 plugin for this page --}}
@section('plugins.Select2', true)
@section('plugins.BsCustomFileInput', true)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>Edit Student: {{ $student->full_name }}</h1>
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1"></i> How to Guide
    </button>
</div>
@stop

@section('content')

{{-- Display Session Messages and Validation Errors --}}
@if(session('success'))
    <x-adminlte-alert theme="success" title="Success" dismissable>{{ session('success') }}</x-adminlte-alert>
@endif
@if(session('error'))
    <x-adminlte-alert theme="danger" title="Error" dismissable>{{ session('error') }}</x-adminlte-alert>
@endif
@if ($errors->any())
    <div class="alert alert-danger">
        <p><strong><i class="fas fa-exclamation-triangle"></i> Oops! Please fix the errors below.</strong></p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('school.students.update', $student->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="row">
        {{-- Main Form Column (Full Width) --}}
        <div class="col-md-12">
            {{-- Include the common, single-page form partial --}}
            @include('school.student.students._form')
        </div>
    </div>
</form>

{{-- How to Guide Modal --}}
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-labelledby="guideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: var(--tpl-primary);">
                <h5 class="modal-title" id="guideModalLabel"><i class="fas fa-info-circle mr-2"></i> Edit Student Guide</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Use the form to update the student's information. All sections are on this single page, organized into cards for clarity.</p>
                <hr>
                <p><strong>Documents:</strong> You can view existing documents and upload new ones. To delete a document, please go to the student's main profile page.</p>
                <hr>
                <p>Fields marked with a red asterisk (<span class="text-danger">*</span>) are mandatory.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Initialize Select2 for all dropdowns with the 'select2' class
    $('.select2').select2({ theme: 'bootstrap4', width: '100%' });

    // Function to fetch sections based on the selected class
    function fetchSections(classId, selectedSectionId = null) {
        var sectionSelect = $('#section_id');
        sectionSelect.empty().append('<option value="">-- Loading... --</option>');

        if (classId) {
            let url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
            $.ajax({
                url: url, type: "GET", dataType: "json",
                success:function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                    if(data.length > 0){
                        $.each(data, function(key, value){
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

    // On page load, fetch sections for the currently selected class, passing the student's current section ID
    var initialClassId = $('#school_class_id').val();
    if(initialClassId) {
        var initialSectionId = '{{ old('section_id', $student->currentSession->section_id ?? '') }}';
        fetchSections(initialClassId, initialSectionId);
    }
    
    // Add event listeners for dynamic form functionality
    $('#school_class_id').change(function() { fetchSections($(this).val()); });
    $('input[name="guardian_is"]').change(function(){ $('#other_guardian_details').slideToggle(this.value === 'other'); });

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

    // Toggle logic for Parent Account Options
    $('input[name="parent_type"]').change(function() {
        if ($('input[name="parent_type"]:checked').val() === 'existing') {
            $('#existing_parent_section').slideDown();
            $('#new_parent_fields').slideUp();
            $('#new_parent_fields').find('input[required]').prop('required', false);
            $('#existing_parent_selector').prop('required', true);
        } else {
            $('#existing_parent_section').slideUp();
            $('#new_parent_fields').slideDown();
            $('#father_name').prop('required', true);
            $('#father_phone').prop('required', true);
            $('#existing_parent_selector').prop('required', false);
        }
    });
    $('input[name="parent_type"]:checked').trigger('change');
    
    $('#copy_address_checkbox').change(function() {
        if(this.checked) {
            // Updated to copy from guardian_address as per the form's logic
            $('#permanent_address').val($('textarea[name="guardian_address"]').val());
        } else {
            $('#permanent_address').val('');
        }
    });

    // Logic to dynamically add and remove document upload rows
    let docRowIndex = 1;
    $('#add_doc_row').click(function() {
        $('#documents_table tbody').append(`<tr><td><input type="text" name="documents[${docRowIndex}][name]" class="form-control form-control-sm"></td><td><x-adminlte-input-file name="documents[${docRowIndex}][file]" igroup-size="sm"/></td><td><button type="button" class="btn btn-sm btn-danger remove-doc-row">X</button></td></tr>`);
        docRowIndex++;
    });
    $(document).on('click', '.remove-doc-row', function() {
        if ($('#documents_table tbody tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            $(this).closest('tr').find('input').val('');
        }
    });
});
</script>
@stop