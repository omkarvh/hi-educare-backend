<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Generated Documents</title>
    <style>
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Arial, 'DejaVu Sans', sans-serif;
            margin: 0;
            padding: 0;
            background: white;
        }
    </style>
    @if(isset($imposition))
    <style>
        @page { size: {{ $imposition['paper'] }} {{ $imposition['orientation'] }}; margin: 0; }
    </style>
    @else
    <style>
        body { padding: 10px; }

        /* This container for each card helps with spacing and page breaks */
        .card-container {
            /* Prevents a single card from being split across two pages */
            page-break-inside: avoid;
            /* Center the card horizontally on the page */
            display: block;
            margin: 0 auto 20px auto;
        }

        /* Force page break after each certificate page */
        .certificate-page {
            page-break-after: always;
            margin-bottom: 0;
        }

        /* This rule removes the margin from the very last card */
        .card-container:last-child {
            margin-bottom: 0;
            page-break-after: avoid;
        }

        /* Remove box-shadows and add a light border for cutting guides */
        .card-container > div[style*="box-shadow"],
        .card-container > table[style*="box-shadow"] {
            box-shadow: none !important;
            border: 1px solid #ccc !important;
        }
    </style>
    @endif
</head>
<body>
    @if(isset($imposition))
        {{-- mm-accurate N-up card sheets with cut marks --}}
        @include('school.certificates.generate._imposed_pages', ['imposition' => $imposition])
    @else
        {{-- Flow documents: one per page --}}
        @foreach($generatedDocs as $docHtml)
            <div class="card-container {{ ($generation_mode ?? '') === 'certificate_page' ? 'certificate-page' : '' }}">
                {!! $docHtml !!}
            </div>
        @endforeach
    @endif

    @if(!empty($fabricRender))
        {{-- Canvas Designer templates: per-student fabric render (Strategy B) --}}
        @include('school.certificates.generate._fabric_render', ['fabricRender' => $fabricRender])
    @endif
</body>
</html>
