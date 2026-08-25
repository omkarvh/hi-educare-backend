@php
    $layout = \App\Services\AdmitCardSheetLayout::for((int) ($perPage ?? 1));
    $sheets = collect($cards)->chunk($layout['perPage']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admit Cards' }}</title>
    {{--
        The page frame only: sheet size, N-up imposition, page breaks and the
        Print button. Everything the card itself looks like comes from the
        school's admit card design (a certificates row, category = admit_card),
        rendered by AdmitCardRenderer. Nothing about the card's appearance belongs
        in this file — that is exactly what made the old print.blade.php
        un-editable.

        The N-up geometry lives in AdmitCardSheetLayout so the queued PDF job
        produces the identical sheet.
    --}}
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; }
        .no-print { text-align: center; margin-bottom: 20px; }
        .print-btn { background: #007bff; color: #fff; border: none; padding: 10px 20px; font-size: 16px; cursor: pointer; border-radius: 5px; }
        .print-btn:hover { background: #0056b3; }
        .preview-note {
            max-width: 800px; margin: 0 auto 14px auto; padding: 10px 14px;
            background: #fff8e1; border: 1px solid #ffe082; border-radius: 5px;
            color: #6d4c00; font-size: 14px; text-align: left;
        }

        .sheet {
            margin: 0 auto 24px auto; background: #fff; padding: 6mm; box-sizing: content-box;
            width: {{ $layout['landscape'] ? 285 : 198 }}mm;
            box-shadow: 0 2px 10px rgba(0,0,0,.12);
        }
        .sheet:last-child { margin-bottom: 0; }
        .page-break { page-break-after: always; }
        .page-break:last-child { page-break-after: auto; }

        {!! \App\Services\AdmitCardSheetLayout::css($layout) !!}

        @media print {
            body { background-color: #fff; padding: 0; }
            .no-print { display: none; }
            .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; }
            /* Print backgrounds and borders exactly as designed. */
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; color-adjust: exact !important; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        @isset($previewNote)
            <div class="preview-note">{{ $previewNote }}</div>
        @endisset
        @if($layout['perPage'] > 1)
            <div class="preview-note">
                {{ $layout['perPage'] }} cards per sheet — each card is scaled to
                {{ round($layout['scale'] * 100) }}% and the sheet prints
                {{ $layout['landscape'] ? 'landscape' : 'portrait' }}.
                Set your print dialog to A4 at 100% (no "fit to page").
            </div>
        @endif
        <button onclick="window.print()" class="print-btn">Print Admit Cards</button>
    </div>

    @foreach($sheets as $sheet)
        <div class="page-break">
            <div class="sheet">
                <div class="slots">
                    @foreach($sheet as $card)
                        <div class="slot"><div class="card-canvas">{!! $card !!}</div></div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</body>
</html>
