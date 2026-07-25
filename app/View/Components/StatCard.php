<?php

namespace App\View\Components;

use Illuminate\View\Component;

class StatCard extends Component
{
    public $color;
    public $icon;
    public $title;
    public $value;
    public $url;
    public $borderColorClass;

    /**
     * Create a new component instance.
     *
     * @param string $color The theme color (e.g., 'cyan', 'green', 'blue', 'yellow')
     * @param string $icon The Font Awesome icon class (e.g., 'fas fa-user-graduate')
     * @param string $title The text label for the stat
     * @param string $value The main value or number to display
     * @param string $url The link for the card
     */
    public function __construct($color, $icon, $title, $value, $url = '#')
    {
        $this->color = $color;
        $this->icon = $icon;
        $this->title = $title;
        $this->value = $value;
        $this->url = $url;
        $this->borderColorClass = $this->mapColorToBorderClass($color);
    }

    /**
     * Maps a simple color name to a Tailwind CSS border color class.
     */
    private function mapColorToBorderClass(string $color): string
    {
        return match ($color) {
            'green' => 'border-green-500',
            'blue' => 'border-blue-500',
            'yellow' => 'border-yellow-400',
            'red' => 'border-red-500',
            'purple' => 'border-purple-500',
            'teal' => 'border-teal-500',
            'gray' => 'border-gray-500',
            default => 'border-cyan-500', // Default color
        };
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.stat-card');
    }
}