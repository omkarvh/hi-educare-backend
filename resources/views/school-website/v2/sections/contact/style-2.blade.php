@php
    /** Glassmorphism card over a colored background. */
    $enquiryUrl = sw_enquiry_url($school);
@endphp
<section class="swcon2" id="contact">
    <div class="sw-container">
        <div class="swcon2-card">
            <div class="swcon2-left">
                <span class="sw-eyebrow" style="color:#fff">{{ data_get($content, 'eyebrow', 'Contact') }}</span>
                <h2 class="swcon2-title">{{ data_get($content, 'title', 'Get in Touch') }}</h2>
                <p class="swcon2-lead">{{ data_get($content, 'body', "We'd love to hear from you. Reach out and we'll respond promptly.") }}</p>
                <ul class="swcon2-info">
                    @if($school->address)<li>&#128205; {{ $school->address }}</li>@endif
                    @if($school->phone)<li>&#9742; {{ $school->phone }}</li>@endif
                    @if($school->email)<li>&#9993; {{ $school->email }}</li>@endif
                </ul>
            </div>
            <form class="swcon2-form" method="POST" action="{{ $enquiryUrl }}" onsubmit="return swSubmitEnquiry2(event)">
                @csrf
                <input type="hidden" name="enquiry_type" value="General">
                <input name="name" placeholder="Your name" required>
                <input name="phone" placeholder="Mobile number" required>
                <input name="email" type="email" placeholder="Email (optional)">
                <textarea name="message" rows="3" placeholder="Your message" required></textarea>
                <button class="sw-btn sw-btn-accent" type="submit">Send Enquiry</button>
                <p class="swcon2-note" id="swCon2Note" role="status"></p>
            </form>
        </div>
    </div>
</section>
@push('styles')
<style>
    .swcon2{padding:84px 0;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary))}
    .swcon2-card{display:grid;grid-template-columns:1fr 1.1fr;gap:0;border-radius:24px;overflow:hidden;box-shadow:0 30px 70px rgba(0,0,0,.25)}
    .swcon2-left{padding:48px 40px;color:#fff}
    .swcon2-title{font-family:var(--sw-serif);font-size:2rem;font-weight:700;margin:.2em 0 .4em}
    .swcon2-lead{opacity:.9;margin:0 0 1.4em}
    .swcon2-info{list-style:none;padding:0;margin:0;line-height:2.1;opacity:.95}
    .swcon2-form{background:rgba(255,255,255,.96);padding:40px;display:flex;flex-direction:column;gap:12px}
    .swcon2-form input,.swcon2-form textarea{padding:12px 14px;border:1px solid #e5e7eb;border-radius:10px;font:inherit}
    .swcon2-note{margin:6px 0 0;font-weight:600}
    @media(max-width:860px){.swcon2-card{grid-template-columns:1fr}}
</style>
@endpush
@push('scripts')
<script>
function swSubmitEnquiry2(e){e.preventDefault();var f=e.target,n=document.getElementById('swCon2Note');n.textContent='Sending…';n.style.color='#555';fetch(f.action,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new FormData(f)}).then(function(r){return r.json();}).then(function(d){n.textContent=d.message||'Thank you!';n.style.color=d.status==='success'?'green':'crimson';if(d.status==='success')f.reset();}).catch(function(){n.textContent='Something went wrong.';n.style.color='crimson';});return false;}
</script>
@endpush
