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
    @php
        $present = $reportData['dailyData']->where('status', 'Present')->count();
        $absent  = $reportData['dailyData']->where('status', 'Absent')->count();
        $late    = $reportData['dailyData']->where('status', 'Late')->count();
        $onLeave = $reportData['dailyData']->whereNotIn('status', ['Present', 'Absent', 'Late'])->count();
    @endphp
    <div class="card-body">
        <div class="row mb-3">
            <div class="col"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-check"></i></span><div class="info-box-content"><span class="info-box-text">Present</span><span class="info-box-number">{{ $present }}</span></div></div></div>
            <div class="col"><div class="info-box mb-0"><span class="info-box-icon bg-danger"><i class="fas fa-times"></i></span><div class="info-box-content"><span class="info-box-text">Absent</span><span class="info-box-number">{{ $absent }}</span></div></div></div>
            <div class="col"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span><div class="info-box-content"><span class="info-box-text">Late</span><span class="info-box-number">{{ $late }}</span></div></div></div>
            <div class="col"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-plane"></i></span><div class="info-box-content"><span class="info-box-text">Leave / Other</span><span class="info-box-number">{{ $onLeave }}</span></div></div></div>
        </div>
        <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead><tr>
                <th>Staff ID</th><th>Staff Name</th><th>Department</th><th>Status</th>
                <th>Punch In</th><th>Punch Out</th><th>Worked</th><th>Source</th><th>Location</th><th>Remarks</th>
            </tr></thead>
            <tbody>
                @foreach($reportData['dailyData'] as $data)
                <tr>
                    <td>{{ $data->staff->staff_id_card }}</td>
                    <td>{{ $data->staff->user->name ?? '—' }}</td>
                    <td>{{ $data->staff->department }}</td>
                    <td>
                        @php $badgeClass = $data->status == 'Present' ? 'success' : ($data->status == 'Absent' ? 'danger' : 'warning'); @endphp
                        <span class="badge badge-{{ $badgeClass }}">{{ $data->status }}</span>
                        @if($data->record && $data->record->is_overridden)
                            <span class="badge badge-secondary" title="Manually adjusted by admin">edited</span>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $data->in ?? '—' }}</td>
                    <td class="text-nowrap">{{ $data->out ?? '—' }}</td>
                    <td class="text-nowrap">{{ $data->worked ?? '—' }}</td>
                    <td class="text-nowrap">
                        @if($data->source !== '—')
                            <span class="badge badge-light border">{{ $data->source }}</span>
                        @else — @endif
                        @if($data->mocked)<span class="badge badge-danger" title="Reported mock/fake GPS">FAKE GPS</span>@endif
                    </td>
                    <td class="text-nowrap">
                        @if($data->lat && $data->lng)
                            <a href="https://maps.google.com/?q={{ $data->lat }},{{ $data->lng }}" target="_blank" rel="noopener" title="{{ $data->location_status }}">
                                <i class="fas fa-map-marker-alt"></i> {{ $data->location_status ?: 'View' }}
                            </a>
                        @elseif($data->location_status)
                            {{ $data->location_status }}
                        @else — @endif
                        @if($data->device)<br><small class="text-muted" title="{{ $data->device }}"><i class="fas fa-mobile-alt"></i> {{ \Illuminate\Support\Str::limit($data->device, 8, '…') }}</small>@endif
                    </td>
                    <td>{{ $data->remarks }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
    @else
    <div class="card-body"><div class="alert alert-warning">No staff found for the selected criteria.</div></div>
    @endif
</div>