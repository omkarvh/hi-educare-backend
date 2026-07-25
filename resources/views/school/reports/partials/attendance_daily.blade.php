<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Daily Attendance for {{ \Carbon\Carbon::createFromFormat('m/d/Y', request('date'))->format('d F, Y') }}</h3>
        <form action="{{ route('school.reports.attendance.student.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="daily_report">
            <input type="hidden" name="class_id" value="{{ request()->input('class_id') }}">
            <input type="hidden" name="section_id" value="{{ request()->input('section_id') }}">
            <input type="hidden" name="date" value="{{ request()->input('date') }}">
            <button type="submit" name="export_type" value="pdf" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export as PDF</button>
        </form>
    </div>
    @if($reportData['dailyData']->isNotEmpty())
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Roll #</th>
                    <th>Student Name</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['dailyData'] as $data)
                <tr>
                    <td>{{ $data->student->roll_no }}</td>
                    <td>{{ $data->student->first_name }} {{ $data->student->last_name }}</td>
                    <td>
                        @php
                            $badgeClass = 'secondary';
                            if ($data->status == 'Present') $badgeClass = 'success';
                            elseif ($data->status == 'Absent') $badgeClass = 'danger';
                            elseif ($data->status == 'Late') $badgeClass = 'warning';
                            elseif ($data->status == 'Half Day') $badgeClass = 'info';
                        @endphp
                        <span class="badge badge-{{ $badgeClass }}">{{ $data->status }}</span>
                    </td>
                    <td>{{ $data->remarks }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
     <div class="card-body">
        <div class="alert alert-warning">No student data found for the selected criteria.</div>
    </div>
    @endif
</div>