<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Admit Card' }}</title>
    {{--
        PDF frame for the rendered admit card(s). Deliberately separate from
        rendered.blade.php: no Print button, no screen background, and @page
        margins instead of body padding. The card markup itself is the school's
        design — see AdmitCardRenderer.
    --}}
    <style>
        @page { margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 0; padding: 0; background: #fff; }
        .admit-card-sheet { width: 100%; page-break-inside: avoid; }
        .page-break { page-break-after: always; }
        .page-break:last-child { page-break-after: auto; }
    </style>
</head>
<body>
    @foreach($cards as $card)
        <div class="page-break">
            <div class="admit-card-sheet">{!! $card !!}</div>
        </div>
    @endforeach
</body>
</html>
