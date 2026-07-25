{{-- Default fallback section view --}}
@if(config('app.debug'))
<div class="container py-5 text-center">
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        Landing page section view not found for type: <strong>{{ $section->section_type ?? 'Unknown' }}</strong>
    </div>
</div>
@endif
