<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class GalleryAlbum extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'title',
        'description',
        'cover_image',
        'is_published',
        'sort_order',
        'created_by',
        'social_posted_to',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
        'sort_order'   => 'integer',
        'social_posted_to' => 'array',
    ];

    /**
     * Get all images in this album, ordered by sort_order.
     */
    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderBy('sort_order');
    }

    /**
     * Get the user who created this album.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the cover image URL.
     * Falls back to the first image in the album if no explicit cover is set.
     */
    public function getCoverUrlAttribute(): ?string
    {
        if ($this->cover_image) {
            return Storage::disk('public')->url($this->cover_image);
        }

        $firstImage = $this->images()->first();
        if ($firstImage) {
            return Storage::disk('public')->url($firstImage->file_path);
        }

        return null;
    }
}
