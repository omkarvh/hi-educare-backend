<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Tags</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; margin: 0; padding: 20px; }
        .print-btn {
            display: block; width: 220px; margin: 0 auto 20px; padding: 10px 20px;
            background: #4f46e5; color: #fff; text-align: center; text-decoration: none;
            border-radius: 5px; font-weight: bold; cursor: pointer; border: none;
        }
        .page-a4 {
            background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto; padding: 10mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1); display: flex; flex-wrap: wrap;
            align-content: flex-start; gap: 6mm;
        }
        .label {
            width: 60mm; height: 38mm; border: 1px dashed #bbb; padding: 3mm;
            display: flex; align-items: center; box-sizing: border-box;
            page-break-inside: avoid; overflow: hidden;
        }
        .label .qr { width: 22mm; height: 22mm; flex: 0 0 22mm; margin-right: 3mm; }
        .label .qr svg { width: 100%; height: 100%; }
        .label .meta { flex: 1 1 auto; min-width: 0; text-align: center; }
        .label .name { font-size: 10px; font-weight: bold; line-height: 1.1; max-height: 22px; overflow: hidden; margin-bottom: 2mm; }
        .label .barcode { width: 100%; height: 9mm; object-fit: contain; }
        .label .tag { font-size: 10px; font-weight: bold; margin-top: 1mm; letter-spacing: 0.5px; }
        .empty { text-align: center; color: #888; width: 100%; padding: 40px; }
        @media print {
            body { background: #fff; padding: 0; }
            .print-btn { display: none; }
            .page-a4 { box-shadow: none; margin: 0; width: auto; min-height: auto; padding: 8mm; }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">🖨️ Print Tags</button>
    <div class="page-a4">
        @forelse($labels as $label)
            <div class="label">
                <div class="qr">{!! $label['qr'] !!}</div>
                <div class="meta">
                    <div class="name">{{ $label['name'] }}</div>
                    <img class="barcode" src="{{ $label['barcode'] }}" alt="barcode">
                    <div class="tag">{{ $label['tag'] }}</div>
                </div>
            </div>
        @empty
            <div class="empty">No assets selected for tag printing.</div>
        @endforelse
    </div>
    @if($single ?? false)
    <script>window.addEventListener('load', function () { setTimeout(function(){ window.print(); }, 300); });</script>
    @endif
</body>
</html>
