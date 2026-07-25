@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <section class="sw-section">
        <div class="sw-container">
            <div class="swsucc">
                <div class="swsucc-head">
                    <span class="swsucc-check">&#10003;</span>
                    <h1>Application Received</h1>
                    <p>Reference ID: #{{ $enquiry->id }}</p>
                </div>

                <div class="swsucc-body">
                    <p class="swsucc-lead">
                        Thank you, <strong>{{ $enquiry->parent_name }}</strong>. Your admission application for
                        <strong>{{ $enquiry->student_name }}</strong> has been securely received.
                    </p>

                    <ol class="swsucc-timeline">
                        <li class="is-done">
                            <h4>Form Submitted</h4>
                            <p>Your details have been recorded in our system.</p>
                        </li>
                        @if(($enquiry->admission_fee ?? 0) > 0)
                            <li>
                                <h4>Payment Verification <span>(within 24 hours)</span></h4>
                                <p>We are verifying your transaction @if($enquiry->transaction_id)<span class="swsucc-badge">{{ $enquiry->transaction_id }}</span>@endif.</p>
                                <div class="swsucc-note">If you have already paid, please <strong>do not repay</strong> — we will confirm your payment and email you.</div>
                            </li>
                        @endif
                        <li>
                            <h4>School Contact <span>(within 24 hours)</span></h4>
                            <p>Our admission counselor will review your application and contact you via WhatsApp / call about the next steps.</p>
                        </li>
                    </ol>

                    @if($school->phone || $school->email)
                        <div class="swsucc-contact">
                            <span class="swsucc-contact-lbl">Contact Support</span>
                            @if($school->phone)<a href="tel:{{ $school->phone }}">&#9742; {{ $school->phone }}</a>@endif
                            @if($school->email)<span class="swsucc-contact-em">&#9993; {{ $school->email }}</span>@endif
                        </div>
                    @endif

                    <div class="swsucc-actions">
                        <a href="{{ route('public.admission.download', $enquiry->id) }}" class="sw-btn swsucc-dl">&#128462; Download Application (PDF)</a>
                        <a href="{{ sw_url('/') }}" class="sw-btn sw-btn-outline">Return to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swsucc{max-width:720px;margin:0 auto;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);box-shadow:0 16px 44px rgba(17,24,39,.08);overflow:hidden}
    .swsucc-head{background:linear-gradient(135deg,#16a34a,#059669);color:#fff;text-align:center;padding:44px 24px}
    .swsucc-check{display:inline-grid;place-items:center;width:76px;height:76px;border-radius:50%;background:rgba(255,255,255,.22);font-size:2.2rem;margin-bottom:16px;animation:swsucc-pop .6s cubic-bezier(.68,-.55,.265,1.55)}
    @keyframes swsucc-pop{0%{transform:scale(0)}100%{transform:scale(1)}}
    .swsucc-head h1{font-family:var(--sw-serif);font-size:clamp(1.6rem,3vw,2.1rem);margin:0;color:#fff}
    .swsucc-head p{margin:.4em 0 0;opacity:.9}
    .swsucc-body{padding:34px}
    .swsucc-lead{text-align:center;color:var(--sw-muted);margin:0 0 28px;line-height:1.7}
    .swsucc-lead strong{color:var(--sw-fg)}
    .swsucc-timeline{list-style:none;margin:0 0 8px;padding:0}
    .swsucc-timeline li{position:relative;padding:0 0 24px 40px}
    .swsucc-timeline li::before{content:"";position:absolute;left:0;top:2px;width:24px;height:24px;border-radius:50%;background:var(--sw-border)}
    .swsucc-timeline li.is-done::before{content:"\2713";color:#fff;background:#16a34a;display:grid;place-items:center;font-size:.8rem;font-weight:700}
    .swsucc-timeline li::after{content:"";position:absolute;left:11px;top:28px;bottom:0;width:2px;background:var(--sw-border)}
    .swsucc-timeline li:last-child::after{display:none}
    .swsucc-timeline h4{margin:0 0 4px;font-size:1rem;color:var(--sw-fg)}
    .swsucc-timeline h4 span{font-weight:400;color:var(--sw-muted);font-size:.85rem}
    .swsucc-timeline p{margin:0;color:var(--sw-muted);font-size:.9rem}
    .swsucc-badge{background:var(--sw-bg-alt);border:1px solid var(--sw-border);border-radius:6px;padding:1px 8px;font-size:.82rem}
    .swsucc-note{margin-top:8px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:8px;padding:8px 12px;font-size:.84rem}
    .swsucc-contact{text-align:center;background:var(--sw-bg-alt);border:1px dashed var(--sw-border);border-radius:12px;padding:18px;margin:24px 0}
    .swsucc-contact-lbl{display:block;text-transform:uppercase;letter-spacing:.08em;font-size:.72rem;color:var(--sw-muted);margin-bottom:8px}
    .swsucc-contact a{color:var(--sw-fg);font-weight:700;font-size:1.05rem}
    .swsucc-contact-em{display:block;color:var(--sw-muted);font-size:.88rem;margin-top:4px}
    .swsucc-actions{display:flex;flex-direction:column;gap:10px;margin-top:8px}
    .swsucc-actions .sw-btn{width:100%;justify-content:center}
    .swsucc-dl{padding:13px}
</style>
@endpush
