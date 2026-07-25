<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ReadyTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'content', 'content_json', 'category', 'thumbnail_path', 'card_width_mm', 'card_height_mm'];

    protected $casts = [
        'card_width_mm' => 'float',
        'card_height_mm' => 'float',
    ];

    /**
     * Canvas Designer gallery entries carry fabric JSON and open in the
     * full-screen designer instead of Summernote.
     */
    public function getIsCanvasDesignAttribute(): bool
    {
        return !empty($this->content_json);
    }

    /**
     * Get the public URL for the thumbnail image.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->thumbnail_path) {
            return Storage::disk('public')->url($this->thumbnail_path);
        }

        return null;
    }
}