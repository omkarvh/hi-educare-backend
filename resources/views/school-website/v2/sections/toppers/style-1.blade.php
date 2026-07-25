@php
    /**
     * Live result showcase — pass % chips + toppers podium for the latest
     * publicly published exam. Toppers appear only when that exam opted in
     * (show_public_toppers). Hidden entirely when no public results exist.
     */
    $show = data_get($erp, 'resultShowcase');
    $summary = $show['summary'] ?? null;
    $toppers = collect($show['toppers'] ?? [])->take(3);
@endphp
@if($show && $summary && ($summary['appeared'] ?? 0) > 0)
<section class="sw-section swtop">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Proud Moments') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', $show['exam']->name.' — Our Performance') }}</h2>
        </div>

        <div class="swtop-stats">
            <div class="swtop-stat">
                <div class="swtop-num">{{ $summary['pass_pct'] }}<small>%</small></div>
                <div class="swtop-lbl">Pass Percentage</div>
            </div>
            <div class="swtop-stat">
                <div class="swtop-num">{{ number_format($summary['appeared']) }}</div>
                <div class="swtop-lbl">Students Appeared</div>
            </div>
            <div class="swtop-stat">
                <div class="swtop-num">{{ $summary['highest_pct'] }}<small>%</small></div>
                <div class="swtop-lbl">Highest Score</div>
            </div>
            <div class="swtop-stat">
                <div class="swtop-num">{{ $summary['average_pct'] }}<small>%</small></div>
                <div class="swtop-lbl">Class Average</div>
            </div>
        </div>

        @if($toppers->count())
            <div class="swtop-podium">
                @foreach($toppers as $i => $t)
                    <div class="swtop-card swtop-rank{{ $t['rank'] }}">
                        <span class="swtop-medal">{!! \App\Services\SchoolWebsite\SwIcons::svg($t['rank'] == 1 ? 'trophy' : 'award', 24) !!}</span>
                        <span class="swtop-rankno">#{{ $t['rank'] }}</span>
                        {{-- student is {id,name,roll_no,admission_no}; show ONLY the name —
                             the admission number is a lookup credential, never public --}}
                        <strong class="swtop-name">{{ is_array($t['student']) ? ($t['student']['name'] ?? '') : $t['student'] }}</strong>
                        <span class="swtop-pct">{{ $t['percentage'] }}%</span>
                        @if(!empty($t['grade']))<span class="swtop-grade">Grade {{ $t['grade'] }}</span>@endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
@push('styles')
<style>
    .swtop-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:20px;margin-bottom:44px}
    .swtop-stat{text-align:center;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:26px 14px}
    .swtop-num{font-family:var(--sw-serif);font-size:2.6rem;font-weight:700;color:var(--sw-primary);line-height:1}
    .swtop-num small{font-size:1.2rem}
    .swtop-lbl{color:var(--sw-muted);font-weight:600;font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;margin-top:8px}
    .swtop-podium{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;max-width:820px;margin:0 auto}
    .swtop-card{display:flex;flex-direction:column;align-items:center;gap:4px;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:28px 18px;position:relative}
    .swtop-card.swtop-rank1{border-top:4px solid var(--sw-accent);transform:translateY(-10px);box-shadow:0 18px 40px rgba(17,24,39,.1)}
    .swtop-medal{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--sw-accent) 18%,transparent);color:var(--sw-accent);margin-bottom:6px}
    .swtop-rankno{font-size:.78rem;font-weight:800;color:var(--sw-muted);letter-spacing:.08em}
    .swtop-name{font-family:var(--sw-serif);font-size:1.08rem;color:var(--sw-fg);text-align:center}
    .swtop-pct{font-weight:800;color:var(--sw-primary);font-size:1.25rem}
    .swtop-grade{font-size:.78rem;color:var(--sw-muted)}
    @media(max-width:700px){.swtop-podium{grid-template-columns:1fr}.swtop-card.swtop-rank1{transform:none}}
</style>
@endpush
