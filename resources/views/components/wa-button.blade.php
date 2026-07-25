{{--
    Manual "click-to-chat" WhatsApp button — no gateway required.
    Opens wa.me in a new tab with the message pre-typed; the staff member
    presses send themselves from whatever WhatsApp they're already signed
    into (Web / Desktop / phone).

    Usage:
        <x-wa-button :phone="$student->parent_phone" :message="$msg" />

    Renders disabled (not hidden) when the phone number is unusable, so the
    column stays aligned across rows instead of leaving a gap. Renders nothing
    at all when the school has switched the feature off in Notification
    Settings — a disabled button on every single row would just be noise once
    the whole feature is off.
--}}
@php
    $waSchool = $school ?? null;
@endphp
@if(\App\Support\WhatsApp::enabled($waSchool))
    @php
        $waUrl   = \App\Support\WhatsApp::link($phone ?? null, $message ?? null, $waSchool);
        $waLabel = $label ?? 'Send';
        $waSize  = $size ?? 'xs';
        // Empty size (a page supplying its own sizing via `class`) skips the
        // btn-{size} modifier instead of emitting a stray "btn-".
        $waClass = trim('btn ' . ($waSize !== '' ? 'btn-' . $waSize . ' ' : '') . 'tpl-btn-wa ' . ($class ?? ''));
    @endphp
    @if($waUrl)
        <a href="{{ $waUrl }}"
           target="_blank"
           rel="noopener"
           class="{{ $waClass }}"
           title="Send WhatsApp message">
            <i class="fab fa-whatsapp"></i> {{ $waLabel }}
        </a>
    @else
        <span class="{{ $waClass }} disabled"
              title="No WhatsApp number on file"
              aria-disabled="true">
            <i class="fab fa-whatsapp"></i> {{ $waLabel }}
        </span>
    @endif
@endif
