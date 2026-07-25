{{-- One branch tile on the Group Admin dashboard (.pw-cw skin). Expects $branch. --}}
<div class="pwcw-card anim d5">
    <div class="card-hd">
        <div>
            <div class="pwcw-card-title">{{ $branch['name'] }}</div>
            @if($branch['expires_at'])
                <div class="card-sub"><i class="far fa-calendar-alt" style="margin-right:4px;"></i>Renews {{ \Carbon\Carbon::parse($branch['expires_at'])->format('d M Y') }}</div>
            @endif
        </div>
        <span class="pwsa-chip" style="{{ ($branch['status'] ?? '') === 'active' ? 'background:var(--success-bg);color:var(--success);' : 'background:var(--content-bg);color:var(--text-tertiary);' }}">{{ ucfirst($branch['status'] ?? 'unknown') }}</span>
    </div>
    <div class="card-bd">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <div style="padding:12px;border-radius:var(--radius-sm);background:var(--info-bg);text-align:center;">
                <div style="font-size:20px;font-weight:800;color:var(--info);">{{ number_format($branch['students']) }}</div>
                <div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Students</div>
            </div>
            <div style="padding:12px;border-radius:var(--radius-sm);background:rgba(124,58,237,0.07);text-align:center;">
                <div style="font-size:20px;font-weight:800;color:#7c3aed;">{{ number_format($branch['staff']) }}</div>
                <div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Staff</div>
            </div>
            <div style="padding:12px;border-radius:var(--radius-sm);background:var(--success-bg);text-align:center;">
                <div style="font-size:20px;font-weight:800;color:var(--success);">{{ $branch['attendance_pct'] === null ? '—' : $branch['attendance_pct'] . '%' }}</div>
                <div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">{{ $branch['attendance_taken'] ? 'Present today' : 'Not marked' }}</div>
            </div>
            <div style="padding:12px;border-radius:var(--radius-sm);background:var(--accent-bg);text-align:center;">
                <div style="font-size:20px;font-weight:800;color:var(--accent-dark);">{{ $branch['currency'] }}{{ number_format($branch['collected_month']) }}</div>
                <div style="font-size:10px;color:var(--text-tertiary);font-weight:500;">Collected (MTD)</div>
            </div>
        </div>
        <div style="margin-top:14px;text-align:right;">
            <a href="{{ route('superadmin.schools.analytics', $branch['id']) }}" class="pwcw-btn pwcw-btn-outline" style="padding:6px 12px;">Branch details <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</div>
