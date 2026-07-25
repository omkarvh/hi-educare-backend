@extends('adminlte::page')

@section('title', 'Attendance Report - ' . $liveClass->title)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3>Live Class Attendance Report</h3>
            <p class="text-muted mb-0">{{ $liveClass->title }} | {{ optional($liveClass->subject)->name }} (@term('class') {{ optional($liveClass->schoolClass)->name }})</p>
        </div>
        <div>
            <a href="{{ route('school.study-center.live-classes.attendance.export', $liveClass) }}" class="btn btn-success">
                <i class="fas fa-file-csv mr-1"></i> Export CSV
            </a>
            <a href="{{ route('school.study-center.live-classes.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back to Hub
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('school.partials._alerts')

    {{-- Stats Row --}}
    <div class="row">
        <div class="col-lg-2 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['total'] }}</h3>
                    <p>Total Students</p>
                </div>
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['present'] }}</h3>
                    <p>Present</p>
                </div>
                <div class="icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $stats['late'] }}</h3>
                    <p>Late</p>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-6">
            <div class="small-box bg-orange text-white">
                <div class="inner">
                    <h3>{{ $stats['left_early'] }}</h3>
                    <p>Left Early</p>
                </div>
                <div class="icon">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $stats['insufficient'] }}</h3>
                    <p>Insufficient</p>
                </div>
                <div class="icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3>{{ $stats['absent'] }}</h3>
                    <p>Absent</p>
                </div>
                <div class="icon">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Progress Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="font-weight-bold">Class Attendance Percentage</h5>
            <div class="progress mb-2" style="height: 25px; border-radius: 8px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" 
                     style="width: {{ $attendancePercentage }}%; font-weight: bold; line-height: 25px;" 
                     aria-valuenow="{{ $attendancePercentage }}" aria-valuemin="0" aria-valuemax="100">
                    {{ $attendancePercentage }}%
                </div>
            </div>
            <small class="text-muted">Calculated as present, late, left early and insufficient students over total strength.</small>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card">
        <div class="card-header bg-primary">
            <h3 class="card-title">Student Attendance Logs</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="attendance-table">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Status Badge</th>
                            <th>First Joined</th>
                            <th>Last Left</th>
                            <th>Total Duration</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($processedStudents as $item)
                            <tr>
                                <td>{{ $item['student']->roll_no ?? 'N/A' }}</td>
                                <td>{{ $item['student']->user->name }}</td>
                                <td>
                                    @if($item['status'] === 'present')
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i> Present</span>
                                    @elseif($item['status'] === 'late')
                                        <span class="badge badge-warning px-2 py-1"><i class="fas fa-clock mr-1"></i> Late</span>
                                    @elseif($item['status'] === 'left_early')
                                        <span class="badge badge-orange text-white px-2 py-1"><i class="fas fa-sign-out-alt mr-1"></i> Left Early</span>
                                    @elseif($item['status'] === 'insufficient')
                                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i> Insufficient</span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-1"><i class="fas fa-times mr-1"></i> Absent</span>
                                    @endif
                                </td>
                                <td>{{ $item['joined_at'] ? $item['joined_at']->format('h:i A') : '-' }}</td>
                                <td>{{ $item['left_at'] ? $item['left_at']->format('h:i A') : ($item['joined_at'] ? 'In Room' : '-') }}</td>
                                <td>
                                    <strong>{{ $item['duration'] }}</strong> mins
                                </td>
                                <td>
                                    <button class="btn btn-xs btn-outline-primary manual-override-btn" 
                                            data-student-id="{{ $item['student']->id }}" 
                                            data-student-name="{{ $item['student']->user->name }}" 
                                            data-current-status="{{ $item['status'] }}">
                                        <i class="fas fa-edit"></i> Override
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Manual Attendance Modal --}}
    <div class="modal fade" id="manualAttendanceModal" tabindex="-1" role="dialog" aria-labelledby="manualAttendanceModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('school.study-center.live-classes.attendance.manual', $liveClass) }}" method="POST">
                @csrf
                <input type="hidden" name="student_id" id="modal-student-id">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="manualAttendanceModalLabel">Override Attendance</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Override attendance status for student: <strong id="modal-student-name"></strong></p>
                        <div class="form-group">
                            <label for="override-status">Select New Status</label>
                            <select name="status" id="override-status" class="form-control" required>
                                <option value="present">Mark Present (Class Duration)</option>
                                <option value="absent">Mark Absent (Clear Logs)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop

@section('css')
<style>
.bg-orange {
    background-color: #fd7e14 !important;
}
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#attendance-table').DataTable({
            "responsive": true,
            "autoWidth": false,
            "order": [[ 0, "asc" ]]
        });

        $('.manual-override-btn').on('click', function() {
            const studentId = $(this).data('student-id');
            const studentName = $(this).data('student-name');
            const status = $(this).data('current-status');

            $('#modal-student-id').val(studentId);
            $('#modal-student-name').text(studentName);
            
            if (status === 'absent') {
                $('#override-status').val('present');
            } else {
                $('#override-status').val('absent');
            }

            $('#manualAttendanceModal').modal('show');
        });
    });
</script>
@stop
