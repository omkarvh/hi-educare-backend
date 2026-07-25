@php
    $bgImage = $section->background_image;
    $title = $section->title ?? 'Flexible Pricing Packages';
    $subtitle = $section->content['subtitle'] ?? 'Choose the best plan to transform your school management experience.';
    $highlight = $section->content['highlight'] ?? '';
@endphp

@once('lp-pricing-css')
<style>
    .lp-pricing { padding: var(--sect-pad) 0; position: relative; overflow: hidden; }
    .lp-pricing .lp-price-card {
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
        text-align: center;
        padding: 2.25rem 1.75rem;
        z-index: 1;
    }
    .lp-pricing .lp-price-card.popular {
        border: 2px solid var(--primary);
        box-shadow: 0 12px 32px -12px var(--p-border);
        z-index: 2;
    }
    @media (min-width: 992px) {
        .lp-pricing .lp-price-card.popular { transform: scale(1.04); }
        .lp-pricing .lp-price-card.popular:hover { transform: scale(1.04) translateY(-3px); }
    }
    .lp-pricing .lp-popular-badge {
        position: absolute;
        top: 0;
        right: 0;
        background: var(--primary);
        color: #fff;
        padding: .4rem 1.2rem;
        font-size: .72rem;
        font-weight: 700;
        border-bottom-left-radius: var(--r-card);
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .lp-pricing .lp-plan-name {
        text-transform: uppercase;
        color: var(--muted);
        font-weight: 700;
        letter-spacing: .06em;
        font-size: .85rem;
        margin-bottom: 1.25rem;
    }
    .lp-pricing .lp-price-tag {
        font-family: var(--font-head);
        font-weight: 800;
        color: var(--dark);
        font-size: clamp(2.2rem, 1.6rem + 1.8vw, 3.2rem);
    }
    .lp-pricing .lp-price-period { font-size: 1rem; color: var(--muted); font-weight: 500; }
    .lp-pricing .lp-feature-list { text-align: left; margin: 1.5rem auto 2rem; }
    .lp-pricing .lp-feature-list li { margin-bottom: .8rem; color: var(--text); }
    .lp-pricing .lp-feature-list li.is-off { color: var(--muted); text-decoration: line-through; }
    .lp-pricing .lp-feature-list i { color: var(--ok); margin-right: .5rem; }
    .lp-pricing .lp-feature-list li.is-off i { color: var(--muted); }
</style>
@endonce

<section id="pricing" class="lp-pricing {{ !$bgImage && !$section->background_color ? '' : '' }}"
    style="{{ $bgImage ? 'background-image: url(' . \App\Support\Media::url($bgImage) . '); background-size: cover; background-position: center;' : ($section->background_color ? 'background-color: ' . $section->background_color . ';' : '') }}">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$highlight ?: 'Pricing'"
            :title="$title"
            :subtitle="$subtitle" />

        <div class="row justify-content-center align-items-stretch">
            @if(isset($plans) && $plans->count() > 0)
                @foreach($plans as $plan)
                    @php $isPopular = $plan->name == 'Standard' || $plan->is_popular; @endphp
                    <div class="col-lg-4 mb-4">
                        <div class="lp-card lp-price-card {{ $isPopular ? 'popular' : '' }}">
                            @if($isPopular)
                                <div class="lp-popular-badge">Most Popular</div>
                            @endif

                            <div class="lp-plan-name">{{ $plan->name }}</div>

                            <div class="mb-3">
                                <span class="lp-price-tag">₹{{ number_format($plan->price_monthly) }}</span>
                                <span class="lp-price-period">/ month</span>
                            </div>

                            <ul class="list-unstyled lp-feature-list">
                                <li><i class="fas fa-check-circle"></i> <strong>{{ $plan->max_students }}</strong> Students Limit</li>
                                <li><i class="fas fa-check-circle"></i> <strong>{{ $plan->max_staff ?? 'Unlimited' }}</strong> Staff Accounts</li>
                                <li><i class="fas fa-check-circle"></i> Cloud Storage {{ $plan->storage_limit_mb >= 1024 ? round($plan->storage_limit_mb / 1024, 1) . 'GB' : $plan->storage_limit_mb . 'MB' }}</li>
                                <li><i class="fas fa-check-circle"></i> Email &amp; SMS Alerts</li>
                                <li class="{{ $plan->price_monthly > 0 ? '' : 'is-off' }}"><i class="fas {{ $plan->price_monthly > 0 ? 'fa-check-circle' : 'fa-times-circle' }}"></i> Premium Support</li>
                            </ul>

                            <div class="mt-auto">
                                <a href="{{ route('register', ['plan' => $plan->id]) }}" class="{{ $isPopular ? 'lp-btn' : 'lp-btn-ghost' }} w-100">
                                    Choose {{ $plan->name }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="col-12 text-center py-5">
                    <p class="text-muted">No plans currently active. Please contact support.</p>
                </div>
            @endif
        </div>
    </div>
</section>
