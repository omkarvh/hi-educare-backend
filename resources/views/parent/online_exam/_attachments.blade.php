{{-- Question attachments (image / audio / video / pdf). Expects $attachments. --}}
@foreach($attachments as $att)
    <div class="oe-attachment mb-2">
        @switch($att['kind'])
            @case('image')
                <img src="{{ $att['url'] }}" alt="{{ $att['caption'] ?? '' }}" class="img-fluid rounded" style="max-height:340px;">
                @break
            @case('audio')
                <audio controls preload="none" src="{{ $att['url'] }}" style="width:100%;"></audio>
                @break
            @case('video')
                <video controls preload="none" src="{{ $att['url'] }}" class="img-fluid rounded" style="max-height:340px;"></video>
                @break
            @default
                <a href="{{ $att['url'] }}" target="_blank" rel="noopener"><i class="fas fa-paperclip mr-1"></i>{{ $att['caption'] ?: 'Attachment' }}</a>
        @endswitch
        @if(!empty($att['caption']) && $att['kind'] === 'image')
            <div class="text-muted small mt-1">{{ $att['caption'] }}</div>
        @endif
    </div>
@endforeach
