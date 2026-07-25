<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Biometric Attendance Log</h3>
         <form action="{{ route('school.reports.attendance.student.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="biometric_log">
            <input type="hidden" name="class_id" value="{{ request()->input('class_id') }}">
            <input type="hidden" name="section_id" value="{{ request()->input('section_id') }}">
            <input type="hidden" name="date_range" value="{{ request()->input('date_range') }}">
            <button type="submit" name="export_type" value="pdf" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export as PDF</button>
        </form>
    </div>
    @if($reportData['logData']->isNotEmpty())
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Name</th>
                    <th>Admission No</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['logData'] as $index => $attendance)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $attendance->student->first_name }} {{ $attendance->student->last_name }}</td>
                    <td>{{ $attendance->student->admission_no }}</td>
                    <td>{{ $attendance->attendance_date->format('d M, Y') }}</td>
                    <td><span class="badge badge-success">{{ $attendance->status }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="card-body">
        <div class="alert alert-warning">No biometric attendance logs found for the selected criteria.</div>
    </div>
    @endif
</div>