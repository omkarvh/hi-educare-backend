{{-- Action buttons for the Devices tab, rendered into the shared module header. --}}
<button class="btn bm-btn-ghost" data-toggle="modal" data-target="#deviceSupportModal">
    <i class="fas fa-book mr-1"></i> Integration Guide
</button>
<a href="{{ route('school.biometric.playground') }}" class="btn bm-btn-ghost">
    <i class="fas fa-vial mr-1"></i> API Playground
</a>
@can('cctv.view')
<a href="{{ route('school.cctv.wall') }}" class="btn bm-btn-ghost">
    <i class="fas fa-video mr-1"></i> Camera Wall
</a>
@endcan
<a href="{{ route('school.biometric.devices.create') }}" class="btn bm-btn-primary">
    <i class="fas fa-plus mr-1"></i> Add Device
</a>
