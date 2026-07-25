{{-- Cross-branch comparison (.pw-cw skin). Only rendered when there is more than
     one branch: a single-row table would just repeat the card above it. --}}
<div class="pwcw-card anim d6">
    <div class="card-hd">
        <div><div class="pwcw-card-title"><i class="fas fa-balance-scale" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Branch Comparison</div><div class="card-sub">Side by side, largest first</div></div>
    </div>
    <div class="card-bd pwcw-scroll" style="padding-top:10px;max-height:360px;">
        <table class="due-table">
            <thead>
                <tr>
                    <th>Branch</th>
                    <th style="text-align:right;">Students</th>
                    <th style="text-align:right;">Staff</th>
                    <th style="text-align:right;">Attendance</th>
                    <th style="text-align:right;">Collected (MTD)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($branches->sortByDesc('students') as $branch)
                    <tr>
                        <td><span class="due-name">{{ $branch['name'] }}</span></td>
                        <td style="text-align:right;">{{ number_format($branch['students']) }}</td>
                        <td style="text-align:right;">{{ number_format($branch['staff']) }}</td>
                        <td style="text-align:right;">
                            @if($branch['attendance_pct'] === null)
                                <span style="color:var(--text-muted);" title="Attendance not marked yet">&mdash;</span>
                            @else
                                @php $pwsaAttStyle = $branch['attendance_pct'] >= 85 ? 'background:var(--success-bg);color:var(--success);' : ($branch['attendance_pct'] >= 70 ? 'background:var(--warning-bg);color:var(--warning);' : 'background:var(--danger-bg);color:var(--danger);'); @endphp
                                <span class="pwsa-chip" style="{{ $pwsaAttStyle }}">{{ $branch['attendance_pct'] }}%</span>
                            @endif
                        </td>
                        <td style="text-align:right;font-weight:700;">{{ $branch['currency'] }}{{ number_format($branch['collected_month']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
