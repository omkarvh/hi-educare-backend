<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Staff Daily Attendance for {{ \Carbon\Carbon::createFromFormat('m/d/Y', request('date'))->format('d F, Y') }}</h3>
        <form action="{{ route('school.reports.staff-attendance.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="daily_report">
            <input type="hidden" name="department_id" value="{{ request()->input('department_id') }}">
            <input type="hidden" name="date" value="{{ request()->input('date') }}">
            <button type="submit" name="export_type" value="pdf" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export PDF</button>
        </form>
    </div>
    @if($reportData['dailyData']->isNotEmpty())
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead><tr><th>Staff ID</th><th>Staff Name</th><th>Department</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
                @foreach($reportData['dailyData'] as $data)
                <tr>
                    <td>{{ $data->staff->staff_id_card }}</td>
                    <td>{{ $data->staff->user->name }}</td>
                    <td>{{ $data->staff->department }}</td>
                    <td>
                        @php $badgeClass = $data->status == 'Present' ? 'success' : ($data->status == 'Absent' ? 'danger' : 'warning'); @endphp
                        <span class="badge badge-{{ $badgeClass }}">{{ $data->status }}</span>
                    </td>
                    <td>{{ $data->remarks }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="card-body"><div class="alert alert-warning">No staff found for the selected criteria.</div></div>
    @endif
</div>