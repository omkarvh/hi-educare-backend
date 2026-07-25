<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center bg-primary">
        <h3 class="card-title text-white">Attendance for {{ $reportData['student']->first_name }} {{ $reportData['student']->last_name }} ({{ $reportData['monthName'] }} {{ $reportData['year'] }})</h3>
        <form action="{{ route('school.reports.attendance.student.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="single_student">
            <input type="hidden" name="student_id" value="{{ request()->input('student_id') }}">
            <input type="hidden" name="month" value="{{ request()->input('month') }}">
            <input type="hidden" name="year" value="{{ request()->input('year') }}">
            <button type="submit" name="export_type" value="pdf" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export PDF</button>
        </form>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            @foreach($reportData['summary'] as $status => $count)
                <div class="col-md-2 col-6">
                    <div class="info-box bg-{{ $status == 'Present' ? 'success' : ($status == 'Absent' ? 'danger' : ($status == 'Late' ? 'warning' : 'info')) }}">
                        <div class="info-box-content">
                            <span class="info-box-text">{{ $status }}</span>
                            <span class="info-box-number">{{ $count }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th style="width: 15%;">Date</th>
                        <th style="width: 15%;">Status</th>
                        <th>Punch In</th>
                        <th>Punch Out</th>
                        <th>Duration</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['dailyData'] as $data)
                        <tr>
                            <td>{{ $data->date->format('d M, Y') }} ({{ $data->date->format('D') }})</td>
                            <td>
                                @php
                                    $badge = 'secondary';
                                    if ($data->status == 'Present') $badge = 'success';
                                    elseif ($data->status == 'Absent') $badge = 'danger';
                                    elseif ($data->status == 'Late') $badge = 'warning';
                                    elseif ($data->status == 'Half Day') $badge = 'info';
                                @endphp
                                <span class="badge badge-{{ $badge }}">{{ $data->status }}</span>
                            </td>
                            <td>{{ $data->punch_in ? $data->punch_in->format('h:i A') : '-' }}</td>
                            <td>{{ $data->punch_out ? $data->punch_out->format('h:i A') : '-' }}</td>
                            <td><code>{{ $data->duration ?? '-' }}</code></td>
                            <td>{{ $data->remarks }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
