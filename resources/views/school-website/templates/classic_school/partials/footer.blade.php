{{-- Classic School - Footer --}}
<footer class="sw-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    @if($school->logo)
                        <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" style="height: 40px; filter: brightness(0) invert(1); opacity: 0.8;">
                    @endif
                    <h6 class="mb-0">{{ $school->name }}</h6>
                </div>
                @if($school->address)
                <p class="small mb-1"><i class="fas fa-map-marker-alt me-2"></i>{{ $school->address }}</p>
                @endif
                @if($school->phone)
                <p class="small mb-1"><i class="fas fa-phone-alt me-2"></i>{{ $school->phone }}</p>
                @endif
                @if($school->email)
                <p class="small mb-0"><i class="fas fa-envelope me-2"></i>{{ $school->email }}</p>
                @endif
            </div>

            <div class="col-lg-2 col-6">
                <h6>Quick Links</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="#about">About Us</a></li>
                    <li class="mb-1"><a href="#notices">Notices</a></li>
                    <li class="mb-1"><a href="#events">Events</a></li>
                    <li class="mb-1"><a href="#gallery">Gallery</a></li>
                    <li class="mb-1"><a href="#contact">Contact</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-6">
                <h6>Portal Access</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="{{ route('login') }}"><i class="fas fa-sign-in-alt me-1"></i> Login</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6>Connect With Us</h6>
                @if(!empty($config->social_links))
                <div class="d-flex gap-2 flex-wrap">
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
                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" title="{{ ucfirst($platform) }}">
                                <i class="{{ $icon }} fa-lg"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <div class="sw-footer-bottom text-center small">
            <p class="mb-0">&copy; {{ date('Y') }} {{ $school->name }}. All Rights Reserved.</p>
        </div>
    </div>
</footer>
