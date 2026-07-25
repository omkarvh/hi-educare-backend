@extends('adminlte::page')

@section('title', 'Provide Certificate Details')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-magic mr-2 text-primary"></i> Interactive Generation</h1>
        <a href="javascript:history.back()" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back</a>
    </div>
@stop

@push('css')
<style>
    .preview-container {
        position: relative;
        width: 100%;
        height: calc(100vh - 180px);
        min-height: 600px;
        background: #f4f6f9;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #dee2e6;
        box-shadow: inset 0 0 10px rgba(0,0,0,0.05);
    }
    #live-preview-frame {
        width: 100%;
        height: 100%;
        border: none;
        background: white;
        transition: opacity 0.3s ease;
    }
    .form-panel {
        height: calc(100vh - 180px);
        min-height: 600px;
        overflow-y: auto;
    }
    .input-highlight {
        border-left: 4px solid #007bff;
        padding-left: 10px;
        background: #f8f9fa;
        padding-top: 10px;
        padding-bottom: 5px;
        border-radius: 0 4px 4px 0;
        margin-bottom: 15px;
        transition: all 0.2s ease;
    }
    .input-highlight:focus-within {
        border-left-color: #28a745;
        background: #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .callout-modern {
        border-radius: 8px;
        border-left-width: 4px;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row">
        <!-- Form Column (Left side) -->
        <div class="col-md-4">
            <div class="card card-primary card-outline shadow-sm form-panel">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-keyboard text-primary mr-1"></i> Manual Data Entry
                    </h3>
                </div>
                
                <form action="{{ route('school.generate-document.interactive') }}" method="POST" id="interactive-form">
                    @csrf
                    
                    {{-- Pass the original request data --}}
                    @foreach($originalRequest as $key => $value)
                        @if($key !== '_token' && !is_array($value))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @elseif(is_array($value))
                            @foreach($value as $subKey => $subValue)
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                            @endforeach
                        @endif
                    @endforeach
                    
                    <div class="card-body">
                        <div class="callout callout-info callout-modern mb-4">
                            <h6 class="font-weight-bold mb-1 text-info"><i class="fas fa-user-graduate mr-1"></i> Student Info</h6>
                            <p class="mb-0">{{ $student->first_name }} {{ $student->last_name }} <span class="text-muted">({{ $student->admission_no }})</span></p>
                        </div>
                        
                        <p class="text-sm text-muted mb-4">
                            The template <strong>{{ $template->name }}</strong> requires ad-hoc data. Fill out the fields below and watch the live preview update instantly.
                        </p>

                        <div class="interactive-inputs-container">
                            @foreach($interactiveFields as $field)
                                <div class="form-group input-highlight">
                                    <label for="input_{{ Str::slug($field) }}" class="text-dark font-weight-600">
                                        {{ $field }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" 
                                           name="interactive_inputs[{{ $field }}]" 
                                           id="input_{{ Str::slug($field) }}" 
                                           class="form-control form-control-border interactive-field" 
                                           placeholder="Enter {{ strtolower($field) }}..." 
                                           data-placeholder="[input:{{ $field }}]"
                                           required>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="card-footer bg-white border-top-0 pt-0">
                        <button type="submit" class="btn btn-primary btn-block btn-lg shadow-sm">
                            <i class="fas fa-print mr-1"></i> Finalize & Generate
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Live Preview Column (Right side) -->
        <div class="col-md-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-eye text-success mr-1"></i> Live Preview
                    </h3>
                    <span class="badge badge-success"><i class="fas fa-sync fa-spin mr-1" id="sync-icon" style="display:none;"></i> Real-time</span>
                </div>
                <div class="card-body p-0">
                    <div class="preview-container">
                        <iframe id="live-preview-frame"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // We encode the HTML safely to avoid Javascript syntax errors
        const baseHtml = decodeURIComponent(escape(atob('{{ base64_encode($preFilledHtml) }}')));
        const iframe = document.getElementById('live-preview-frame');
        const inputs = document.querySelectorAll('.interactive-field');
        const syncIcon = document.getElementById('sync-icon');
        
        let updateTimeout;

        function updatePreview() {
            // Show sync icon
            syncIcon.style.display = 'inline-block';
            
            // Start with base HTML
            let finalHtml = baseHtml;
            
            // Replace each input placeholder with the actual value (or highlight if empty)
            inputs.forEach(input => {
                const placeholderTag = input.getAttribute('data-placeholder');
                const val = input.value.trim();
                
                // If empty, show a yellow highlighted placeholder so they know where it is
                const displayVal = val ? escapeHtml(val) : `<span style="background-color: #ffeb3b; color: #000; padding: 2px 4px; border-radius: 3px; font-weight: bold;">[${placeholderTag.replace('[input:', '').replace(']', '')}]</span>`;
                
                // Replace all occurrences (in case they used the same tag multiple times)
                finalHtml = finalHtml.split(placeholderTag).join(displayVal);
            });
            
            // Write to iframe
            const doc = iframe.contentDocument || iframe.contentWindow.document;
            doc.open();
            doc.write(finalHtml);
            doc.close();
            
            // Hide sync icon after a short delay
            setTimeout(() => {
                syncIcon.style.display = 'none';
            }, 300);
        }

        // Utility to escape HTML and prevent breaking the iframe structure if they type < or >
        function escapeHtml(unsafe) {
            return unsafe
                 .replace(/&/g, "&amp;")
                 .replace(/</g, "&lt;")
                 .replace(/>/g, "&gt;")
                 .replace(/"/g, "&quot;")
                 .replace(/'/g, "&#039;");
        }

        // Listen for input events with a small debounce to not freeze the browser if typing fast
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(updateTimeout);
                updateTimeout = setTimeout(updatePreview, 150);
            });
        });

        // Initial render
        updatePreview();
    });
</script>
@endpush
