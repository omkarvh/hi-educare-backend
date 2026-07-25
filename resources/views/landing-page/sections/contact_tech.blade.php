@php
    $title = $section->title ?? 'Get In {Touch}';
    $subtitle = $section->subtitle ?? 'Have questions about our platform? We\'d love to hear from you.';
    $content = is_array($section->content) ? $section->content : [];
    $sectionId = 'contact';

    $contactEmail = $content['email'] ?? 'hello@example.com';
    $contactPhone = $content['phone'] ?? '+91 6263056779';
    $contactAddress = $content['address'] ?? 'Indore, Madhya Pradesh, India';
    $contactWhatsapp = $content['whatsapp'] ?? '916263056779';
    $formAction = $content['form_action'] ?? url('/contact');
    $mapEmbed = $content['map_embed'] ?? '';

    $socialLinks = $content['socials'] ?? [
        ['icon' => 'fab fa-github', 'url' => '#', 'label' => 'GitHub'],
        ['icon' => 'fab fa-youtube', 'url' => '#', 'label' => 'YouTube'],
        ['icon' => 'fab fa-linkedin-in', 'url' => '#', 'label' => 'LinkedIn'],
        ['icon' => 'fab fa-twitter', 'url' => '#', 'label' => 'Twitter'],
    ];
@endphp

