@php
    /** Raw HTML block (power-user escape hatch). Admin-entered content is output
        as a plain string — NEVER Blade/PHP-compiled (cross-tenant RCE guard). */
    $html = data_get($content, 'body', '');
@endphp
<section class="sw-section swcustom">
    <div class="sw-container">
        {!! $html !!}
    </div>
</section>
