@extends('adminlte::page')
@section('title', 'Create Report Card Setup')
@section('plugins.Select2', true)

@section('content_header')
<h3>Create Report Card Setup</h3>
@stop

@section('content')
<div class="card">
    <form action="{{ route('school.report-card-setups.store') }}" method="POST" id="setupForm">
        @csrf
        <div class="card-body">
            {{-- Validation Errors --}}
            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            @endif

            <div class="form-group">
                <label for="name">Setup Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g., Annual Report Card 2025-26" required>
            </div>
            <div class="form-group">
                <label for="template_id">Report Card Template</label>
                @if($templates->isEmpty())
                    {{-- An empty <select required> submits nothing, so the setup used to
                         save with a null template_id and break the list page. --}}
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        No report card templates found. Create one under
                        <strong>Certificates &amp; ID Cards</strong> — name it with
                        <em>report</em>, <em>marksheet</em> or <em>template</em> — then come back.
                    </div>
                @else
                    <select name="template_id" class="form-control" required>
                        <option value="">— Select a template —</option>
                        @foreach($templates as $template)
                        <option value="{{ $template->id }}" {{ old('template_id') == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                        @endforeach
                    </select>
                @endif
                @error('template_id')<span class="text-danger small">{{ $message }}</span>@enderror

                <div class="mt-2">
                    <a href="{{ route('school.certificate-templates.create', ['category' => 'marksheet']) }}"
                       class="btn btn-sm btn-outline-secondary" target="_blank">
                        <i class="fas fa-plus mr-1"></i> Create a new design
                    </a>
                </div>
            </div>

            <div class="form-group">
                <label for="orientation">Page Orientation</label>
                <select name="orientation" id="setup_orientation" class="form-control">
                    <option value="portrait" selected>Portrait (A4)</option>
                    <option value="landscape">Landscape (A4)</option>
                </select>
                <small class="text-muted">Choose Landscape for board-style templates or wide consolidated tables.</small>
            </div>

            <div class="form-group">
                <label>Exams & Weightages</label>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th style="width: 150px;">Weightage (%)</th>
                            <th style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="exams_table_body">
                        {{-- Rows will be added here by JavaScript --}}
                    </tbody>
                </table>
            </div>

            <div class="form-group">
                <label for="add_exam_select">Add an Exam to the Report Card</label>
                <div class="row align-items-center">
                    <div class="col-md-10">
                        <select id="add_exam_select" class="form-control select2" style="width: 100%;">
                            <option value="">Select an exam to add</option>
                            @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" data-name="{{ $exam->name }} ({{ $exam->academicSession->name }})">{{ $exam->name }} ({{ $exam->academicSession->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mt-2 mt-md-0">
                        <button type="button" class="btn btn-success btn-block" id="add_exam_btn"><i class="fas fa-plus"></i> Add Exam</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save Setup</button>
        </div>
    </form>
</div>
@stop

@push('js')
<script>
    $(document).ready(function() {
        $('.select2').select2();
        let rowIndex = 0;

        $('#add_exam_btn').on('click', function() {
            let select = $('#add_exam_select');
            let selectedOption = select.find('option:selected');
            let examId = selectedOption.val();
            let examName = selectedOption.data('name');

            if (examId) {
                let alreadyAdded = false;
                $('input[name^="exams["][name$="[id]"]').each(function() {
                    if ($(this).val() == examId) {
                        alreadyAdded = true;
                    }
                });

                if (alreadyAdded) {
                    alert('This exam has already been added.');
                    return;
                }

                let newRow = `
                <tr>
                    <td>
                        <input type="hidden" name="exams[${rowIndex}][id]" value="${examId}">
                        ${examName}
                    </td>
                    <td><input type="number" name="exams[${rowIndex}][weightage]" class="form-control" value="100" min="0.01" max="100" step="0.01" required></td>
                    <td><button type="button" class="btn btn-danger btn-sm remove-exam-row">Remove</button></td>
                </tr>`;
                $('#exams_table_body').append(newRow);
                rowIndex++;
            }
        });

        $(document).on('click', '.remove-exam-row', function() {
            $(this).closest('tr').remove();
        });

        // --- Client-side validation: require at least 1 exam before submit ---
        $('#setupForm').on('submit', function(e) {
            if ($('#exams_table_body tr').length === 0) {
                e.preventDefault();
                var msg = 'Please add at least one exam to the report card before saving.';
                if (typeof toastr !== 'undefined') {
                    toastr.error(msg);
                } else {
                    alert(msg);
                }
            }
        });
    });
</script>
@endpush