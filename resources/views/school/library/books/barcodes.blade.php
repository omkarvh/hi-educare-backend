<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Library Barcodes</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f0f0;
            margin: 0;
            padding: 20px;
        }
        .print-btn {
            display: block;
            width: 200px;
            margin: 0 auto 20px;
            padding: 10px 20px;
            background: #4e73df;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            border: none;
        }
        .page-a4 {
            background: white;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 10mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            display: flex;
            flex-wrap: wrap;
            align-content: flex-start;
            gap: 10mm;
        }
        .barcode-label {
            width: 60mm;
            height: 35mm;
            border: 1px dashed #ccc;
            padding: 3mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-sizing: border-box;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .barcode-label img {
            max-width: 100%;
            height: 12mm;
            margin-bottom: 2mm;
            object-fit: contain;
        }
        .book-title {
            font-size: 11px;
            line-height: 1.2;
            font-weight: bold;
            margin: 0;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            flex-shrink: 0;
        }
        .book-code {
            font-size: 10px;
            color: #333;
            margin: 2px 0 0 0;
            flex-shrink: 0;
            line-height: 1.2;
        }
        @media print {
            body { background: none; padding: 0; }
            .print-btn { display: none; }
            .page-a4 { box-shadow: none; margin: 0; width: 100%; padding: 0; gap: 5mm; }
            .barcode-label { border-color: transparent; }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> Print Barcodes</button>

    <div class="page-a4">
        @foreach($books as $book)
            @for($i = 0; $i < $book->quantity; $i++)
            <div class="barcode-label">
                @php
                    $barcodeData = $book->barcode ?? $book->isbn ?? 'BK-'.$book->id;
                @endphp
                <img src="data:image/png;base64,{{ \Milon\Barcode\Facades\DNS1DFacade::getBarcodePNG((string)$barcodeData, 'C128', 1.5, 55) }}" alt="Barcode">
                <p class="book-title">{{ Str::limit($book->title, 40) }}</p>
                <p class="book-code">{{ $barcodeData }}</p>
            </div>
            @endfor
        @endforeach
    </div>

</body>
</html>
