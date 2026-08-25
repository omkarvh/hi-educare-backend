@php
    $map = [
        'Queued' => 'is-queued',
        'Confirmed' => 'is-confirmed',
        'Failed' => 'is-failed',
        'On device' => 'is-device',
    ];
@endphp
<span class="bm-badge {{ $map[$status] ?? 'is-device' }}">{{ $status }}</span>