@once('lp-contact_tech-css')
<style>
    .contact-tech-section {
        position: relative;
        padding: var(--sect-pad) 0;
        background: var(--dark);
        overflow: hidden;
    }

    .contact-tech-section::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(var(--bs-primary-rgb), 0.3), transparent);
    }

    .ct-grid-bg {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.015) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.015) 1px, transparent 1px);
        background-size: 60px 60px;
        pointer-events: none;
    }

    .contact-tech-section .container { position: relative; z-index: 1; }

    .ct-badge {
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

    .ct-badge .ct-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        background: var(--primary-color);
        animation: ct-blink 1.5s ease-in-out infinite;
    }

    @keyframes ct-blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.3; }
    }

    .ct-title {
        color: rgba(255,255,255,.95);
        font-size: 2.6rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
        letter-spacing: -0.5px;
    }

    .ct-title .ct-gradient {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .ct-subtitle {
        color: rgba(255,255,255,.6);
        font-size: 1.1rem;
        max-width: 550px;
        margin: 0 auto 3rem;
    }

    /* Contact Info Cards */
    .ct-info-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        padding: 1.5rem;
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        transition: all 0.3s;
        text-decoration: none;
        height: 100%;
    }

    .ct-info-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.2);
        background: rgba(255, 255, 255, 0.05);
        transform: translateY(-3px);
    }

    .ct-info-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(var(--bs-primary-rgb), 0.1);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .ct-info-label {
        color: rgba(255,255,255,.5);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 2px;
    }

    .ct-info-value {
        color: rgba(255,255,255,.95);
        font-weight: 600;
        font-size: 0.95rem;
        margin: 0;
    }

    /* Glass Form */
    .ct-form-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1.5rem;
        padding: 2.5rem;
        position: relative;
        overflow: hidden;
    }

    .ct-form-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
    }

    .ct-form-title {
        color: rgba(255,255,255,.95);
        font-size: 1.3rem;
        font-weight: 700;
        margin-bottom: 0.3rem;
    }

    .ct-form-subtitle {
        color: rgba(255,255,255,.5);
        font-size: 0.85rem;
        margin-bottom: 1.5rem;
    }

    .ct-form-group {
        margin-bottom: 1.2rem;
    }

    .ct-form-group label {
        color: rgba(255,255,255,.6);
        font-size: 0.82rem;
        font-weight: 600;
        margin-bottom: 0.4rem;
        display: block;
    }

    .ct-input {
        width: 100%;
        padding: 0.75rem 1rem;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 0.75rem;
        color: rgba(255,255,255,.95);
        font-size: 0.9rem;
        transition: all 0.3s;
        outline: none;
    }

    .ct-input::placeholder {
        color: rgba(255,255,255,.35);
    }

    .ct-input:focus {
        border-color: rgba(var(--bs-primary-rgb), 0.4);
        background: rgba(255, 255, 255, 0.06);
        box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb), 0.1);
    }

    textarea.ct-input {
        resize: vertical;
        min-height: 120px;
    }

    select.ct-input option {
        background: color-mix(in srgb, var(--dark), #fff 6%);
        color: rgba(255,255,255,.95);
    }

    .ct-submit-btn {
        width: 100%;
        padding: 0.85rem;
        background: var(--primary-color);
        color: #fff;
        border: none;
        border-radius: 0.75rem;
        font-weight: 700;
        font-size: 0.95rem;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        box-shadow: 0 4px 15px rgba(var(--bs-primary-rgb), 0.3);
    }

    .ct-submit-btn:hover {
        background: var(--primary-color);
        filter: brightness(0.9);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(var(--bs-primary-rgb), 0.4);
    }

    /* Social Links */
    .ct-socials {
        display: flex;
        gap: 0.8rem;
        margin-top: 1.5rem;
    }

    .ct-social-link {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.06);
        color: rgba(255,255,255,.6);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        transition: all 0.3s;
        text-decoration: none;
    }

    .ct-social-link:hover {
        background: rgba(var(--bs-primary-rgb), 0.15);
        border-color: rgba(var(--bs-primary-rgb), 0.3);
        color: var(--primary-color);
        transform: translateY(-3px);
    }

    /* Map */
    .ct-map-wrapper {
        border-radius: 1rem;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.06);
        margin-top: 1.5rem;
        height: 200px;
    }

    .ct-map-wrapper iframe {
        width: 100%;
        height: 100%;
        border: 0;
        filter: grayscale(0.7) brightness(0.7) contrast(1.2);
    }

    /* WhatsApp CTA */
    .ct-wa-cta {
        margin-top: 1.5rem;
        padding: 1.2rem;
        background: rgba(37, 211, 102, 0.08);
        border: 1px solid rgba(37, 211, 102, 0.2);
        border-radius: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .ct-wa-icon {
        width: 48px; height: 48px;
        border-radius: 50%;
        background: #25D366;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .ct-wa-text {
        flex: 1;
    }

    .ct-wa-text strong {
        color: rgba(255,255,255,.95);
        font-size: 0.9rem;
        display: block;
    }

    .ct-wa-text small {
        color: rgba(255,255,255,.5);
        font-size: 0.78rem;
    }

    .ct-wa-btn {
        padding: 0.5rem 1.2rem;
        background: #25D366;
        color: #fff;
        border-radius: 50px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.3s;
        flex-shrink: 0;
    }

    .ct-wa-btn:hover {
        background: #1ea855;
        color: #fff;
        transform: translateY(-2px);
    }

    /* Success message */
    .ct-success-msg {
        display: none;
        text-align: center;
        padding: 2rem;
    }

    .ct-success-msg i {
        font-size: 3rem;
        color: var(--primary-color);
        margin-bottom: 1rem;
    }

    .ct-success-msg h4 {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .ct-success-msg p {
        color: rgba(255,255,255,.6);
        font-size: 0.9rem;
    }

    @media (max-width: 768px) {
        .ct-title { font-size: 2rem; }
        .contact-tech-section { padding: var(--sect-pad) 0; }
        .ct-wa-cta { flex-direction: column; text-align: center; }
    }
</style>
@endonce

<section id="{{ $sectionId }}" class="contact-tech-section">
    <div class="ct-grid-bg"></div>
    <div class="container">
        <div class="text-center">
            <div class="ct-badge">
                <div class="ct-dot"></div>
                Contact Us
            </div>
            <h2 class="ct-title">
                {!! preg_replace('/\{(.+?)\}/', '<span class="ct-gradient">$1</span>', e($title)) !!}
            </h2>
            @if($subtitle)
                <p class="ct-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="row g-4">
            {{-- LEFT: Info + Social --}}
            <div class="col-lg-5">
                <div class="row g-3 mb-3">
                    <div class="col-12">
                        <a href="mailto:{{ $contactEmail }}" class="ct-info-card">
                            <div class="ct-info-icon"><i class="fas fa-envelope"></i></div>
                            <div>
                                <div class="ct-info-label">Email</div>
                                <p class="ct-info-value">{{ $contactEmail }}</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <a href="tel:{{ $contactPhone }}" class="ct-info-card">
                            <div class="ct-info-icon"><i class="fas fa-phone-alt"></i></div>
                            <div>
                                <div class="ct-info-label">Phone</div>
                                <p class="ct-info-value">{{ $contactPhone }}</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <div class="ct-info-card">
                            <div class="ct-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div>
                                <div class="ct-info-label">Office</div>
                                <p class="ct-info-value">{{ $contactAddress }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- WhatsApp CTA --}}
                @if(!empty($contactWhatsapp))
                    <div class="ct-wa-cta">
                        <div class="ct-wa-icon"><i class="fab fa-whatsapp"></i></div>
                        <div class="ct-wa-text">
                            <strong>Prefer WhatsApp?</strong>
                            <small>Get instant replies during business hours</small>
                        </div>
                        <a href="https://wa.me/{{ $contactWhatsapp }}?text={{ urlencode('Hi! I have a query about your School ERP software.') }}" target="_blank" rel="noopener" class="ct-wa-btn">
                            Chat Now
                        </a>
                    </div>
                @endif

                {{-- Social Links --}}
                @if(!empty($socialLinks))
                    <div class="ct-socials">
                        @foreach($socialLinks as $social)
                            @if(!empty($social['url']) && $social['url'] !== '#')
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener" class="ct-social-link" title="{{ $social['label'] ?? '' }}">
                                    <i class="{{ $social['icon'] ?? 'fas fa-globe' }}"></i>
                                </a>
                            @else
                                <span class="ct-social-link" style="opacity:0.4;cursor:default;" title="{{ $social['label'] ?? '' }}">
                                    <i class="{{ $social['icon'] ?? 'fas fa-globe' }}"></i>
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endif

                {{-- Map --}}
                @if(!empty($mapEmbed))
                    <div class="ct-map-wrapper">
                        {!! $mapEmbed !!}
                    </div>
                @endif
            </div>

            {{-- RIGHT: Contact Form --}}
            <div class="col-lg-7">
                <div class="ct-form-card">
                    <div class="ct-form-title">Send us a message</div>
                    <p class="ct-form-subtitle">We'll get back to you within 24 hours.</p>

                    <form id="ct-form-{{ $sectionId }}" method="POST" action="{{ $formAction }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="ct-form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="name" class="ct-input" placeholder="John Doe" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ct-form-group">
                                    <label>Email Address</label>
                                    <input type="email" name="email" class="ct-input" placeholder="john@school.edu" required>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="ct-form-group">
                                    <label>Phone Number</label>
                                    <input type="tel" name="phone" class="ct-input" placeholder="+91 98765 43210">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ct-form-group">
                                    <label>Subject</label>
                                    <select name="subject" class="ct-input">
                                        <option value="">Select a topic...</option>
                                        <option value="purchase">Purchase Inquiry</option>
                                        <option value="demo">Request Demo</option>
                                        <option value="support">Technical Support</option>
                                        <option value="custom">Custom Development</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="ct-form-group">
                            <label>Message</label>
                            <textarea name="message" class="ct-input" placeholder="Tell us about your requirements..." required></textarea>
                        </div>
                        <button type="submit" class="ct-submit-btn">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>

                    <div class="ct-success-msg" id="ct-success-{{ $sectionId }}">
                        <i class="fas fa-check-circle"></i>
                        <h4>Message Sent!</h4>
                        <p>Thank you for reaching out. We'll respond within 24 hours.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('ct-form-{{ $sectionId }}');
    if (!form) return;

    // Scroll-reveal for info cards
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('#{{ $sectionId }} .ct-info-card, #{{ $sectionId }} .ct-form-card').forEach(function(el, idx) {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease ' + (idx * 0.1) + 's, transform 0.5s ease ' + (idx * 0.1) + 's';
        observer.observe(el);
    });
});
</script>
