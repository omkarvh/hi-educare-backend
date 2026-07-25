@php
    /**
     * Pay-fees-online CTA — shown only when the school has online fee
     * payment enabled in the ERP. Parents pay through the parent portal.
     */
    $enabled = (bool) ($school->online_fee_payment_enabled ?? false);
    $link = data_get($content, 'cta_link') ?: route('login');
@endphp
@if($enabled)
<section class="swfee">
    <div class="sw-container swfee-in">
        <div class="swfee-ic">{!! \App\Services\SchoolWebsite\SwIcons::svg('shield-check', 28) !!}</div>
        <div style="flex:1">
            <h2 class="swfee-title">{{ data_get($content, 'title', 'Pay School Fees Online') }}</h2>
            <p class="swfee-sub">{{ data_get($content, 'body', 'Skip the queue — pay securely from home through the parent portal and download your receipt instantly.') }}</p>
        </div>
        <a class="sw-btn sw-btn-accent" href="{{ $link }}">{{ data_get($content, 'cta_text', 'Pay Fees Now') }} &#8594;</a>
    </div>
</section>
@endif
@push('styles')
<style>
    .swfee{padding:44px 0;background:var(--sw-bg-alt);border-top:1px solid var(--sw-border);border-bottom:1px solid var(--sw-border)}
    .swfee-in{display:flex;align-items:center;gap:24px;flex-wrap:wrap}
    .swfee-ic{width:60px;height:60px;border-radius:16px;display:grid;place-items:center;background:color-mix(in srgb,var(--sw-primary) 12%,transparent);color:var(--sw-primary);flex-shrink:0}
    .swfee-title{font-family:var(--sw-serif);margin:0 0 .15em;font-size:1.35rem;color:var(--sw-fg)}
    .swfee-sub{margin:0;color:var(--sw-muted);font-size:.94rem;max-width:60ch}
</style>
@endpush
