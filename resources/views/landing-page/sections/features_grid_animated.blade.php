<section id="features" class="section-features-animated py-5 position-relative overflow-hidden {{ !$section->background_image ? 'bg-light' : '' }}"
    style="{{ $section->background_image ? 'background-image: url(' . \App\Support\Media::url($section->background_image) . '); background-size: cover; background-position: center; background-repeat: no-repeat;' : '' }}">
    <div class="container py-5">
        <div class="row justify-content-center text-center mb-5">
            <div class="col-lg-8">
                @if($section->subtitle)
                    <span class="badge bg-primary bg-opacity-10 text-primary mb-2 px-3 py-2 rounded-pill text-uppercase">{{ $section->subtitle }}</span>
                @endif
                <h2 class="display-5 fw-bold mb-3">{{ $section->title }}</h2>
                @if(isset($section->content['description']))
                    <p class="text-muted lead">{{ $section->content['description'] }}</p>
                @endif
            </div>
        </div>

        <div class="row g-3 g-md-4">
            @if(isset($section->content['features']) && is_array($section->content['features']))
                @foreach($section->content['features'] as $index => $feature)
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm lp-fga-lift transition-all">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex flex-row flex-md-column align-items-center text-start text-md-center h-100">
                                    <div class="feature-icon-wrapper flex-shrink-0 me-3 me-md-0 mx-md-auto mb-md-4 d-inline-flex align-items-center justify-content-center rounded-circle theme-bg-primary-soft">
                                        <i class="{{ $feature['icon'] ?? 'fas fa-star' }} theme-text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h4 class="card-title fw-bold mb-1 mb-md-3 fs-6 fs-md-5">{{ $feature['title'] ?? 'Feature Title' }}</h4>
                                        <p class="card-text text-muted small mb-0">{{ $feature['description'] ?? 'Feature description goes here.' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    @once('lp-features_grid_animated-css')
<style>
        .lp-fga-lift { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .lp-fga-lift:hover { transform: translateY(-5px); box-shadow: 0 1rem 3rem rgba(0,0,0,.15)!important; }
        .transition-all { transition: all 0.3s ease; }
        
        .feature-icon-wrapper {
            width: 80px;
            height: 80px;
            font-size: 2rem;
            transition: all 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .feature-icon-wrapper {
                width: 50px;
                height: 50px;
                font-size: 1.25rem;
            }
        }
    </style>
@endonce
</section>
