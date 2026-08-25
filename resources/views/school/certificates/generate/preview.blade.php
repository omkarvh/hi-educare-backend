@extends('adminlte::page')

@section('title', 'Generated Documents Preview')

@section('content_header')
    <div class="print-controls"><h3>Generated Documents Preview</h3></div>
@stop

@section('css')
<style>
    /* Imposed sheet preview (ID Cards) */
    .imp-viewport {
        background-color: #e9ecef;
        padding: 20px;
        overflow-x: auto;
    }
    .imp-viewport .imp-page {
        margin: 0 auto 20px auto;
        box-shadow: 0 2px 10px rgba(0,0,0,0.25);
    }
    .imp-viewport .imp-page:last-child { margin-bottom: 0; }
    .imp-sheet-info {
        text-align: center;
        color: #6c757d;
        font-size: 0.85rem;
        padding-bottom: 10px;
    }

    /* CSS for SINGLE PAGE LAYOUT (Certificates) */
    .single-page-layout .page-wrapper {
        margin: 20px auto;
        padding: 20px;
        background: white;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
        break-after: always;
        max-width: 800px;
    }

    @if(isset($imposition))
    @media print {
        @page { size: {{ $imposition['paper'] }} {{ $imposition['orientation'] }}; margin: 0; }
    }
    @endif

    /* General Print Styles */
    @media print {
        /* Hide all AdminLTE chrome */
        .main-sidebar,
        .main-header,
        .main-footer,
        .control-sidebar,
        .print-controls,
        .content-header,
        .imp-sheet-info,
        body > .wrapper > :not(.content-wrapper) {
            display: none !important;
        }

        /* Reset all layout wrappers and containers to full page width */
        body,
        .wrapper,
        .content-wrapper,
        .card-body {
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: #fff !important;
        }

        .imp-viewport { padding: 0 !important; background: #fff !important; overflow: visible !important; }
        .imp-viewport .imp-page { margin: 0 !important; box-shadow: none !important; }

        .single-page-layout .page-wrapper { background-color: #fff !important; box-shadow: none !important; margin: 0; border: 1px solid #ccc; max-width: 100%; }
    }
</style>
@stop

@section('content')
<div class="card">
    <div class="card-header print-controls">
        <p class="mb-0">This page is optimized for printing. Use the button below or your browser's print function (Ctrl+P or Cmd+P).</p>
        <button onclick="window.print();" class="btn btn-primary mt-2"><i class="fas fa-print"></i> Print Documents</button>
        @if(isset($params))
            @php
                $pdfFormAction = $pdfAction
                    ?? (isset($params['interactive_inputs']) ? route('school.generate-document.interactive') : route('school.generate-document.generate'));
            @endphp
            @if(isset($imposition))
                {{-- Grid mode: sheet setup (paper + orientation) is already part of the request --}}
                <form action="{{ $pdfFormAction }}" method="POST" style="display: inline-block;">
                    @csrf
                    @foreach($params as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $subKey => $subValue)
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <input type="hidden" name="output_type" value="pdf">
                    <button type="submit" class="btn btn-success mt-2 ml-2">
                        <i class="fas fa-file-pdf"></i> Download PDF ({{ strtoupper($imposition['paper']) }} {{ ucfirst($imposition['orientation']) }})
                    </button>
                </form>

                @if(!empty($allowImagesZip))
                    {{-- PVC ID-card printers: one PNG per card in a ZIP. Built entirely
                         in the browser from the canvases already rendered on this page —
                         no server round-trip, so it never hits the headless-Chrome
                         timeout that the imposed-sheet render can under `artisan serve`. --}}
                    <button type="button" id="dl-images-zip" class="btn btn-info mt-2 ml-2"
                            title="For PVC/plastic card printers (Evolis, Zebra, Fargo). Each card is saved as a separate high-resolution PNG inside a ZIP.">
                        <i class="fas fa-images"></i> Download as Images (ZIP)
                    </button>
                @endif
            @else
                <form action="{{ $pdfFormAction }}" method="POST" style="display: inline-block;">
                    @csrf
                    @foreach($params as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $subKey => $subValue)
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <input type="hidden" name="output_type" value="pdf">
                    <input type="hidden" name="pdf_orientation" value="portrait">
                    <button type="submit" class="btn btn-success mt-2 ml-2">
                        <i class="fas fa-file-pdf"></i> Download PDF (Portrait)
                    </button>
                </form>

                <form action="{{ $pdfFormAction }}" method="POST" style="display: inline-block;">
                    @csrf
                    @foreach($params as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $subKey => $subValue)
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <input type="hidden" name="output_type" value="pdf">
                    <input type="hidden" name="pdf_orientation" value="landscape">
                    <button type="submit" class="btn btn-warning mt-2 ml-2">
                        <i class="fas fa-file-pdf"></i> Download PDF (Landscape)
                    </button>
                </form>
            @endif
        @endif
    </div>
    <div class="card-body p-0">
        @if(isset($imposition))
            <div class="imp-viewport">
                <div class="imp-sheet-info">
                    {{ strtoupper($imposition['paper']) }} {{ ucfirst($imposition['orientation']) }}
                    &middot; Card {{ $imposition['card_w'] }} × {{ $imposition['card_h'] }} mm
                    &middot; {{ $imposition['cols'] }} × {{ $imposition['rows'] }} = {{ $imposition['per_page'] }} cards/sheet
                    &middot; {{ count($imposition['pages']) }} {{ Str::plural('sheet', count($imposition['pages'])) }}
                </div>
                @include('school.certificates.generate._imposed_pages', ['imposition' => $imposition])
                @if(!empty($fabricRender))
                    {{-- Canvas Designer templates: per-student fabric render (Strategy B) --}}
                    @include('school.certificates.generate._fabric_render', ['fabricRender' => $fabricRender])
                @endif
            </div>
        @else
            <div class="single-page-layout">
                {{-- Loop through the pre-rendered HTML documents --}}
                @foreach($generatedDocs as $docHtml)
                    <div class="page-wrapper">{!! $docHtml !!}</div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@stop

@section('js')
@if(!empty($allowImagesZip))
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-jszip.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-html2canvas.min.js') }}"></script>
<script>
(function () {
    // Build the per-card image ZIP entirely in the browser from the canvases this
    // page already rendered. Fabric templates expose a real <canvas> per card
    // (captured directly, at its 3× backing-store resolution); classic HTML cards
    // are rasterised with html2canvas. No server render → no headless-Chrome
    // timeout, and works the same under `artisan serve` or production.
    var btn = document.getElementById('dl-images-zip');
    if (!btn) return;

    var labels   = window.__cardLabels   || @json($labels ?? []);
    var zipName  = window.__imagesZipName || @json($imagesZipName ?? 'id-cards-images.zip');
    var autoRun  = @json(!empty($params['auto_images']));
    var frontCount = labels.length;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function slug(s) {
        s = (s == null ? '' : String(s)).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        return s;
    }
    // Mirrors the server cardFilename(): "01_kabir-singh-adm001", unicode-safe.
    function baseName(personIdx) {
        var s = slug(labels[personIdx]);
        return pad(personIdx + 1) + '_' + (s || ('card-' + (personIdx + 1)));
    }
    function canvasToBlob(canvas) {
        return new Promise(function (res, rej) {
            try { canvas.toBlob(function (b) { b ? res(b) : rej(new Error('empty canvas')); }, 'image/png'); }
            catch (e) { rej(e); }   // tainted canvas → SecurityError
        });
    }
    function waitForFabric() {
        // Fabric cards finish asynchronously; _fabric_render flips this flag.
        if (!document.querySelector('.fabric-slot')) return Promise.resolve();
        return new Promise(function (res) {
            var tries = 0;
            (function poll() {
                if (window.__cardsRendered || tries++ > 150) return res();
                setTimeout(poll, 100);
            })();
        });
    }

    // Capture one card element to a PNG blob. Fabric cards hold a <canvas> we can
    // export directly at its 3× backing resolution; classic HTML cards (and any
    // canvas that still won't export) go through html2canvas. Transform is cleared
    // so html2canvas rasterises the card at its natural design size, not the
    // shrink-to-fit preview scale.
    async function captureCard(card) {
        var canvas = card.querySelector('canvas');
        if (canvas) {
            try { return await canvasToBlob(canvas); }
            catch (e) { if (window.console) console.warn('[card-zip] canvas export failed, trying html2canvas', e); }
        }
        if (typeof html2canvas === 'undefined') throw new Error('html2canvas not loaded');
        var prev = card.style.transform;
        card.style.transform = 'none';
        try {
            var c = await html2canvas(card, { scale: 3, useCORS: true, backgroundColor: '#ffffff', logging: false });
            return await canvasToBlob(c);
        } finally {
            card.style.transform = prev;
        }
    }

    async function buildZip() {
        var orig = btn.innerHTML;
        btn.disabled = true;
        var failed = [];
        try {
            if (typeof JSZip === 'undefined') { alert('ZIP library failed to load. Please retry.'); return; }
            await waitForFabric();

            // .imp-card is the per-card wrapper in BOTH pipelines (fabric slot or
            // classic HTML lives inside it), so one loop covers both.
            var cards = Array.prototype.slice.call(document.querySelectorAll('.imp-card'));
            if (!cards.length) cards = Array.prototype.slice.call(document.querySelectorAll('.card-single, .page-wrapper'));

            var diag = 'imp-card=' + document.querySelectorAll('.imp-card').length
                + ' canvas=' + document.querySelectorAll('.imp-card canvas').length
                + ' fabric-slot=' + document.querySelectorAll('.fabric-slot').length
                + ' JSZip=' + (typeof JSZip) + ' html2canvas=' + (typeof html2canvas);
            if (window.console) console.log('[card-zip]', diag);

            if (!cards.length) { alert('No cards found to export.\n\n' + diag); return; }

            var hasBacks = cards.some(function (card) {
                var slot = card.querySelector('.fabric-slot');
                return slot && parseInt(slot.getAttribute('data-doc'), 10) >= frontCount;
            });

            var zip = new JSZip();
            for (var i = 0; i < cards.length; i++) {
                var slot = cards[i].querySelector('.fabric-slot');
                var idx = slot ? parseInt(slot.getAttribute('data-doc'), 10) : i;
                var isBack = idx >= frontCount;
                var person = isBack ? idx - frontCount : idx;
                var name = baseName(person) + (hasBacks ? (isBack ? '_back' : '_front') : '') + '.png';
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing ' + (i + 1) + '/' + cards.length;
                try { zip.file(name, await captureCard(cards[i])); }
                catch (e) { if (window.console) console.warn('[card-zip] card ' + i + ' failed', e); failed.push(i); }
            }

            var count = Object.keys(zip.files).length;
            if (!count) { alert('No card images could be captured.\n\n' + diag + '\nfailed=' + failed.length); return; }

            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Zipping…';
            var blob = await zip.generateAsync({ type: 'blob' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url; a.download = zipName;
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 5000);

            if (failed.length) {
                alert(failed.length + ' card(s) could not be exported (they were skipped); the rest are in the ZIP.');
            }
        } catch (e) {
            alert('Could not build the image ZIP: ' + (e && e.message ? e.message : e));
        } finally {
            btn.disabled = false; btn.innerHTML = orig;
        }
    }

    btn.addEventListener('click', buildZip);

    if (autoRun) {
        // Opened from the list page's "Download as Images" button — start once the
        // cards have rendered.
        if (document.readyState === 'complete') { setTimeout(buildZip, 500); }
        else { window.addEventListener('load', function () { setTimeout(buildZip, 500); }); }
    }
})();
</script>
@endif
@stop
