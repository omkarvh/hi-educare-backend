{{-- Footer style: MINIMAL — one slim row. Modern sites that keep it quiet. --}}
<footer class="sw-footer sw-footm">
    <div class="sw-container sw-footm-in">
        <div class="sw-footm-brand">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="">@endif
            <span class="sw-serif" style="color:#fff">{{ $school->name }}</span>
        </div>
        <nav class="sw-footm-nav">
            @foreach($nav as $item)
                <a href="{{ sw_url($item->target) }}">{{ $item->label }}</a>
            @endforeach
        </nav>
        @include('school-website.v2.layouts.footers._social')
    </div>
    <div class="sw-container sw-footer-bottom" style="margin-top:20px">
        <span>&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</span>
        <span>Powered by Projectworlds</span>
    </div>
</footer>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-footm{padding:36px 0 22px}
    .sw-footm-in{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:18px}
    .sw-footm-brand{display:flex;align-items:center;gap:12px}
    .sw-footm-brand img{height:36px}
    .sw-footm-nav{display:flex;flex-wrap:wrap;gap:8px 22px}
    .sw-footm-nav a{font-size:.88rem;font-weight:600}
    .sw-footm .sw-footer-social{margin-top:0}
</style>
