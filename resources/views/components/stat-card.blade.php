{{-- This is the view for a single stat card --}}
<a href="{{ $url }}" class="block transition transform hover:-translate-y-1 hover:scale-105">
    <div class="p-4 bg-gray-800 rounded-lg shadow-lg border-t-4 {{ $borderColorClass }}">
        <div class="flex items-center">
            {{-- Icon --}}
            <div class="p-3 bg-gray-700 rounded-full">
                <i class="{{ $icon }} text-xl text-gray-300"></i>
            </div>
            {{-- Text Content --}}
            <div class="ml-4 flex-1">
                <p class="text-2xl font-bold text-white">{{ $value }}</p>
                <p class="text-sm font-medium text-gray-400 truncate">{{ $title }}</p>
            </div>
        </div>
    </div>
</a>