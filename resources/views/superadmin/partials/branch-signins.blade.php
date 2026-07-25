{{-- Recent sign-ins for the branches this Group Admin manages (.pw-cw skin).
     LoginLog is school-scoped, so this list can never span other schools. --}}
<div class="pwcw-card anim d6">
    <div class="card-hd">
        <div><div class="pwcw-card-title"><i class="fas fa-key" style="margin-right:6px;color:var(--accent);font-size:13px;"></i>Recent Sign-ins</div><div class="card-sub">Across your {{ Str::plural('branch', $totalBranches ?? 1) }}</div></div>
    </div>
    <div class="activity-feed pwcw-scroll" style="max-height:400px;">
        @php $pwsaLoginGrads = ['grad-violet', 'grad-sky', 'grad-teal', 'grad-amber', 'grad-emerald', 'grad-rose']; @endphp
        @forelse($recentLogins as $i => $log)
            <div class="act-item">
                <div class="act-icon" style="background:var(--{{ $pwsaLoginGrads[$i % count($pwsaLoginGrads)] }});"><i class="fas fa-key"></i></div>
                <div class="act-body">
                    <div class="act-text"><strong>{{ $log->user?->name ?? 'Unknown user' }}</strong> <span style="color:var(--text-tertiary);font-weight:500;">({{ ucfirst(str_replace('_', ' ', $log->user?->user_type ?? 'user')) }})</span></div>
                    <div class="act-meta">
                        @if($showBranchName ?? true)<span><i class="fas fa-university" style="margin-right:3px;"></i>{{ $log->school?->name ?? 'N/A' }}</span>@endif
                        <span>{{ optional($log->login_at)->diffForHumans() ?? '—' }}</span>
                    </div>
                </div>
                @if($log->login_at)
                <div class="act-time" title="{{ $log->login_at->format('M d, Y - h:i A') }}">
                    <span class="act-time-d">{{ $log->login_at->format('M d') }}</span>
                    <span class="act-time-t">{{ $log->login_at->format('h:i A') }}</span>
                </div>
                @endif
            </div>
        @empty
            <div style="text-align:center;padding:28px 16px;color:var(--text-tertiary);font-size:12px;">No sign-in activity recorded yet.</div>
        @endforelse
    </div>
</div>
