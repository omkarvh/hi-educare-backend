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
