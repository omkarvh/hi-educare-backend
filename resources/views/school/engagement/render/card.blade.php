{{--
    Off-screen single-card render page for EngagementRenderService.
    One .fabric-slot sized to the card; the shared _fabric_render script mounts a
    fabric StaticCanvas into it and sets window.__cardsRendered = true, which
    Browsershot waits on before taking the screenshot.

    Expects: $cardW, $cardH (mm) and $fabricRender (docs/card_w/card_h/inline).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; background: #ffffff; }
        .eng-stage {
            width: {{ $cardW }}mm;
            height: {{ $cardH }}mm;
            overflow: hidden;
        }
        .fabric-slot {
            width: {{ $cardW }}mm;
            height: {{ $cardH }}mm;
        }
        .fabric-slot canvas { display: block; }
    </style>
</head>
<body>
    <div class="eng-stage">
        <div class="fabric-slot" data-doc="0" style="width: {{ $cardW }}mm; height: {{ $cardH }}mm;"></div>
    </div>

    @include('school.certificates.generate._fabric_render', ['fabricRender' => $fabricRender])
</body>
</html>
