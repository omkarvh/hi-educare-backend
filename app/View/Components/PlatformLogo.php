<?php

namespace App\View\Components;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use Illuminate\View\View;

class PlatformLogo extends Component
{
    public ?string $logoUrl = null;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        // Cache the logo path for an hour to improve performance
        $logoPath = Cache::remember('platform_logo_path', 3600, function () {
            return Setting::where('key', 'app_logo')->value('value');
        });

        if ($logoPath) {
            $this->logoUrl = \App\Support\Media::url($logoPath);
        }
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.platform-logo');
    }
}