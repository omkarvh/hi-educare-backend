@php
    $title = $section->title ?? 'Built for {Developers} & Entrepreneurs';
    $subtitle = $section->subtitle ?? 'Complete source code with full ownership. Deploy your own SaaS or resell to schools with zero royalties.';
    $content = is_array($section->content) ? $section->content : [];

    // Tech Stack
    $techStack = $content['tech_stack'] ?? [
        ['name' => 'Laravel 12', 'icon' => 'fab fa-laravel', 'color' => '#FF2D20', 'desc' => 'Backend Framework'],
        ['name' => 'Flutter', 'icon' => 'fab fa-google', 'color' => '#02569B', 'desc' => 'Mobile Apps (Android & iOS)'],
        ['name' => 'MySQL', 'icon' => 'fas fa-database', 'color' => '#4479A1', 'desc' => 'Database Engine'],
        ['name' => 'Bootstrap 5', 'icon' => 'fab fa-bootstrap', 'color' => '#7952B3', 'desc' => 'Frontend UI Framework'],
        ['name' => 'REST API', 'icon' => 'fas fa-plug', 'color' => '#10B981', 'desc' => 'Mobile & 3rd Party Integration'],
        ['name' => 'Blade + AdminLTE', 'icon' => 'fas fa-layer-group', 'color' => '#F59E0B', 'desc' => 'Admin Dashboard'],
    ];

    // What's Included
    $included = $content['whats_included'] ?? [
        ['icon' => 'fas fa-code', 'title' => 'Full Source Code', 'desc' => '100% unencrypted, well-documented Laravel + Flutter source code.'],
        ['icon' => 'fas fa-mobile-alt', 'title' => '3 Mobile Apps', 'desc' => 'Parent App, Staff App, & Driver App — Flutter-based, ready for Play Store & App Store.'],
        ['icon' => 'fas fa-desktop', 'title' => 'Admin Web Panel', 'desc' => 'Multi-school super admin + school-level admin with 50+ modules.'],
        ['icon' => 'fas fa-fingerprint', 'title' => 'Biometric Agent', 'desc' => 'Windows desktop agent for ZKTeco biometric attendance sync.'],
        ['icon' => 'fas fa-book', 'title' => 'Documentation', 'desc' => 'Step-by-step installation guide, update guide, and API docs.'],
        ['icon' => 'fas fa-headset', 'title' => '6-Month Support', 'desc' => 'Priority WhatsApp + email support for installation and bugs.'],
    ];

    // Demo Links
    $demoLinks = $content['demo_links'] ?? [
        ['label' => 'Live Admin Demo', 'url' => '#', 'icon' => 'fas fa-external-link-alt', 'type' => 'primary'],
        ['label' => 'Parent App (APK)', 'url' => '#', 'icon' => 'fab fa-google-play', 'type' => 'success'],
        ['label' => 'Staff App (APK)', 'url' => '#', 'icon' => 'fab fa-google-play', 'type' => 'info'],
        ['label' => 'View Documentation', 'url' => '#', 'icon' => 'fas fa-file-alt', 'type' => 'secondary'],
    ];

    // Server Requirements
    $requirements = $content['server_requirements'] ?? [
        'PHP 8.2+', 'MySQL 8.0+ / MariaDB 10.6+', 'Composer 2.x', 'Node.js 18+',
        'Apache / Nginx', 'SSL Certificate', '2GB+ RAM', 'cPanel / aaPanel / VPS',
    ];

    // Highlights / Stats
    $highlights = $content['highlights'] ?? [
        ['number' => '50+', 'label' => 'Modules'],
        ['number' => '3', 'label' => 'Mobile Apps'],
        ['number' => '100%', 'label' => 'Source Code'],
        ['number' => '0%', 'label' => 'Royalty Fee'],
    ];

    $version = $content['version'] ?? '2.0';
    $lastUpdated = $content['last_updated'] ?? date('M Y');
    $sectionId = 'tech';
@endphp

