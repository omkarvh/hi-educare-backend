@extends('adminlte::page')
@section('title', $title ?? 'Generated Document')
@section('css')
<style>
    .document-container {
        margin: 20px auto;
        padding: 20px;
        background: white;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
        max-width: 800px; /* A4-like width */
    }
    @media print {
        body > .wrapper > :not(.content-wrapper), .print-controls, .content-header { display: none !important; }
        .content-wrapper, .card-body { padding: 0 !important; margin: 0 !important; }
        .card { border: none !important; box-shadow: none !important; }
        .document-container {
            box-shadow: none !important;
            border: none !important;
            margin: 0;
            padding: 0;
            max-width: 100%;
        }

        /* Force browsers to render ALL borders, backgrounds, and colors in print */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        /* Ensure table borders are solid black and visible */
        table, th, td {
            border-color: #000 !important;
        }

        /* Ensure divs with inline border styles also survive print */
        div[style*="border"] {
            border-color: #333 !important;
        }
    }
</style>
@stop
@section('content_header')
    <div class="print-controls"><h3>{{ $title ?? 'Generated Document' }}</h3></div>
@stop
@section('content')
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible print-controls">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-ban"></i> Error!</h5>
            {{ session('error') }}
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success alert-dismissible print-controls">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-check"></i> Success!</h5>
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header print-controls">
            <p class="mb-0">This page is optimized for printing.</p>
            <button onclick="printDocument('portrait');" class="btn btn-primary mt-2"><i class="fas fa-print"></i> Print (Portrait)</button>
            <button onclick="printDocument('landscape');" class="btn btn-info mt-2 ml-2"><i class="fas fa-print"></i> Print Landscape (Double Receipt)</button>
            @if(isset($feeDeposit))
                <a href="{{ route('school.fees.receipt.download', ['feeDeposit' => $feeDeposit->id, 'mode' => 'portrait']) }}" class="btn btn-success mt-2 ml-2">
                    <i class="fas fa-file-pdf"></i> Download PDF (Portrait)
                </a>
                <a href="{{ route('school.fees.receipt.download', ['feeDeposit' => $feeDeposit->id, 'mode' => 'landscape']) }}" class="btn btn-warning mt-2 ml-2">
                    <i class="fas fa-file-pdf"></i> Download PDF (Landscape)
                </a>
            @endif
        </div>
        <div class="card-body">
            <div class="document-container">
                {!! $documentHtml !!}
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    function printDocument(mode) {
        let styleId = 'dynamic-print-style';
        let styleSheet = document.getElementById(styleId);
        
        // Create style tag if it doesn't exist
        if (!styleSheet) {
            styleSheet = document.createElement('style');
            styleSheet.id = styleId;
            document.head.appendChild(styleSheet);
        }

        if (mode === 'landscape') {
            styleSheet.innerHTML = `
                @media print { 
                    @page { size: landscape; margin: 5mm; } 
                    .document-container { 
                        max-width: 100% !important; 
                        border: none !important; 
                        display: flex !important; 
                        flex-direction: row !important;
                        gap: 20px;
                        align-items: flex-start;
                    } 
                    .document-container > * {
                        flex: 1;
                        width: 48%; /* ensures they share horizontal space */
                        page-break-inside: avoid;
                    }
                }`;
        } else {
            styleSheet.innerHTML = `
                @media print { 
                    @page { size: portrait; margin: 10mm; } 
                    .document-container { 
                        display: block !important; 
                    } 
                    .document-container > * {
                        width: 100%;
                        margin-bottom: 20px;
                        page-break-inside: avoid;
                    }
                }`;
        }
        
        // Wait briefly for browser to apply the dynamic @media print CSS, then trigger print
        setTimeout(() => {
            window.print();
        }, 150);
    }
</script>
@stop
