@php
    $title = $section->title ?? 'Let\'s Get In Touch';
    $subtitle = $section->subtitle ?? 'Have a question or just want to say hi? We\'d love to hear from you.';
    $phone = $section->content['phone'] ?? '+91 12345 67890';
    $email = $section->content['email'] ?? 'contact@eschool.com';
    $address = $section->content['address'] ?? '123 Tech Park, Silicon Valley, India';
    $bgImage = $section->background_image ? \App\Support\Media::url($section->background_image) : null;

    // Initial captcha
    $num1 = rand(1, 10);
    $num2 = rand(1, 10);
    session()->put('contact_captcha_answer', $num1 + $num2);
@endphp

@once('lp-contact-css')
<style>
    .lp-contact {
        position: relative;
        background-color: var(--bg-soft);
        padding: var(--sect-pad) 0;
        background-size: cover;
        background-position: center;
    }
    .lp-contact.has-bg::before {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, .4);
        z-index: 0;
    }
    .lp-contact .container { position: relative; z-index: 1; }
    .lp-contact .lp-contact-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: var(--r-card);
        box-shadow: var(--shadow-pop);
        overflow: hidden;
    }
    .lp-contact .lp-contact-form { padding: 3rem; }
    .lp-contact .lp-contact-info {
        background: var(--grad);
        color: #fff;
        padding: 3rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .lp-contact .lp-contact-info h3 { color: #fff; font-family: var(--font-head); font-weight: 700; }
    .lp-contact .form-control-lg {
        border-radius: var(--r-chip);
        font-size: 1rem;
        padding: .9rem 1rem;
        border-color: var(--border);
    }
    .lp-contact .form-control:focus {
        box-shadow: 0 0 0 3px var(--p-border);
        border-color: var(--primary);
    }
    .lp-contact .form-label { color: var(--muted); }
    .lp-contact .lp-contact-icon {
        width: 56px;
        height: 56px;
        background: rgba(255, 255, 255, .12);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 1.25rem;
        flex-shrink: 0;
    }
    .lp-contact .lp-captcha-box {
        background: var(--p-soft);
        color: var(--primary);
        padding: .8rem;
        border-radius: var(--r-chip);
        font-weight: 700;
        letter-spacing: 2px;
        text-align: center;
        user-select: none;
        white-space: nowrap;
        min-width: 120px;
    }
    @media (max-width: 768px) {
        .lp-contact .lp-contact-form { padding: 1.5rem; }
        .lp-contact .lp-contact-info { padding: 2rem; }
        .lp-contact .lp-captcha-box { min-width: auto; padding: .5rem; font-size: .9rem; }
    }
</style>
@endonce

<section id="contact" class="lp-contact {{ $bgImage ? 'has-bg' : '' }}" @if($bgImage) style="background-image: url('{{ $bgImage }}');" @endif>
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Contact'"
            :title="$title"
            :subtitle="$subtitle" />

        <div class="lp-contact-card row g-0">
            <!-- Left Column: Form -->
            <div class="col-lg-7">
                <div class="lp-contact-form">
                    <form id="contactForm" onsubmit="submitContactForm(event)">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label small text-uppercase fw-bold">Your Name</label>
                                <input type="text" name="name" class="form-control form-control-lg" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label small text-uppercase fw-bold">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-lg" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small text-uppercase fw-bold">Subject</label>
                            <input type="text" name="subject" class="form-control form-control-lg" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small text-uppercase fw-bold">Message</label>
                            <textarea name="message" class="form-control form-control-lg" rows="4" required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small text-uppercase fw-bold">Security Check</label>
                            <div class="d-flex align-items-center">
                                <span class="lp-captcha-box me-3" id="captchaQuestion">{{ $num1 }} + {{ $num2 }} = ?</span>
                                <input type="number" name="captcha" class="form-control form-control-lg" style="width: 100px;" required>
                                <button type="button" class="btn btn-link text-muted ms-2" onclick="refreshCaptcha()" title="Refresh Captcha"><i class="fas fa-sync-alt"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="lp-btn w-100 border-0" style="padding: .9rem;" id="submitBtn">Send Message</button>
                    </form>
                </div>
            </div>

            <!-- Right Column: Info -->
            <div class="col-lg-5">
                <div class="lp-contact-info">
                    <h3 class="mb-5">Contact Information</h3>

                    <div class="d-flex align-items-start mb-5">
                        <div class="lp-contact-icon"><i class="fas fa-phone-alt fa-lg"></i></div>
                        <div>
                            <h6 class="text-uppercase small fw-bold opacity-75 mb-1">Call Us</h6>
                            <p class="mb-0 fs-5">{{ $phone }}</p>
                        </div>
                    </div>

                    <div class="d-flex align-items-start mb-5">
                        <div class="lp-contact-icon"><i class="fas fa-envelope fa-lg"></i></div>
                        <div>
                            <h6 class="text-uppercase small fw-bold opacity-75 mb-1">Email Us</h6>
                            <p class="mb-0 fs-5">{{ $email }}</p>
                        </div>
                    </div>

                    <div class="d-flex align-items-start">
                        <div class="lp-contact-icon"><i class="fas fa-map-marker-alt fa-lg"></i></div>
                        <div>
                            <h6 class="text-uppercase small fw-bold opacity-75 mb-1">Visit Us</h6>
                            <p class="mb-0 fs-5">{{ $address }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    function submitContactForm(e) {
        e.preventDefault();

        let form = document.getElementById('contactForm');
        let btn = document.getElementById('submitBtn');
        let originalText = btn.innerHTML;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        btn.disabled = true;

        let formData = new FormData(form);

        fetch("{{ route('contact.submit') }}", {
            method: "POST",
            body: formData,
            headers: {
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            }
        })
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                alert('Success: ' + data.message);
                form.reset();
                refreshCaptcha();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Something went wrong. Please try again.');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    function refreshCaptcha() {
        fetch("{{ route('contact.captcha') }}")
        .then(response => response.json())
        .then(data => {
            document.getElementById('captchaQuestion').innerText = data.question;
        });
    }
</script>