@once('lp-tech_showcase-css')
<style>
    /* ====== TECH SHOWCASE SECTION ====== */
    .tech-showcase-section {
        position: relative;
        padding: var(--sect-pad) 0;
        background: var(--dark);
        overflow: hidden;
    }

    .tech-showcase-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(var(--bs-primary-rgb), 0.3), transparent);
    }

    /* Subtle grid background */
    .ts-grid-bg {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
        background-size: 60px 60px;
        pointer-events: none;
    }

    .tech-showcase-section .container {
        position: relative;
        z-index: 1;
    }

    /* Section Badge */
    .ts-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(var(--bs-primary-rgb), 0.12);
        border: 1px solid rgba(var(--bs-primary-rgb), 0.25);
        color: var(--primary-color);
        padding: 0.4rem 1.2rem;
        border-radius: 50px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-bottom: 1.5rem;
    }

    .ts-badge .ts-pulse {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--primary-color);
        animation: ts-blink 1.5s ease-in-out infinite;
    }

    @keyframes ts-blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.3; }
    }

    /* Title */
    .ts-title {
        color: rgba(255,255,255,.95);
        font-size: 2.6rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
        letter-spacing: -0.5px;
    }

    .ts-title .ts-gradient {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .ts-subtitle {
        color: rgba(255,255,255,.6);
        font-size: 1.1rem;
        max-width: 650px;
        margin: 0 auto 2rem;
    }

    /* Highlights Strip */
    .ts-highlights {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 2rem;
        margin-bottom: 3.5rem;
        padding: 1.5rem 2rem;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }

    .ts-highlight-item {
        text-align: center;
    }

    .ts-highlight-item .ts-hl-num {
        font-size: 1.8rem;
        font-weight: 800;
        color: #fff;
        line-height: 1;
    }

    .ts-highlight-item .ts-hl-label {
        font-size: 0.75rem;
        color: rgba(255,255,255,.5);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* ---- TECH STACK GRID ---- */
    .ts-stack-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        height: 100%;
    }

    .ts-stack-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.25);
        background: rgba(255, 255, 255, 0.05);
        transform: translateY(-4px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .ts-stack-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
        transition: transform 0.3s;
    }

    .ts-stack-card:hover .ts-stack-icon {
        transform: scale(1.1);
    }

    .ts-stack-name {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        font-size: 0.95rem;
        margin-bottom: 2px;
    }

    .ts-stack-desc {
        color: rgba(255,255,255,.5);
        font-size: 0.78rem;
        margin: 0;
    }

    /* ---- WHAT'S INCLUDED ---- */
    .ts-included-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        padding: 1.8rem;
        height: 100%;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .ts-included-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        opacity: 0;
        transition: opacity 0.3s;
    }

    .ts-included-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.2);
        transform: translateY(-4px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .ts-included-card:hover::before {
        opacity: 1;
    }

    .ts-inc-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(var(--bs-primary-rgb), 0.1);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        margin-bottom: 1rem;
    }

    .ts-inc-title {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        font-size: 1rem;
        margin-bottom: 0.4rem;
    }

    .ts-inc-desc {
        color: rgba(255,255,255,.6);
        font-size: 0.85rem;
        line-height: 1.5;
        margin: 0;
    }

    /* ---- DEMO LINKS ---- */
    .ts-demo-bar {
        background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.08), rgba(var(--bs-secondary-rgb), 0.08));
        border: 1px solid rgba(var(--bs-primary-rgb), 0.15);
        border-radius: 1.2rem;
        padding: 2rem;
    }

    .ts-demo-title {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        font-size: 1.3rem;
        margin-bottom: 0.3rem;
    }

    .ts-demo-subtitle {
        color: rgba(255,255,255,.5);
        font-size: 0.88rem;
        margin-bottom: 1.5rem;
    }

    .ts-demo-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 1.4rem;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s;
        border: 1px solid transparent;
    }

    .ts-demo-btn-primary {
        background: var(--primary-color);
        color: #fff;
        box-shadow: 0 4px 15px rgba(var(--bs-primary-rgb), 0.3);
    }

    .ts-demo-btn-primary:hover {
        background: var(--primary-color);
        filter: brightness(0.9);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(var(--bs-primary-rgb), 0.4);
        color: #fff;
    }

    .ts-demo-btn-success {
        background: rgba(var(--bs-primary-rgb), 0.12);
        color: var(--primary-color);
        border-color: rgba(var(--bs-primary-rgb), 0.2);
    }

    .ts-demo-btn-success:hover {
        background: rgba(var(--bs-primary-rgb), 0.2);
        color: var(--primary-color);
        transform: translateY(-2px);
    }

    .ts-demo-btn-info {
        background: rgba(6, 182, 212, 0.12);
        color: color-mix(in srgb, var(--secondary), #fff 40%);
        border-color: rgba(6, 182, 212, 0.2);
    }

    .ts-demo-btn-info:hover {
        background: rgba(6, 182, 212, 0.2);
        color: color-mix(in srgb, var(--secondary), #fff 40%);
        transform: translateY(-2px);
    }

    .ts-demo-btn-secondary {
        background: rgba(255, 255, 255, 0.06);
        color: rgba(255,255,255,.6);
        border-color: rgba(255, 255, 255, 0.1);
    }

    .ts-demo-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        color: rgba(255,255,255,.95);
        transform: translateY(-2px);
    }

    /* ---- SERVER REQUIREMENTS ---- */
    .ts-req-box {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        padding: 1.5rem;
    }

    .ts-req-title {
        color: rgba(255,255,255,.6);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-bottom: 1rem;
    }

    .ts-req-item {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.06);
        color: rgba(255,255,255,.75);
        font-size: 0.8rem;
        font-weight: 500;
        padding: 0.35rem 0.9rem;
        border-radius: 50px;
        margin: 0.25rem;
    }

    .ts-req-item i {
        color: var(--primary-color);
        font-size: 0.65rem;
    }

    /* Version badge */
    .ts-version-bar {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 1.5rem;
        flex-wrap: wrap;
        color: rgba(255,255,255,.5);
        font-size: 0.82rem;
        margin-top: 2rem;
    }

    .ts-version-bar span {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .ts-version-bar .ts-ver-badge {
        background: rgba(var(--bs-primary-rgb), 0.15);
        color: var(--primary-color);
        padding: 2px 10px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.78rem;
    }

    /* Section Divider */
    .ts-divider {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin: 3.5rem 0;
    }

    .ts-divider::before,
    .ts-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.08), transparent);
    }

    .ts-divider-label {
        color: rgba(255,255,255,.35);
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        white-space: nowrap;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .ts-title { font-size: 1.6rem; }
        .ts-subtitle { font-size: 0.92rem; }
        .tech-showcase-section { padding: 3rem 0; }
        .ts-highlights { gap: 1rem; padding: 0.8rem 1rem; margin-bottom: 2rem; }
        .ts-highlight-item .ts-hl-num { font-size: 1.2rem; }
        .ts-highlight-item .ts-hl-label { font-size: 0.65rem; }
        .ts-divider { margin: 2rem 0; }
        .ts-stack-card { padding: 1rem; gap: 0.7rem; }
        .ts-stack-icon { width: 40px; height: 40px; font-size: 1.1rem; border-radius: 10px; }
        .ts-stack-name { font-size: 0.82rem; }
        .ts-stack-desc { font-size: 0.7rem; }
        .ts-included-card { padding: 1.2rem; }
        .ts-inc-icon { width: 38px; height: 38px; font-size: 1rem; margin-bottom: 0.6rem; }
        .ts-inc-title { font-size: 0.85rem; }
        .ts-inc-desc { font-size: 0.75rem; }
        .ts-demo-bar { padding: 1.2rem; }
        .ts-demo-title { font-size: 1rem; }
        .ts-demo-btn { padding: 0.5rem 1rem; font-size: 0.78rem; }
        .ts-req-item { font-size: 0.72rem; padding: 0.25rem 0.7rem; }
        .ts-version-bar { font-size: 0.72rem; gap: 0.8rem; }
        .ts-badge { font-size: 0.68rem; padding: 0.3rem 0.9rem; }
    }
