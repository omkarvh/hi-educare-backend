@php
    $content = is_array($section->content) ? $section->content : [];
    $title = $section->title ?? 'Super Admin Panel';
    $subtitle = $section->subtitle ?? 'Manage multiple schools from a centralised dashboard.';
    
    // FIX for the panel image
    $image = isset($content['image']) ? \App\Support\Media::url($content['image']) : '';

    $imagePosition = $content['image_position'] ?? 'right';
    $points = $content['points'] ?? [
        ['title' => 'Default Point 1', 'description' => 'Description for point 1.'],
        ['title' => 'Default Point 2', 'description' => 'Description for point 2.'],
    ];
@endphp

<section class="lp-section">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$content['eyebrow'] ?? 'Platform'"
            :title="$title"
            :subtitle="$subtitle" />
        <div class="row align-items-center g-5">
            <div class="col-lg-6 {{ $imagePosition === 'right' ? 'order-lg-2' : '' }}">
                <img src="{{ $image }}" class="img-fluid rounded-3 shadow-lg" alt="{{ $title }}">
            </div>
            <div class="col-lg-6 {{ $imagePosition === 'right' ? 'order-lg-1' : '' }}">
                @foreach($points as $point)
                    <div class="d-flex mb-4">
                        <div class="flex-shrink-0"><i class="fas fa-check-circle fa-2x me-3" style="color: var(--ok);"></i></div>
                        <div>
                            <h5 class="fw-bold">{{ $point['title'] ?? 'Point Title' }}</h5>
                            <p class="text-muted">{{ $point['description'] ?? 'Point description.' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>