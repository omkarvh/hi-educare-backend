@php
    $bgImage = $section->background_image;
    $stats = $section->content['stats'] ?? [
        ['icon' => 'fas fa-university', 'number' => '5', 'label' => 'Schools'],
        ['icon' => 'fas fa-user-graduate', 'number' => '500', 'label' => 'Students'],
        ['icon' => 'fas fa-chalkboard-teacher', 'number' => '50', 'label' => 'Teachers'],
        ['icon' => 'fas fa-globe-americas', 'number' => '12', 'label' => 'Countries'],
    ];
@endphp

@once('lp-stats_counter-css')
<style>
    .lp-stats { padding: var(--sect-pad) 0; position: relative; overflow: hidden; background: var(--bg-soft); }
    .lp-stats .lp-stats-dots {
        position: absolute;
        inset: 0;
        opacity: .05;
        background-image: radial-gradient(var(--dark) 1px, transparent 1px);
        background-size: 20px 20px;
        pointer-events: none;
    }
    .lp-stats .lp-stat-card {
        text-align: center;
        padding: 1.75rem 1rem 1.5rem;
        height: 100%;
        border-bottom: 3px solid var(--primary);
    }
    .lp-stats .lp-stat-icon {
        width: 64px;
        height: 64px;
        font-size: 1.5rem;
        border-radius: 50%;
        margin-bottom: 1rem;
        transition: transform .2s ease;
    }
    .lp-stats .lp-stat-card:hover .lp-stat-icon { transform: scale(1.08); }
    .lp-stats .lp-stat-number {
        font-family: var(--font-head);
        font-weight: 700;
        color: var(--dark);
        font-size: clamp(1.8rem, 1.2rem + 1.8vw, 3rem);
        margin-bottom: .25rem;
    }
    .lp-stats .lp-stat-number .lp-accent { color: var(--primary); }
    .lp-stats .lp-stat-label {
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        font-size: clamp(.7rem, .65rem + .2vw, .95rem);
    }
</style>
@endonce

<section class="lp-stats"
    style="{{ $bgImage ? 'background-image: url(' . \App\Support\Media::url($bgImage) . '); background-size: cover; background-position: center;' : ($section->background_color ? 'background-color: ' . $section->background_color . ';' : '') }}">
    @if(!$bgImage)
        <div class="lp-stats-dots"></div>
    @endif

    <div class="container position-relative">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Our Impact'"
            :title="$section->title"
            :subtitle="$section->content['description'] ?? null" />

        <div class="row g-3 g-md-4 justify-content-center">
            @foreach($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="lp-card lp-stat-card">
                        <span class="lp-icon-tile lp-stat-icon"><i class="{{ $stat['icon'] ?? 'fas fa-graduation-cap' }}"></i></span>
                        <div class="lp-stat-number">
                            <span class="counter" data-target="{{ $stat['number'] ?? 0 }}">0</span><span class="lp-accent">+</span>
                        </div>
                        <div class="lp-stat-label">{{ $stat['label'] ?? 'Label' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const counters = document.querySelectorAll('.lp-stats .counter');
            const speed = 200;

            const animateCounters = () => {
                counters.forEach(counter => {
                    const updateCount = () => {
                        const target = +counter.getAttribute('data-target');
                        const count = +counter.innerText;
                        const inc = target / speed;

                        if (count < target) {
                            counter.innerText = Math.ceil(count + inc);
                            setTimeout(updateCount, 25);
                        } else {
                            counter.innerText = target;
                        }
                    };
                    updateCount();
                });
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounters();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.2 });

            const section = document.querySelector('.lp-stats');
            if (section) observer.observe(section);
        });
    </script>
</section>
