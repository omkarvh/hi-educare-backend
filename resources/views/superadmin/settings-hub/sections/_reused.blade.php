{{-- Wrapper that surfaces an EXISTING settings tab partial inside the command
     center with a consistent header. The included partial only needs $settings,
     which is passed down. Its own <form> posts to the real settings route and is
     saved via AJAX by the shell (fetch -> toast). --}}
<div class="pw-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-cog' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))
        <p>{{ $section['blurb'] }}</p>
    @endif
</div>

<div class="pw-hub-reused">
    @include($partial, ['settings' => $settings])
</div>