</style>
@endonce

<section id="{{ $sectionId }}" class="tech-showcase-section">
    <div class="ts-grid-bg"></div>
    <div class="container">

        {{-- HEADER --}}
        <div class="text-center">
            <div class="ts-badge">
                <div class="ts-pulse"></div>
                For Developers & Resellers
            </div>
            <h2 class="ts-title">
                {!! preg_replace('/\{(.+?)\}/', '<span class="ts-gradient">$1</span>', e($title)) !!}
            </h2>
            @if($subtitle)
                <p class="ts-subtitle">{{ $subtitle }}</p>
            @endif

            {{-- Highlights Strip --}}
            @if(!empty($highlights))
                <div class="ts-highlights">
                    @foreach($highlights as $hl)
                        <div class="ts-highlight-item">
                            <div class="ts-hl-num">{{ $hl['number'] ?? '0' }}</div>
                            <div class="ts-hl-label">{{ $hl['label'] ?? 'Label' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- TECH STACK --}}
        <div class="ts-divider">
            <span class="ts-divider-label"><i class="fas fa-microchip me-1"></i> Tech Stack</span>
        </div>

        <div class="row g-2 g-md-3">
            @foreach($techStack as $tech)
                <div class="col-6 col-md-6 col-lg-4">
                    <div class="ts-stack-card">
                        <div class="ts-stack-icon" style="background: {{ $tech['color'] ?? '#6366f1' }}15; color: {{ $tech['color'] ?? '#6366f1' }};">
                            <i class="{{ $tech['icon'] ?? 'fas fa-code' }}"></i>
                        </div>
                        <div>
                            <div class="ts-stack-name">{{ $tech['name'] ?? 'Technology' }}</div>
                            <p class="ts-stack-desc">{{ $tech['desc'] ?? '' }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- WHAT'S INCLUDED --}}
        <div class="ts-divider">
            <span class="ts-divider-label"><i class="fas fa-box-open me-1"></i> What's Included</span>
        </div>

        <div class="row g-2 g-md-3">
            @foreach($included as $item)
                <div class="col-6 col-md-6 col-lg-4">
                    <div class="ts-included-card">
                        <div class="ts-inc-icon">
                            <i class="{{ $item['icon'] ?? 'fas fa-check' }}"></i>
                        </div>
                        <div class="ts-inc-title">{{ $item['title'] ?? 'Feature' }}</div>
                        <p class="ts-inc-desc">{{ $item['desc'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- DEMO LINKS --}}
        <div class="ts-divider">
            <span class="ts-divider-label"><i class="fas fa-rocket me-1"></i> Try Before You Buy</span>
        </div>

        <div class="ts-demo-bar text-center">
            <div class="ts-demo-title">Access Live Demos</div>
            <p class="ts-demo-subtitle">Explore the admin panel, frontend, and mobile apps with full sample data.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                @foreach($demoLinks as $link)
                    @if(!empty($link['url']) && $link['url'] !== '#')
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer"
                           class="ts-demo-btn ts-demo-btn-{{ $link['type'] ?? 'secondary' }}">
                            <i class="{{ $link['icon'] ?? 'fas fa-link' }}"></i>
                            {{ $link['label'] ?? 'Demo Link' }}
                        </a>
                    @else
                        <span class="ts-demo-btn ts-demo-btn-{{ $link['type'] ?? 'secondary' }}" style="opacity:0.5;cursor:default;">
                            <i class="{{ $link['icon'] ?? 'fas fa-link' }}"></i>
                            {{ $link['label'] ?? 'Demo Link' }} <small>(Coming Soon)</small>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- SERVER REQUIREMENTS --}}
        <div class="ts-divider">
            <span class="ts-divider-label"><i class="fas fa-server me-1"></i> Server Requirements</span>
        </div>

        <div class="ts-req-box text-center">
            <div class="ts-req-title">Minimum Server Requirements</div>
            <div>
                @foreach($requirements as $req)
                    <span class="ts-req-item">
                        <i class="fas fa-check-circle"></i>
                        {{ $req }}
                    </span>
                @endforeach
            </div>
        </div>

        {{-- VERSION INFO --}}
        <div class="ts-version-bar">
            <span><i class="fas fa-tag"></i> Version <span class="ts-ver-badge">v{{ $version }}</span></span>
            <span><i class="fas fa-calendar-alt"></i> Last Updated: {{ $lastUpdated }}</span>
            <span><i class="fas fa-shield-alt"></i> Regular License Included</span>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.08 });

    document.querySelectorAll('#{{ $sectionId }} .ts-stack-card, #{{ $sectionId }} .ts-included-card').forEach(function(el, idx) {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease ' + (idx * 0.08) + 's, transform 0.5s ease ' + (idx * 0.08) + 's';
        observer.observe(el);
    });
});
</script>
