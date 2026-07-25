<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Monthly Register</h3>
        <form action="{{ route('school.reports.attendance.student.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="monthly_register">
            <input type="hidden" name="class_id" value="{{ request()->input('class_id') }}">
            <input type="hidden" name="section_id" value="{{ request()->input('section_id') }}">
            <input type="hidden" name="month" value="{{ request()->input('month') }}">
            <input type="hidden" name="year" value="{{ request()->input('year') }}">
            <button type="submit" name="export_type" value="pdf" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export as PDF</button>
        </form>
    </div>
    @if($reportData['attendanceData']->isNotEmpty())
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped text-center table-sm">
                <thead>
                    <tr style="background-color: #f4f6f9;">
                        <th>Roll #</th>
                        <th class="text-left" style="min-width: 150px;">Student Name</th>
                        @foreach($reportData['dateHeaders'] as $date)
                            <th>{{ $date->format('d') }}</th>
                        @endforeach
                        <th class="bg-success">P</th><th class="bg-danger">A</th><th class="bg-warning">L</th><th class="bg-info">H</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['attendanceData'] as $data)
                        <tr>
                            <td>{{ $data->student->roll_no }}</td>
                            <td class="text-left">{{ $data->student->first_name }} {{ $data->student->last_name }}</td>
                            @foreach($data->daily_records as $status)
                                <td>
                                    @if($status == 'P') <span class="text-success font-weight-bold">P</span>
                                    @elseif($status == 'A') <span class="text-danger font-weight-bold">A</span>
                                    @elseif($status == 'L') <span class="text-warning font-weight-bold">L</span>
                                    @elseif($status == 'H') <span class="text-info font-weight-bold">H</span>
                                    @else - @endif
                                </td>
                            @endforeach
                            <td class="bg-success font-weight-bold">{{ $data->summary['P'] }}</td>
                            <td class="bg-danger font-weight-bold">{{ $data->summary['A'] }}</td>
                            <td class="bg-warning font-weight-bold">{{ $data->summary['L'] }}</td>
                            <td class="bg-info font-weight-bold">{{ $data->summary['H'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3"><strong>Legend:</strong> P - Present, A - Absent, L - Late, H - Half Day</div>
    </div>
    @else
    <div class="card-body">
        <div class="alert alert-warning">No student data found to generate a register.</div>
    </div>
    @endif
</div>