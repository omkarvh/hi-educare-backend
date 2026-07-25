<div>
    <a href="{{ route('home') }}">
        @if ($logoUrl)
            {{-- If a logo is uploaded in settings, display it --}}
            <img {{ $attributes->merge(['class' => 'max-h-16 max-w-full object-contain']) }} src="{{ $logoUrl }}" alt="Platform Logo">
        @else
            {{-- Fallback to a default SVG logo if none is set --}}
         <svg {{ $attributes->merge(['class' => 'max-h-16 max-w-full object-contain']) }} viewBox="0 0 280 120" xmlns="http://www.w3.org/2000/svg">
  <!-- Icon: Smart Globe -->
  <g transform="translate(50, 60)">
    <!-- Globe Lines -->
    <circle cx="0" cy="0" r="38" fill="none" stroke="#3b82f6" stroke-width="4"/>
    <path d="M -38,0 A 38,38 0 0 1 38,0" fill="none" stroke="#3b82f6" stroke-width="4"/>
    <path d="M -30,-23 A 45,20 0 0 1 30,-23" fill="none" stroke="#3b82f6" stroke-width="4"/>
    <path d="M -10,36.5 A 45,20 0 0 0 10,36.5" fill="none" stroke="#3b82f6" stroke-width="4"/>
    <!-- Graduation Cap -->
    <path d="M -35 -15 L 0 -30 L 35 -15 L 0 0 Z" fill="#3b82f6"/>
    <path d="M 0 -30 L 5 -40 L 15 -40 L 10 -30 Z" fill="#3b82f6"/>
  </g>
  <!-- Text -->
  <text x="115" y="60" font-family="Arial, sans-serif" font-size="28" font-weight="bold" fill="#1e293b">Projectworlds</text>
  <text x="115" y="85" font-family="Arial, sans-serif" font-size="16" fill="#64748b" letter-spacing="0.5">School ERP SaaS</text>
</svg>
        @endif
    </a>
</div>