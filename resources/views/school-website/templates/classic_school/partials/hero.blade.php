{{-- Classic School - Hero Section --}}
<section class="sw-hero" id="hero">
    <div class="container sw-hero-content">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="animate__animated animate__fadeInUp">
                    @if($school->logo)
                        <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="mb-4" style="height: 80px; filter: brightness(0) invert(1); opacity: 0.9;">
                    @endif
                    <h1>{{ $config->hero_title ?? $school->name }}</h1>
                    <p class="mb-4">{{ $config->hero_subtitle ?? 'Empowering students with knowledge, values, and skills for a brighter tomorrow.' }}</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="{{ route('login') }}" class="btn btn-light btn-lg rounded-pill px-4 fw-bold">
                            <i class="fas fa-sign-in-alt me-2"></i> Portal Login
                        </a>
                        @if($school->phone)
                        <a href="tel:{{ $school->phone }}" class="btn btn-outline-light btn-lg rounded-pill px-4">
                            <i class="fas fa-phone-alt me-2"></i> Contact Us
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-end">
                <div class="animate__animated animate__fadeInRight" style="animation-delay: 0.3s;">
                    <i class="fas fa-school" style="font-size: 14rem; color: rgba(255,255,255,0.08);"></i>
                </div>
            </div>
        </div>
    </div>
</section>
