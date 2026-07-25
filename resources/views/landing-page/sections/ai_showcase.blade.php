@php
    $content = $section->content ?? [];
    $bullets = $content['bullets'] ?? [];
    $titleHtml = preg_replace('/\{(.+?)\}/', '<span style="color: var(--primary)">$1</span>', e($section->title));
@endphp

@once('lp-ai_showcase-css')
<style>
    .lp-ai { padding: var(--sect-pad) 0; background: var(--dark); position: relative; overflow: hidden; }
    .lp-ai::before {
        content: '';
        position: absolute;
        top: -30%;
        left: -10%;
        width: 50%;
        height: 90%;
        background: radial-gradient(closest-side, rgba(var(--primary-rgb), .18), transparent);
        pointer-events: none;
    }
    .lp-ai .lp-ai-eyebrow {
        display: inline-block;
        background: rgba(var(--primary-rgb), .15);
        color: var(--primary);
        font-weight: 700;
        font-size: .75rem;
        letter-spacing: .06em;
        text-transform: uppercase;
        padding: .35rem .9rem;
        border-radius: var(--r-pill);
        margin-bottom: 1rem;
    }
    .lp-ai h2 {
        font-family: var(--font-head);
        font-weight: 700;
        color: #fff;
        font-size: clamp(1.7rem, 1.1rem + 2vw, 2.7rem);
        line-height: 1.2;
        margin-bottom: 1.5rem;
    }
    .lp-ai .lp-ai-bullet { display: flex; gap: 1rem; margin-bottom: 1.25rem; }
    .lp-ai .lp-ai-bullet .lp-icon-tile { background: rgba(var(--primary-rgb), .15); flex-shrink: 0; }
    .lp-ai .lp-ai-bullet h6 { color: #fff; font-family: var(--font-head); font-weight: 600; margin-bottom: .2rem; }
    .lp-ai .lp-ai-bullet p { color: rgba(255, 255, 255, .6); font-size: .9rem; margin: 0; }
    .lp-ai .lp-ai-chat {
        background: rgba(255, 255, 255, .05);
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: var(--r-card);
        padding: 1.5rem;
        backdrop-filter: blur(10px);
    }
    .lp-ai .lp-ai-msg {
        border-radius: var(--r-chip);
        padding: .8rem 1.1rem;
        margin-bottom: 1rem;
        max-width: 85%;
        font-size: .92rem;
    }
    .lp-ai .lp-ai-msg.is-q { background: rgba(255, 255, 255, .12); color: #fff; margin-left: auto; }
    .lp-ai .lp-ai-msg.is-a { background: var(--primary); color: #fff; }
    .lp-ai .lp-ai-typing { color: rgba(255, 255, 255, .5); font-size: .8rem; }
</style>
@endonce

<section class="lp-ai">
    <div class="container position-relative">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6">
                @if($section->subtitle)
                    <span class="lp-ai-eyebrow"><i class="fas fa-robot me-1"></i> {{ $section->subtitle }}</span>
                @endif
                <h2>{!! $titleHtml !!}</h2>
                @foreach($bullets as $bullet)
                    <div class="lp-ai-bullet">
                        <span class="lp-icon-tile"><i class="{{ $bullet['icon'] ?? 'fas fa-check' }}"></i></span>
                        <div>
                            <h6>{{ $bullet['title'] ?? '' }}</h6>
                            <p>{{ $bullet['desc'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="col-lg-6">
                <div class="lp-ai-chat">
                    <div class="lp-ai-msg is-q">{{ $content['sample_question'] ?? 'When is the next fee installment due?' }}</div>
                    <div class="lp-ai-msg is-a">{{ $content['sample_answer'] ?? 'The next installment is due on 5 August. Would you like the payment link?' }}</div>
                    <div class="lp-ai-typing"><i class="fas fa-circle-notch fa-spin me-1"></i> AI Assistant is online</div>
                </div>
            </div>
        </div>
    </div>
</section>
