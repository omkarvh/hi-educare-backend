{{-- Attendance summary for the selected session. Expects: $attendance. --}}
<div class="card shadow-sm border-0 mb-4 h-100">
    <div class="card-header bg-white">
        <strong><i class="fas fa-calendar-check mr-1 text-info"></i> Attendance</strong>
        <span class="text-muted small">— selected session</span>
    </div>
    <div class="card-body">
        @if(empty($attendance['available']))
            <div class="text-center text-muted py-4">
                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                <p class="mb-0">This session has no date range, so attendance can't be resolved.</p>
            </div>
        @elseif(($attendance['total'] ?? 0) === 0)
            <div class="text-center text-muted py-4">
                <i class="fas fa-calendar-day fa-2x mb-2"></i>
                <p class="mb-0">No attendance marked in this session's date range.</p>
            </div>
        @else
            {{-- Headline % --}}
            <div class="text-center mb-3">
                <div class="display-4 font-weight-bold {{ $attendance['pct'] >= 75 ? 'text-success' : ($attendance['pct'] >= 50 ? 'text-warning' : 'text-danger') }}">
                    {{ $attendance['pct'] }}%
                </div>
                <div class="text-muted small">{{ $attendance['present'] }} present of {{ $attendance['total'] }} marked days</div>
            </div>

            {{-- Status breakdown --}}
            <div class="row text-center mb-3">
                <div class="col"><div class="h6 mb-0 text-success">{{ $attendance['present'] }}</div><div class="small text-muted">Present</div></div>
                <div class="col"><div class="h6 mb-0 text-danger">{{ $attendance['absent'] }}</div><div class="small text-muted">Absent</div></div>
                <div class="col"><div class="h6 mb-0 text-warning">{{ $attendance['late'] }}</div><div class="small text-muted">Late</div></div>
                <div class="col"><div class="h6 mb-0 text-info">{{ $attendance['half'] }}</div><div class="small text-muted">Half</div></div>
            </div>

            {{-- Monthly trend --}}
            <h6 class="text-muted small mb-2">Month-by-month</h6>
            <table class="table table-sm mb-0">
                <tbody>
                    @foreach($attendance['by_month'] as $month => $m)
                        <tr>
                            <td class="text-muted small">{{ $month }}</td>
                            <td>
                                <div class="progress" style="height: 16px;">
                                    <div class="progress-bar {{ $m['pct'] >= 75 ? 'bg-success' : ($m['pct'] >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                         role="progressbar" style="width: {{ $m['pct'] }}%;">
                                        {{ $m['pct'] }}%
                                    </div>
                                </div>
                            </td>
                            <td class="text-right text-muted small" style="width:70px;">{{ $m['present'] }}/{{ $m['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
