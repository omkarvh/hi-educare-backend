{{--
    Docs card for a `mode => 'link'` section. Describes the feature and opens the
    existing full-page workspace in a new tab. $section comes from config/settings_hub.php.
--}}
<div class="pw-hub-linkcard">
    <div class="pw-hub-linkcard-ico"><i class="{{ $section['icon'] ?? 'fas fa-cog' }}"></i></div>
    <h2>{{ $section['label'] }}</h2>

    @if(!empty($section['blurb']))
        <p>{{ $section['blurb'] }}</p>
    @endif

    @if(!empty($section['bullets']))
        <ul class="pw-hub-linkcard-bullets">
            @foreach($section['bullets'] as $bullet)
                <li>{{ $bullet }}</li>
            @endforeach
        </ul>
    @endif

    @if(!empty($section['open_route']) && \Illuminate\Support\Facades\Route::has($section['open_route']))
        <a href="{{ route($section['open_route']) }}" target="_blank" rel="noopener" class="pw-hub-linkcard-open">
            <i class="fas fa-external-link-alt"></i> Open {{ $section['label'] }}
        </a>
        <small class="pw-hub-linkcard-note">Opens the full workspace in a new tab.</small>
    @endif
</div>
