@extends('adminlte::page')

@section('plugins.Datatables', true)

@section('title', 'Homework Submissions')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="font-weight-bold">Submissions: {{ $homework->title }}</h3>
            <p class="text-muted mb-0">
                Due: {{ $homework->due_date ? $homework->due_date->format('d M, Y') : 'N/A' }} | 
                @term('class'): {{ optional($homework->schoolClass)->name ?? 'N/A' }} - {{ optional($homework->section)->name ?? 'N/A' }}
            </p>
        </div>
        <a href="{{ route('school.study-center.homework.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to List
        </a>
    </div>
@stop

@section('content')
    @include('school.study-center._study-center-styles')

    {{-- Stats Row --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Total Enrolled</h6>
                <h2 class="font-weight-bold text-primary mb-0">{{ $totalStudents }}</h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Submitted</h6>
                <h2 class="font-weight-bold text-success mb-0">{{ $submittedCount }}</h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Evaluated</h6>
                <h2 class="font-weight-bold text-info mb-0">{{ $evaluatedCount }}</h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Pending Evaluation</h6>
                <h2 class="font-weight-bold text-danger mb-0">{{ $pendingCount }}</h2>
            </div>
        </div>
    </div>

    @include('school.partials._alerts')

    {{-- Submissions List Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">Submitted Assignments</h3>
            @if($submissions->isNotEmpty())
                <button id="toggleBatchGrade" class="btn btn-sm btn-info font-weight-bold">
                    <i class="fas fa-edit mr-1"></i> Quick Grade All
                </button>
            @endif
        </div>
        <div class="card-body" x-data>
            {{-- Standard View --}}
            <div id="standard-view">
                <div class="table-responsive">
                    <table id="submissionsTable" class="table table-bordered table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Submitted At</th>
                                <th class="text-center">Attachment</th>
                                <th>Marks</th>
                                <th>Remarks</th>
                                <th style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($submissions as $submission)
                                <tr>
                                    <td class="font-weight-bold text-dark">{{ optional($submission->student)->first_name ?? '' }} {{ optional($submission->student)->last_name ?? 'Deleted Student' }}</td>
                                    <td>{{ optional($submission->student)->roll_no ?? 'N/A' }}</td>
                                    <td>{{ $submission->submitted_at ? $submission->submitted_at->format('d M Y, h:i A') : 'N/A' }}</td>
                                    <td class="text-center">
                                        @if($submission->file_path)
                                            @php
                                                $path = $submission->file_path;
                                                $url = str_starts_with($path, 'http') ? $path : (str_starts_with($path, '/storage/') ? asset($path) : \App\Support\Media::url($path));
                                                $docData = json_encode([['name' => 'Submission - ' . (optional($submission->student)->first_name ?? 'Student'), 'url' => $url, 'ext' => pathinfo($path, PATHINFO_EXTENSION)]]);
                                            @endphp
                                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                                                <i class="fas fa-eye mr-1"></i> View File
                                            </button>
                                        @else
                                            <span class="text-muted">No attachment</span>
                                        @endif
                                    </td>
                                    <td class="font-weight-bold text-success">
                                        {{ $submission->marks !== null ? rtrim(rtrim((string)$submission->marks, '0'), '.') : '-' }}
                                    </td>
                                    <td>
                                        <span class="text-truncate d-inline-block" style="max-width: 200px;" title="{{ $submission->remarks }}">
                                            {{ $submission->remarks ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success evaluate-btn" 
                                                data-id="{{ $submission->id }}"
                                                data-student="{{ optional($submission->student)->first_name }} {{ optional($submission->student)->last_name }}"
                                                data-marks="{{ $submission->marks }}"
                                                data-remarks="{{ $submission->remarks }}">
                                            <i class="fas fa-gavel mr-1"></i> Evaluate
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Batch Grade View --}}
            @if($submissions->isNotEmpty())
                <div id="batch-grade-view" style="display: none;">
                    <form action="{{ route('school.study-center.homework.submissions.batch-evaluate', $homework) }}" method="POST">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover align-middle">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Roll No</th>
                                        <th>Submitted At</th>
                                        <th style="width: 150px;">Marks</th>
                                        <th>Remarks / Feedback</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($submissions as $index => $submission)
                                        <tr>
                                            <td class="font-weight-bold">
                                                {{ optional($submission->student)->first_name ?? '' }} {{ optional($submission->student)->last_name ?? 'Deleted Student' }}
                                                <input type="hidden" name="evaluations[{{ $index }}][submission_id]" value="{{ $submission->id }}">
                                            </td>
                                            <td>{{ optional($submission->student)->roll_no ?? 'N/A' }}</td>
                                            <td>{{ $submission->submitted_at ? $submission->submitted_at->format('d M Y, h:i A') : 'N/A' }}</td>
                                            <td>
                                                <input type="number" step="0.01" name="evaluations[{{ $index }}][marks]" class="form-control form-control-sm" value="{{ $submission->marks }}" placeholder="Grade">
                                            </td>
                                            <td>
                                                <input type="text" name="evaluations[{{ $index }}][remarks]" class="form-control form-control-sm" value="{{ $submission->remarks }}" placeholder="Add feedback...">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-success font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Save All Grades
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- Evaluation Modal --}}
    <div class="modal fade" id="evaluateModal" tabindex="-1" role="dialog" aria-labelledby="evaluateModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="evaluationForm" method="POST">
                @csrf
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title font-weight-bold" id="evaluateModalLabel">Evaluate Submission</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Student: <strong id="modal-student-name"></strong></p>
                        
                        <div class="form-group">
                            <label for="modal-marks">Marks Awarded</label>
                            <input type="number" step="0.01" name="marks" id="modal-marks" class="form-control" required placeholder="Enter marks (e.g. 8.5)">
                        </div>

                        <div class="form-group">
                            <label for="modal-remarks">Teacher Remarks</label>
                            <textarea name="remarks" id="modal-remarks" rows="4" class="form-control" placeholder="Provide feedback to the student..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Grade</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <x-document-viewer />
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#submissionsTable').DataTable({
            "responsive": true,
            "autoWidth": false,
            "columnDefs": [ {
                "targets": -1,
                "orderable": false
            } ]
        });

        // Trigger Evaluation Modal
        $('.evaluate-btn').on('click', function() {
            const id = $(this).data('id');
            const student = $(this).data('student');
            const marks = $(this).data('marks');
            const remarks = $(this).data('remarks');

            // Set Form action
            const actionRoute = "{{ route('school.study-center.homework.submissions.evaluate', ['homework_submission' => ':id']) }}".replace(':id', id);
            $('#evaluationForm').attr('action', actionRoute);

            // Populate Fields
            $('#modal-student-name').text(student);
            $('#modal-marks').val(marks !== null ? marks : '');
            $('#modal-remarks').val(remarks || '');

            $('#evaluateModal').modal('show');
        });

        // Toggle Quick Grade Mode
        $('#toggleBatchGrade').on('click', function() {
            $('#standard-view').toggle();
            $('#batch-grade-view').toggle();
            $(this).toggleClass('btn-info btn-secondary');
            if ($(this).hasClass('btn-secondary')) {
                $(this).html('<i class="fas fa-eye mr-1"></i> View List Mode');
            } else {
                $(this).html('<i class="fas fa-edit mr-1"></i> Quick Grade All');
            }
        });
    });
</script>
@stop