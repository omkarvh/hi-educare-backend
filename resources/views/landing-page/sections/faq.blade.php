@php
    // Expects $section->content['faqs'] to be an array of Q&A items
    $faqs = $section->content['faqs'] ?? [
        ['question' => 'Is there a setup fee?', 'answer' => 'No, there are no hidden setup fees on any of our plans.'],
        ['question' => 'Can I change my plan later?', 'answer' => 'Yes, you can easily upgrade or downgrade your plan at any time from your school\'s subscription management panel.'],
        ['question' => 'Is my data secure?', 'answer' => 'Absolutely. We use industry-standard encryption and security practices to ensure your school\'s data is always safe and secure.'],
        ['question' => 'Do you provide customer support?', 'answer' => 'Yes, all our plans come with dedicated email support. Our Growth and Enterprise plans also include priority phone support.']
    ];
@endphp

@once('lp-faq-css')
<style>
    .lp-faq { padding: var(--sect-pad) 0; background: var(--bg-soft); }
    .lp-faq .accordion-item {
        border: 1px solid var(--border);
        border-radius: var(--r-chip) !important;
        margin-bottom: .6rem;
        overflow: hidden;
        background: #fff;
    }
    .lp-faq .accordion-button {
        font-family: var(--font-head);
        font-weight: 600;
        color: var(--dark);
        background: #fff;
        box-shadow: none;
    }
    .lp-faq .accordion-button:not(.collapsed) {
        background: var(--p-soft);
        color: var(--primary);
    }
    .lp-faq .accordion-button:focus { box-shadow: 0 0 0 2px var(--p-border); }
    .lp-faq .accordion-button::after { filter: grayscale(1); }
    .lp-faq .accordion-body { color: var(--muted); }
</style>
@endonce

<section id="faq" class="lp-faq">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <x-landing.section-head
                    :eyebrow="$section->content['eyebrow'] ?? 'FAQ'"
                    :title="$section->title ?? 'Frequently Asked Questions'"
                    :subtitle="$section->subtitle" />

                <div class="accordion" id="faqAccordion">
                    @foreach($faqs as $index => $faq)
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading{{ $index }}">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $index }}" aria-expanded="false" aria-controls="collapse{{ $index }}">
                                    {{ $faq['question'] ?? 'Question' }}
                                </button>
                            </h2>
                            <div id="collapse{{ $index }}" class="accordion-collapse collapse" aria-labelledby="heading{{ $index }}" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    {{ $faq['answer'] ?? 'Answer' }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
