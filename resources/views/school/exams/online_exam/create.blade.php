@extends('adminlte::page')
@section('title', 'Create Online Exam')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Create Online Exam</h3>
    <small class="text-muted">Set up an exam and pick questions from the bank</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.online-exam.manage-exams.store') }}" method="POST" class="tpl-form">
    @csrf
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-laptop-code"></i> Exam Details</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group"><label>Exam Title <span class="text-danger">*</span></label><input type="text" name="title" class="form-control" value="{{ old('title') }}" required></div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>@term('class') <span class="text-danger">*</span></label>
                            <select name="school_class_id" id="class_id" class="form-control" required>
                                <option value="">-- Select --</option>
                                @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group"><label>@term('section') <span class="text-danger">*</span></label><select name="section_id" id="section_id" class="form-control" required>
                                <option value="">-- Select @term('class') First --</option>
                            </select></div>
                        <div class="col-md-4 form-group"><label>@term('subject') <span class="text-danger">*</span></label><select name="subject_id" id="subject_id" class="form-control" required>
                                <option value="">-- Select @term('subject') --</option>
                            </select></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Start Time <span class="text-danger">*</span></label><input type="datetime-local" name="start_time" class="form-control" value="{{ old('start_time') }}" required></div>
                        <div class="col-md-6 form-group"><label>End Time <span class="text-danger">*</span></label><input type="datetime-local" name="end_time" class="form-control" value="{{ old('end_time') }}" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-md-0"><label>Duration (Minutes) <span class="text-danger">*</span></label><input type="number" name="duration_minutes" class="form-control" value="{{ old('duration_minutes') }}" required></div>
                        <div class="col-md-6 form-group mb-0"><label>Passing Marks <span class="text-danger">*</span></label><input type="number" name="passing_marks" class="form-control" value="{{ old('passing_marks') }}" required></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-clipboard-list"></i> Summary</h5>
                </div>
                <div class="tpl-card-body">
                    <p class="mb-2"><strong>Total Questions:</strong> <span id="total-questions">0</span></p>
                    <p><strong>Total Marks:</strong> <span id="total-marks">0</span></p>
                    <hr>
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Create Exam</button>
                </div>
            </div>
        </div>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-list-ol"></i> Select Questions</h5>
        </div>
        <div class="tpl-card-body" id="questions-container">
            <p class="text-muted mb-0">Please select a class and subject to see available questions.</p>
        </div>
    </div>
</form>
@stop

@push('js')
<script>
    $(document).ready(function() {
        let classId, subjectId;

        function fetchClassData(classId) {
            if (!classId) return;

            // Fetch Sections
            $.ajax({
                url: `/school/get-sections/${classId}`,
                success: function(data) {
                    $('#section_id').html('<option value="">-- Select @term('section') --</option>');
                    data.forEach(section => $('#section_id').append(`<option value="${section.id}">${section.name}</option>`));
                }
            });

            // Fetch Subjects for this class
            $.ajax({
                url: `/school/get-subjects-by-class/${classId}`,
                success: function(data) {
                    $('#subject_id').html('<option value="">-- Select @term('subject') --</option>');
                    data.forEach(subject => {
                        let name = subject.name;
                        if (subject.subject_code) name += ` (${subject.subject_code})`;
                        $('#subject_id').append(`<option value="${subject.id}">${name}</option>`);
                    });
                }
            });
        }

        let questionsTableInstance = null;

        function fetchQuestions() {
            classId = $('#class_id').val();
            subjectId = $('#subject_id').val();
            const container = $('#questions-container');

            if (classId && subjectId) {
                container.html('<p>Loading questions...</p>');
                $.ajax({
                    url: '{{ route("school.online-exam.get-questions") }}',
                    data: {
                        school_class_id: classId,
                        subject_id: subjectId
                    },
                    success: function(data) {
                        container.empty();
                        if (data.length > 0) {
                            const tableHtml = `
                                <table id="questionsTable" class="table tpl-table" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">Select</th>
                                            <th>Question</th>
                                            <th style="width: 100px;">Marks</th>
                                            <th style="width: 150px;">Created Date</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            `;
                            const table = $(tableHtml);

                            data.forEach(q => {
                                let dateStr = q.created_at ? new Date(q.created_at).toLocaleDateString() : 'N/A';
                                table.find('tbody').append(`
                                <tr>
                                    <td><input type="checkbox" name="questions[]" value="${q.id}" class="question-check" data-marks="${q.marks}"></td>
                                    <td>${q.question}</td>
                                    <td>${q.marks} Marks</td>
                                    <td>${dateStr}</td>
                                </tr>
                            `);
                            });
                            container.append(table);

                            // Initialize DataTables
                            questionsTableInstance = $('#questionsTable').DataTable({
                                "paging": true,
                                "lengthChange": true,
                                "searching": true,
                                "ordering": true,
                                "info": true,
                                "autoWidth": false,
                                "responsive": true,
                                "columnDefs": [
                                    { "orderable": false, "targets": 0 }
                                ],
                                "order": [[3, "desc"]] // Default sort by date descending
                            });

                            // Reset totals when new questions are loaded
                            updateTotals();

                        } else {
                            questionsTableInstance = null;
                            container.html('<p class="text-danger mb-0">No questions found for this class and subject in the Question Bank.</p>');
                        }
                    }
                });
            }
        }

        function updateTotals() {
            let totalQuestions = 0;
            let totalMarks = 0;

            if (questionsTableInstance) {
                questionsTableInstance.$('.question-check:checked').each(function() {
                    totalQuestions++;
                    totalMarks += parseInt($(this).data('marks')) || 0;
                });
            } else {
                $('.question-check:checked').each(function() {
                    totalQuestions++;
                    totalMarks += parseInt($(this).data('marks')) || 0;
                });
            }

            $('#total-questions').text(totalQuestions);
            $('#total-marks').text(totalMarks);
        }

        $('#questions-container').on('change', '.question-check', function() {
            updateTotals();
        });

        // Handle form submission to include checked checkboxes from all DataTable pages
        $('form').on('submit', function(e) {
            if (questionsTableInstance) {
                let form = this;
                // Find all checked boxes across all pages
                questionsTableInstance.$('.question-check:checked').each(function() {
                    // If the checkbox is not currently in the DOM (on another page), add a hidden input
                    if (!$.contains(document, this)) {
                        $(form).append(
                            $('<input>')
                                .attr('type', 'hidden')
                                .attr('name', this.name)
                                .val(this.value)
                        );
                    }
                });
            }
        });

        $('#class_id').on('change', function() {
            $('#subject_id').html('<option value="">-- Loading... --</option>');
            $('#section_id').html('<option value="">-- Loading... --</option>');
            fetchClassData($(this).val());
            fetchQuestions();
        });
        $('#subject_id').on('change', fetchQuestions);
    });
</script>
@endpush
