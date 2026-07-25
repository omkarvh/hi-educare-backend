{{--
    Strategy-B client-side renderer for Canvas Designer (fabric) templates.

    Each imposition cell holds an empty `.fabric-slot[data-doc=i]` stub; this
    script instantiates a fabric StaticCanvas per slot from the matching
    per-student JSON (already substituted server-side by FabricCardData) and
    renders at 3× for print sharpness. Long single-line data fields are
    shrunk-to-fit so names never overflow the card.

    Expects: $fabricRender = [
        'docs'   => array<int, array>  substituted fabric JSON per student,
        'card_w' => float (mm), 'card_h' => float (mm),
        'inline' => bool  true = inline the fabric lib (Browsershot page, no network),
    ]

    Sets window.__cardsRendered = true when done — Browsershot waits on it.
--}}
@if(!empty($fabricRender['inline']))
    <script>{!! file_get_contents(public_path('local-cdn-cache/cdn-jsdelivr-net-fabric.min.js')) !!}</script>
@else
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-fabric.min.js') }}"></script>
@endif
<script>
(function () {
    var docs = @json($fabricRender['docs']);
    var MM = 96 / 25.4;
    var MULT = 3; // render resolution multiplier (~288 dpi)
    var W = {{ (float) $fabricRender['card_w'] }} * MM;
    var H = {{ (float) $fabricRender['card_h'] }} * MM;

    function markDoneWhenZero(state) {
        state.pending--;
        if (state.pending <= 0) {
            window.__cardsRendered = true;
        }
    }

    // The JSON stores the stand-in's dimensions (e.g. 100×100 svg); the real
    // student photo is much larger, and fabric would treat the stored size as
    // a source CROP (top-left corner → solid color patch). Re-fit each
    // placeholder image into its designed box: photos cover-crop centered,
    // QR/barcode/logo/signature contain (never cropped).
    function refitPlaceholderImages(canvas) {
        canvas.getObjects().forEach(function (o) {
            if (!o.data || !o.data.placeholder || !o.isType('image')) return;
            var el = o.getElement ? o.getElement() : o._element;
            if (!el) return;
            var natW = el.naturalWidth || el.width;
            var natH = el.naturalHeight || el.height;
            if (!natW || !natH) return;

            var boxW = o.width * o.scaleX;
            var boxH = o.height * o.scaleY;
            if (boxW <= 0 || boxH <= 0) return;

            if (/photo/i.test(o.data.placeholder)) {
                // cover: fill the box, center-crop the overflow
                var scale = Math.max(boxW / natW, boxH / natH);
                var cropW = boxW / scale, cropH = boxH / scale;
                o.set({
                    width: cropW, height: cropH,
                    cropX: (natW - cropW) / 2, cropY: (natH - cropH) / 2,
                    scaleX: scale, scaleY: scale,
                });
                // E3 photo frame: the clipPath is authored to cover the image's
                // unscaled box, which just changed to the crop size — re-fit it so
                // the frame (circle/hexagon/…) stays correct after cover-crop.
                if (o.clipPath && o.clipPath.width && o.clipPath.height) {
                    o.clipPath.scaleX = o.width / o.clipPath.width;
                    o.clipPath.scaleY = o.height / o.clipPath.height;
                }
            } else {
                // contain: fit fully inside the box, centered (QR must stay scannable)
                var fit = Math.min(boxW / natW, boxH / natH);
                var props = {
                    width: natW, height: natH,
                    cropX: 0, cropY: 0,
                    scaleX: fit, scaleY: fit,
                };
                // recenter only for default (left/top) origins — centered origins stay put
                if (!o.originX || o.originX === 'left') props.left = o.left + (boxW - natW * fit) / 2;
                if (!o.originY || o.originY === 'top') props.top = o.top + (boxH - natH * fit) / 2;
                o.set(props);
            }
            o.setCoords();
        });
    }

    function shrinkPlaceholderText(canvas) {
        canvas.getObjects().forEach(function (o) {
            if (!o.data || !o.data.placeholder || typeof o.text !== 'string') return;
            // available width depends on the anchor: center-origin text grows both ways
            var maxW = o.originX === 'center'
                ? 2 * Math.min(o.left, W - o.left) - 4
                : W - o.left - 2;
            if (maxW > 8 && o.width * (o.scaleX || 1) > maxW) {
                var factor = maxW / (o.width * (o.scaleX || 1));
                o.set('fontSize', Math.max(5, o.fontSize * factor));
                if (o.initDimensions) o.initDimensions();
                o.setCoords();
            }
        });
    }

    function renderAll() {
        var slots = document.querySelectorAll('.fabric-slot');
        var state = { pending: slots.length };

        if (!state.pending) {
            window.__cardsRendered = true;
            return;
        }

        slots.forEach(function (slot) {
            var idx = parseInt(slot.getAttribute('data-doc'), 10);
            var json = docs[idx];
            if (!json) { markDoneWhenZero(state); return; }

            var el = document.createElement('canvas');
            slot.appendChild(el);

            var canvas = new fabric.StaticCanvas(el, {
                width: W * MULT,
                height: H * MULT,
                renderOnAddRemove: false,
            });
            canvas.setZoom(MULT);

            // Display size = the physical mm cell (the backing store stays 3×)
            el.style.width = '100%';
            el.style.height = '100%';

            canvas.loadFromJSON(json)
                .then(function () {
                    refitPlaceholderImages(canvas);
                    shrinkPlaceholderText(canvas);
                    canvas.renderAll();
                    el.style.width = '100%';
                    el.style.height = '100%';
                })
                .catch(function (err) {
                    if (window.console && console.error) console.error('Card render failed', idx, err);
                })
                .finally(function () { markDoneWhenZero(state); });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderAll);
    } else {
        renderAll();
    }
})();
</script>
