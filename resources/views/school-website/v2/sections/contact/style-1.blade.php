@php
    /** Form + info. Posts to the public enquiry endpoint (reuses AdmissionEnquiry). */
    $enquiryUrl = sw_enquiry_url($school);
@endphp
<section class="sw-section swcontact" id="contact">
    <div class="sw-container">
        <div style="text-align:center;margin-bottom:40px">
            <p class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Get in touch') }}</p>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Contact Us') }}</h2>
        </div>
        <div class="swcontact-grid">
            <div class="swcontact-info">
                @if($school->address)<p><strong>Address</strong><br>{{ $school->address }}</p>@endif
                @if($school->phone)<p><strong>Phone</strong><br>{{ $school->phone }}</p>@endif
                @if($school->email)<p><strong>Email</strong><br>{{ $school->email }}</p>@endif
            </div>
            <form class="swcontact-form" method="POST" action="{{ $enquiryUrl }}" onsubmit="return swSubmitEnquiry(event)">
                @csrf
                <input type="hidden" name="enquiry_type" value="General">
                <div class="swcontact-row">
                    <input name="name" placeholder="Your name" required>
                    <input name="phone" placeholder="Mobile number" required>
                </div>
                <input name="email" type="email" placeholder="Email (optional)">
                <textarea name="message" rows="4" placeholder="Your message" required></textarea>
                <button class="sw-btn" type="submit">Send Enquiry</button>
                <p class="swcontact-note" id="swContactNote" role="status"></p>
            </form>
        </div>
    </div>
</section>
@push('styles')
<style>
    .swcontact-grid{display:grid;grid-template-columns:1fr 1.4fr;gap:40px}
    .swcontact-info p{margin:0 0 18px;color:var(--sw-muted)}
    .swcontact-info strong{color:var(--sw-fg)}
    .swcontact-form input,.swcontact-form textarea{width:100%;padding:12px 14px;margin-bottom:14px;border:1px solid var(--sw-border);border-radius:10px;background:var(--sw-bg);color:var(--sw-fg);font:inherit}
    .swcontact-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .swcontact-note{margin:12px 0 0;font-weight:600}
    @media(max-width:820px){.swcontact-grid,.swcontact-row{grid-template-columns:1fr}}
</style>
@endpush
@push('scripts')
<script>
function swSubmitEnquiry(e){
    e.preventDefault();
    var f=e.target,note=document.getElementById('swContactNote');
    note.textContent='Sending…';note.style.color='var(--sw-muted)';
    fetch(f.action,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new FormData(f)})
     .then(function(r){return r.json();})
     .then(function(d){note.textContent=d.message||'Thank you!';note.style.color=d.status==='success'?'green':'crimson';if(d.status==='success')f.reset();})
     .catch(function(){note.textContent='Something went wrong. Please try again.';note.style.color='crimson';});
    return false;
}
</script>
@endpush
