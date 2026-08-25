{{-- Module stylesheet. Replaces the old _polish.blade.php inline <style> block:
     a real cacheable asset instead of the same CSS re-pushed on every request,
     and one place to change a compliance component. Include this at the top of
     every compliance view (after @section('content'), before _alerts). --}}
@push('css')
<link rel="stylesheet" href="{{ asset('css/compliance.css') }}?v={{ @filemtime(public_path('css/compliance.css')) ?: 1 }}">
@endpush
