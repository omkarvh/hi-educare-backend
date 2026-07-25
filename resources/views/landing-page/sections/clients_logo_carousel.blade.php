<section class="py-5 border-bottom" style="background-color: #ffffff;">
    <div class="container">
        @if($section->title)
            <div class="text-center mb-4">
                <p class="text-uppercase text-muted fw-bold small tracking-wide">{{ $section->title }}</p>
            </div>
        @endif

        <div class="logos-slider">
            <div class="logos-slide-track">
                @php
                    $content = $section->content ?? ['clients' => []];
                    $clients = $content['clients'] ?? [];
                    // Duplicate for infinite scroll effect if count is low
                    if(count($clients) > 0 && count($clients) < 10) {
                        $clients = array_merge($clients, $clients, $clients);
                    }
                @endphp

                @foreach($clients as $client)
                    <div class="logo-slide">
                        @if(!empty($client['logo_url']))
                            <img src="{{ $client['logo_url'] }}" alt="{{ $client['name'] ?? 'Client' }}" class="img-fluid opacity-50 hover-opacity-100" style="max-height: 50px; filter: grayscale(100%); transition: all 0.3s;">
                        @else
                           <div class="d-flex align-items-center justify-content-center text-muted fw-bold border rounded px-3 py-2" style="height: 50px; min-width: 120px; background: var(--bg-soft);">
                                {{ $client['name'] ?? 'Client' }}
                           </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

@once('lp-clients_logo_carousel-css')
<style>
    .logos-slider {
        height: 80px;
        margin: auto;
        overflow: hidden;
        position: relative;
        width: 100%;
    }
    .logos-slider::before, .logos-slider::after {
        background: linear-gradient(to right, white 0%, rgba(255, 255, 255, 0) 100%);
        content: "";
        height: 100px;
        position: absolute;
        width: 100px;
        z-index: 2;
    }
    .logos-slider::after {
        right: 0;
        top: 0;
        transform: rotateZ(180deg);
    }
    .logos-slider::before {
        left: 0;
        top: 0;
    }
    .logos-slide-track {
        animation: scroll 30s linear infinite;
        display: flex;
        width: calc(200px * {{ count($clients) }});
    }
    .logo-slide {
        height: 80px;
        width: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 20px;
    }
    
    @keyframes scroll {
        0% { transform: translateX(0); }
        100% { transform: translateX(calc(-200px * {{ count($clients) / 2 }} )); } /* Scroll half since we duplicated */
    }
    .hover-opacity-100:hover { opacity: 1 !important; filter: grayscale(0%) !important; }
</style>
@endonce
