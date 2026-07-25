@php
    $customHtml = $section->content['custom_html'] ?? '<div class="text-center py-5"><h3>Custom HTML Section</h3><p class="text-muted">Edit this section to add your own custom HTML content.</p></div>';
    
    // Background style setup
    $bgStyles = [];
    if (!empty($section->background_image)) {
        $bgStyles[] = 'background-image: url(' . \App\Support\Media::url($section->background_image) . ')';
        $bgStyles[] = 'background-size: cover';
        $bgStyles[] = 'background-position: center';
        $bgStyles[] = 'background-repeat: no-repeat';
    }
    if (!empty($section->background_color)) {
        $bgStyles[] = 'background-color: ' . $section->background_color;
    }
    
    $styleString = count($bgStyles) > 0 ? implode('; ', $bgStyles) . ';' : '';
    $containerType = $section->content['container_type'] ?? 'container';
    $paddingY = $section->content['padding_y'] ?? 'py-5';
@endphp

<section class="section {{ $paddingY }}" @if($styleString) style="{{ $styleString }}" @endif>
    @if($containerType !== 'full_width')
        <div class="{{ $containerType }}">
    @endif

    {!! $customHtml !!}

    @if($containerType !== 'full_width')
        </div>
    @endif
</section>
