{{--
    Renders imposed card pages from a CardImpositionService::impose() result.
    Everything is positioned in mm so Chrome/Browsershot output is dimensionally
    accurate. Card content is auto-scaled client-side to exactly fill its cell.

    Expects: $imposition
--}}
@php
    $tick = min(5.0, max(0.0, $imposition['margin_mm'] - 1));
@endphp
<style>
    .imp-page {
        position: relative;
        width: {{ $imposition['paper_w'] }}mm;
        height: {{ $imposition['paper_h'] }}mm;
        background: #fff;
        overflow: hidden;
        page-break-after: always;
        break-after: page;
    }
    .imp-page:last-child { page-break-after: auto; break-after: auto; }
    .imp-cell { position: absolute; overflow: hidden; }
    .imp-card { position: absolute; top: 0; left: 0; width: max-content; transform-origin: top left; }
    .imp-mark { position: absolute; background: #888; }
</style>

@foreach($imposition['pages'] as $pageDocs)
    <div class="imp-page">
        @if($imposition['cut_marks'] && $tick > 0.5)
            @foreach($imposition['v_cuts'] as $x)
                <div class="imp-mark" style="left: {{ $x }}mm; top: 0; width: 0.25mm; height: {{ $tick }}mm;"></div>
                <div class="imp-mark" style="left: {{ $x }}mm; bottom: 0; width: 0.25mm; height: {{ $tick }}mm;"></div>
            @endforeach
            @foreach($imposition['h_cuts'] as $y)
                <div class="imp-mark" style="top: {{ $y }}mm; left: 0; height: 0.25mm; width: {{ $tick }}mm;"></div>
                <div class="imp-mark" style="top: {{ $y }}mm; right: 0; height: 0.25mm; width: {{ $tick }}mm;"></div>
            @endforeach
        @endif

        @foreach($pageDocs as $i => $doc)
            @continue($doc === '' || $doc === null)
            <div class="imp-cell" style="left: {{ $imposition['cells'][$i]['x'] }}mm; top: {{ $imposition['cells'][$i]['y'] }}mm; width: {{ $imposition['card_w'] }}mm; height: {{ $imposition['card_h'] }}mm;">
                <div class="imp-card">{!! $doc !!}</div>
            </div>
        @endforeach
    </div>
@endforeach

<script>
(function () {
    // Scale each card's natural (px-designed) size to exactly fill its physical mm cell.
    function fitCards() {
        document.querySelectorAll('.imp-cell').forEach(function (cell) {
            var card = cell.querySelector('.imp-card');
            if (!card) return;
            card.style.transform = 'none';
            var cw = cell.clientWidth, ch = cell.clientHeight;
            var rect = card.getBoundingClientRect();
            if (rect.width < 20 || rect.height < 20) {
                // Degenerate measurement (e.g. content is width:100%) — let it fill the cell width
                card.style.width = cw + 'px';
                card.style.transform = 'none';
                return;
            }
            var scale = Math.min(cw / rect.width, ch / rect.height);
            var dx = (cw - rect.width * scale) / 2;
            var dy = (ch - rect.height * scale) / 2;
            card.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + scale + ')';
        });
    }
    if (document.readyState === 'complete') { fitCards(); } else { window.addEventListener('load', fitCards); }
    window.addEventListener('beforeprint', fitCards);
})();
</script>
