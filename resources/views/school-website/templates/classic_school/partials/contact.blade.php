{{-- Classic School - Contact Section --}}
<section class="sw-section" id="contact">
    <div class="container">
        <div class="text-center mb-5">
            <h6 class="sw-text-primary fw-bold text-uppercase mb-2">Get In Touch</h6>
            <h2 class="sw-section-title">Contact Us</h2>
            <p class="sw-section-subtitle">We'd love to hear from you</p>
        </div>

        <div class="row g-4 justify-content-center">
            @if($school->address)
            <div class="col-md-4">
                <div class="sw-card p-4 text-center h-100">
                    <div class="sw-contact-icon mx-auto mb-3">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h6 class="fw-bold">Address</h6>
                    <p class="sw-text-muted small mb-0">{{ $school->address }}</p>
                </div>
            </div>
            @endif

            @if($school->phone)
            <div class="col-md-4">
                <div class="sw-card p-4 text-center h-100">
                    <div class="sw-contact-icon mx-auto mb-3">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <h6 class="fw-bold">Phone</h6>
                    <p class="sw-text-muted small mb-0">
                        <a href="tel:{{ $school->phone }}" class="text-decoration-none sw-text-muted">{{ $school->phone }}</a>
                    </p>
                </div>
            </div>
            @endif

            @if($school->email)
            <div class="col-md-4">
                <div class="sw-card p-4 text-center h-100">
                    <div class="sw-contact-icon mx-auto mb-3">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h6 class="fw-bold">Email</h6>
                    <p class="sw-text-muted small mb-0">
                        <a href="mailto:{{ $school->email }}" class="text-decoration-none sw-text-muted">{{ $school->email }}</a>
                    </p>
                </div>
            </div>
            @endif
        </div>

        {{-- Social Links --}}
        @if(!empty($config->social_links))
        <div class="text-center mt-4">
            <div class="d-flex justify-content-center gap-3">
                @foreach($config->social_links as $platform => $url)
                    @if($url)
                        @php
                            $iconMap = [
                                'facebook' => 'fab fa-facebook-f',
                                'twitter' => 'fab fa-x-twitter',
                                'instagram' => 'fab fa-instagram',
                                'youtube' => 'fab fa-youtube',
                                'linkedin' => 'fab fa-linkedin-in',
                                'whatsapp' => 'fab fa-whatsapp',
                            ];
                            $icon = $iconMap[$platform] ?? 'fas fa-link';
                            $link = $platform === 'whatsapp' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $url) : $url;
                        @endphp
                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer"
                           class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
                           style="width: 45px; height: 45px;" title="{{ ucfirst($platform) }}">
                            <i class="{{ $icon }}"></i>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
