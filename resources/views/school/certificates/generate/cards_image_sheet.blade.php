{{--
    Standalone one-side sheet for the individual-image (ZIP) export.

    Stacks EVERY selected card on a single page, each wrapped in a
    `.card-single[data-card-index="i"]` clip box sized to the physical card. The
    ChromeDriver loads this page once, waits for window.__cardsRendered, then
    screenshots each `.card-single` in turn — so `fabric.min.js` (fabric mode) is
    parsed once for the whole batch, not once per card.

    Both pipelines set window.__cardsRendered = true when done:
      - fabric: the shared _fabric_render partial
      - classic: the fit script below (mirrors _imposed_pages' auto-scale so the
        PNG matches the PDF exactly for templates not authored at the card size)

    Expects:
      $cardW, $cardH  float, card size in mm
      $cards          string[]  classic mode: pre-substituted, base64-inlined HTML per card
      $fabricRender   ?array    fabric mode: ['docs'=>[...], 'card_w'=>mm, 'card_h'=>mm, 'inline'=>true]
                                (mutually exclusive with a non-empty $cards)
--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        body { background: #ffffff; }
        .card-single {
            width: {{ $cardW }}mm;
            height: {{ $cardH }}mm;
            overflow: hidden;
            position: relative;
            display: block;
            background: #ffffff;
        }
        /* Classic card content, auto-scaled to fill the box (see fit script). */
        .card-fit {
            position: absolute;
            top: 0;
            left: 0;
            width: max-content;
            transform-origin: top left;
        }
    </style>
</head>
<body>
@if(!empty($fabricRender))
    {{-- Fabric: one empty slot per card; the shared partial mounts a StaticCanvas
         into each and sets window.__cardsRendered = true when all are done. --}}
    @foreach($fabricRender['docs'] as $i => $doc)
        <div class="card-single" data-card-index="{{ $i }}">
            <div class="fabric-slot" data-doc="{{ $i }}"
                 style="width:{{ $cardW }}mm;height:{{ $cardH }}mm;"></div>
        </div>
    @endforeach

    {{-- REUSE the exact PDF render script (refit images, shrink text, done flag).
         Never copy it — the fit logic is subtle and must not drift. --}}
    @include('school.certificates.generate._fabric_render', ['fabricRender' => $fabricRender])
@else
    {{-- Classic: pre-substituted, base64-inlined HTML per card. --}}
    @foreach($cards as $i => $cardHtml)
        <div class="card-single" data-card-index="{{ $i }}">
            <div class="card-fit">{!! $cardHtml !!}</div>
        </div>
    @endforeach

    <script>
    (function () {
        // Scale each card's natural (px-designed) size to exactly fill its
        // physical mm box — identical to _imposed_pages.fitCards() so the image
        // matches the PDF sheet. Runs on load (base64 images already decoded),
        // then flags the batch ready for screenshotting.
        function fitCards() {
            document.querySelectorAll('.card-single').forEach(function (cell) {
                var card = cell.querySelector('.card-fit');
                if (!card) return;
                card.style.transform = 'none';
                var cw = cell.clientWidth, ch = cell.clientHeight;
                var rect = card.getBoundingClientRect();
                if (rect.width < 20 || rect.height < 20) {
                    // Degenerate measurement (content is width:100%) — fill the box width
                    card.style.width = cw + 'px';
                    card.style.transform = 'none';
                    return;
                }
                var scale = Math.min(cw / rect.width, ch / rect.height);
                var dx = (cw - rect.width * scale) / 2;
                var dy = (ch - rect.height * scale) / 2;
                card.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + scale + ')';
            });
            window.__cardsRendered = true;
        }
        if (document.readyState === 'complete') { fitCards(); }
        else { window.addEventListener('load', fitCards); }
    })();
    </script>
@endif
</body>
</html>
