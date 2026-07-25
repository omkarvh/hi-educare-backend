@php
    $awards = $section->content['awards'] ?? [];
@endphp

@once('lp-awards_strip-css')
<style>
    .lp-awards { padding: var(--sect-pad) 0; }
    .lp-awards .lp-award-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem 1.5rem;
        height: 100%;
    }
    .lp-awards .lp-award-card h6 {
        font-family: var(--font-head);
        font-weight: 700;
        color: var(--dark);
        margin: 0 0 .15rem;
    }
    .lp-awards .lp-award-meta { color: var(--muted); font-size: .82rem; }
    .lp-awards .lp-award-year {
        margin-left: auto;
        background: var(--p-soft);
        color: var(--primary);
        font-weight: 800;
        border-radius: var(--r-pill);
        padding: .3rem .8rem;
        font-size: .8rem;
        flex-shrink: 0;
    }
</style>
@endonce

<section class="lp-awards">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? '🏆 Recognition'"
            :title="$section->title"
            :subtitle="$section->subtitle" />

        <div class="row g-3 justify-content-center">
            @foreach($awards as $award)
                <div class="col-md-6 col-lg-4">
                    <div class="lp-card lp-award-card">
                        <span class="lp-icon-tile"><i class="{{ $award['icon'] ?? 'fas fa-trophy' }}"></i></span>
                        <div>
                            <h6>{{ $award['title'] ?? '' }}</h6>
                            <div class="lp-award-meta">{{ $award['org'] ?? '' }}</div>
                        </div>
                        @if(!empty($award['year']))
                            <span class="lp-award-year">{{ $award['year'] }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
