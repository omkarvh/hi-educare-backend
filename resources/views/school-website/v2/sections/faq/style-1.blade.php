@php
    /** Accordion FAQ. Content-driven items [{q,a}]. */
    $items = data_get($content, 'items') ?: [
        ['q' => 'What is the admission process?', 'a' => 'Fill the enquiry form and our team will guide you through the steps.'],
        ['q' => 'What curriculum do you follow?', 'a' => 'We follow the CBSE curriculum with a focus on holistic development.'],
        ['q' => 'Do you provide transport?', 'a' => 'Yes, school transport is available across major routes.'],
    ];
    $uid = 'faq'.$section->id;
@endphp
<section class="sw-section swfaq">
    <div class="sw-container" style="max-width:820px">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Questions') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Frequently Asked Questions') }}</h2>
        </div>
        <div class="swfaq-list">
            @foreach($items as $i => $item)
                <details class="swfaq-item" {{ $i === 0 ? 'open' : '' }}>
                    <summary class="swfaq-q">{{ $item['q'] ?? '' }}<span class="swfaq-ic">+</span></summary>
                    <div class="swfaq-a">{{ $item['a'] ?? '' }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swfaq-list{display:flex;flex-direction:column;gap:12px}
    .swfaq-item{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:12px;padding:4px 20px}
    .swfaq-q{cursor:pointer;font-weight:600;padding:16px 0;display:flex;justify-content:space-between;align-items:center;list-style:none}
    .swfaq-q::-webkit-details-marker{display:none}
    .swfaq-ic{font-size:1.4rem;color:var(--sw-primary);transition:.2s}
    .swfaq-item[open] .swfaq-ic{transform:rotate(45deg)}
    .swfaq-a{color:var(--sw-muted);padding:0 0 18px}
</style>
@endpush
