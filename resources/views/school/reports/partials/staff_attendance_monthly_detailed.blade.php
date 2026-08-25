<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Staff Monthly Detailed — {{ $reportData['monthName'] }} {{ $reportData['year'] }}</h3>
        <form action="{{ route('school.reports.staff-attendance.export') }}" method="POST" class="form-inline">
            @csrf
            <input type="hidden" name="report_type" value="monthly_detailed">
            <input type="hidden" name="department_id" value="{{ request()->input('department_id') }}">
            <input type="hidden" name="month" value="{{ request()->input('month') }}">
            <input type="hidden" name="year" value="{{ request()->input('year') }}">
            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-download"></i> Export PDF</button>
        </form>
    </div>
    <div class="card-body">
        @if($reportData['detailedData']->isNotEmpty())
            @foreach($reportData['detailedData'] as $row)
                <div class="card card-outline card-primary mb-3">
                    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                        <div>
                            <strong>{{ $row->staff->user->name ?? '—' }}</strong>
                            <span class="text-muted">· {{ $row->staff->staff_id_card }} · {{ $row->staff->department }}</span>
                        </div>
                        <div style="gap:6px;" class="d-flex flex-wrap align-items-center">
                            <span class="badge badge-success">P {{ $row->summary['P'] }}</span>
                            <span class="badge badge-danger">A {{ $row->summary['A'] }}</span>
                            <span class="badge badge-warning">L {{ $row->summary['L'] }}</span>
                            <span class="badge badge-info">H {{ $row->summary['H'] }}</span>
                            <span class="badge badge-dark"><i class="fas fa-business-time mr-1"></i>{{ $row->worked_total }}</span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Date</th><th>Day</th><th>Status</th>
                                    <th>Punch In</th><th>Punch Out</th><th>Worked</th><th>Source</th><th>Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($row->days as $d)
                                    <tr @if($d->is_weekend) style="background:#fafafa;" @endif>
                                        <td class="text-nowrap">{{ $d->date }}</td>
                                        <td class="text-nowrap {{ $d->is_weekend ? 'text-muted' : '' }}">{{ $d->weekday }}</td>
                                        <td>
                                            @if($d->has_record)
                                                @php $bc = $d->status == 'Present' ? 'success' : ($d->status == 'Absent' ? 'danger' : 'warning'); @endphp
                                                <span class="badge badge-{{ $bc }}">{{ $d->status }}</span>
                                                @if($d->overridden)<span class="badge badge-secondary" title="Manually adjusted">edited</span>@endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $d->in ?? '—' }}</td>
                                        <td class="text-nowrap">{{ $d->out ?? '—' }}</td>
                                        <td class="text-nowrap">{{ $d->worked ?? '—' }}</td>
                                        <td class="text-nowrap">
                                            @if($d->source !== '—')<span class="badge badge-light border">{{ $d->source }}</span>@else — @endif
                                            @if($d->mocked)<span class="badge badge-danger" title="Mock/fake GPS">FAKE</span>@endif
                                        </td>
                                        <td class="text-nowrap">
                                            @if($d->lat && $d->lng)
                                                <a href="https://maps.google.com/?q={{ $d->lat }},{{ $d->lng }}" target="_blank" rel="noopener" title="{{ $d->location_status }}">
                                                    <i class="fas fa-map-marker-alt"></i> {{ $d->location_status ?: 'View' }}
                                                </a>
                                            @elseif($d->location_status)
                                                {{ $d->location_status }}
                                            @else — @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        @else
            <div class="alert alert-warning mb-0">No staff found for the selected criteria.</div>
        @endif
    </div>
</div>
