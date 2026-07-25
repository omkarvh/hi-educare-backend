@extends('adminlte::page')
@section('title', 'Convert Lead — ' . ($lead->student_name ?: 'Admission'))

{{-- Same plugins the student admission form relies on --}}
@section('plugins.Select2', true)
@section('plugins.BsCustomFileInput', true)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-user-plus mr-2" style="color:#4f46e5"></i>Convert Lead to Student</h1>
    <a href="{{ route('school.leads.show', $lead->id) }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back to lead</a>
</div>
@stop

@section('content')

@if(session('error'))
<x-adminlte-alert theme="danger" title="Error" dismissable>{{ session('error') }}</x-adminlte-alert>
@endif
@if ($errors->any())
<div class="alert alert-danger">
    <p><strong><i class="fas fa-exclamation-triangle"></i> Oops! Please fix the errors below.</strong></p>
    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

{{-- What's being carried over from the lead --}}
<div class="card tpl-card mb-3" style="border-left:4px solid #4f46e5">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap align-items-center" style="gap:18px;font-size:.85rem">
            <span style="font-weight:700;color:#0f172a"><i class="fas fa-funnel-dollar mr-1" style="color:#4f46e5"></i>Converting lead</span>
            <span class="text-muted">Name: <strong class="text-dark">{{ $lead->student_name ?: '—' }}</strong></span>
            <span class="text-muted">Class: <strong class="text-dark">{{ optional($lead->schoolClass)->name ?? $lead->class_name ?? '—' }}</strong></span>
            <span class="text-muted">Parent: <strong class="text-dark">{{ $lead->parent_name ?? '—' }}</strong></span>
            <span class="text-muted">Phone: <strong class="text-dark">{{ $lead->phone ?? '—' }}</strong></span>
            @php($verified = $lead->documents->where('status','verified')->count())
            @if($verified)<span class="badge badge-success" style="font-size:.72rem"><i class="fas fa-file-check mr-1"></i>{{ $verified }} verified document(s) will be carried over</span>@endif
        </div>
        <p class="text-muted mb-0 mt-2" style="font-size:.78rem">Fields are pre-filled from the lead. Complete the remaining admission details (roll no., section, date of birth, gender, fees…) and confirm the admission number, then admit the student.</p>
    </div>
</div>

@if($limitReached ?? false)
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Your plan's active-student limit has been reached. Admitting this student may be blocked until you upgrade.</div>
@endif

<form action="{{ route('school.leads.convert', $lead->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        <div class="col-md-12">
            {{-- The exact same admission form partial used by Student Admission --}}
            @include('school.student.students._form')
        </div>
    </div>
</form>
@stop

@section('js')
{{-- Same dynamic behaviour as the student admission form. --}}
<script>
    $(document).ready(function() {
        $('.select2').select2({ theme: 'bootstrap4', width: '100%' });

        function fetchSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');

            if (classId) {
                let url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.ajax({
                    url: url, type: "GET", dataType: "json",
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

        $('#school_class_id').change(function() { fetchSections($(this).val()); });

        // Pre-selected class from the lead → load its sections immediately.
        var initialClass = $('#school_class_id').val();
        if (initialClass) { fetchSections(initialClass, '{{ old('section_id') }}'); }

        $('input[name="guardian_is"]').change(function() {
            $('#other_guardian_details').slideToggle(this.value === 'other');
        });

        $('#existing_parent_selector').select2({
            theme: 'bootstrap4', width: '100%',
            placeholder: "Search by Parent's Name, Email or Phone...",
            ajax: {
                url: '{{ route("school.parents.search") }}', dataType: 'json', delay: 250,
                processResults: function(data) { return data; }
            }
        });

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
            if (this.checked) {
                $('#permanent_address').val($('textarea[name="guardian_address"]').val());
            } else {
                $('#permanent_address').val('');
            }
        });

        let docRowIndex = 1;
        $('#add_doc_row').click(function() {
            $('#documents_table tbody').append(`<tr><td><input type="text" name="documents[${docRowIndex}][name]" class="form-control"></td><td><input type="file" name="documents[${docRowIndex}][file]" class="form-control-file"></td><td><button type="button" class="btn btn-sm btn-danger remove-doc-row">X</button></td></tr>`);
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
