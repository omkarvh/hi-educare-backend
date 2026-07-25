@php
    $content = $section->content ?? ['testimonials' => []];
    $testimonials = $content['testimonials'] ?? [];
@endphp

@once('lp-testimonials_grid-css')
<style>
    .lp-tst { padding: var(--sect-pad) 0; }
    .lp-tst .lp-tst-card { padding: 1.5rem; height: 100%; }
    .lp-tst .lp-tst-stars { color: #f59e0b; margin-bottom: .75rem; }
    .lp-tst .lp-tst-quote { color: var(--muted); margin-bottom: 1.25rem; }
    .lp-tst .lp-tst-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--primary);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: var(--font-head);
        font-weight: 700;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .lp-tst .lp-tst-name {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: .95rem;
        color: var(--dark);
        margin: 0;
    }
</style>
@endonce

<section class="lp-tst" @if($section->background_color) style="background: {{ $section->background_color }};" @endif>
    <div class="container">
        @if($section->title)
            <x-landing.section-head
                :eyebrow="$content['eyebrow'] ?? 'Testimonials'"
                :title="$section->title"
                :subtitle="$section->subtitle" />
        @endif

        <div class="row g-4">
            @foreach($testimonials as $testimonial)
                <div class="col-md-4">
                    <div class="lp-card lp-tst-card">
                        <div class="lp-tst-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="lp-tst-quote">"{{ $testimonial['quote'] ?? 'No quote provided.' }}"</p>
                        <div class="d-flex align-items-center gap-3">
                            <div class="lp-tst-avatar">{{ substr($testimonial['name'] ?? 'U', 0, 1) }}</div>
                            <div>
                                <h6 class="lp-tst-name">{{ $testimonial['name'] ?? 'User Name' }}</h6>
                                <small class="text-muted">{{ $testimonial['role'] ?? 'Role' }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
