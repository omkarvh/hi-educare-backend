@php
    $features = $section->content['features'] ?? [
        ['icon' => 'fa-user-graduate', 'title' => 'Student Management'],
        ['icon' => 'fa-chalkboard-teacher', 'title' => 'Academics Management'],
        ['icon' => 'fa-users', 'title' => 'Teacher Management'],
        ['icon' => 'fa-calendar-alt', 'title' => 'Session Year Management'],
        ['icon' => 'fa-table', 'title' => 'Timetable Management'],
        ['icon' => 'fa-check-to-slot', 'title' => 'Attendance Management'],
    ];
@endphp

@once('lp-features-css')
<style>
    .lp-features { padding: var(--sect-pad) 0; }
    .lp-features .lp-feature-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem;
        height: 100%;
    }
    .lp-features .lp-feature-card h5 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: 1rem;
        color: var(--dark);
        margin: 0;
    }
</style>
@endonce

<section id="features" class="lp-features">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Features'"
            :title="$section->title ?? 'Explore Our Top Features'"
            :subtitle="$section->subtitle" />
        <div class="row g-3">
            @foreach($features as $feature)
                <div class="col-md-6 col-lg-4">
                    <div class="lp-card lp-feature-card">
                        <span class="lp-icon-tile"><i class="fas {{ $feature['icon'] ?? 'fa-check' }}"></i></span>
                        <h5>{{ $feature['title'] ?? 'Feature Title' }}</h5>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
