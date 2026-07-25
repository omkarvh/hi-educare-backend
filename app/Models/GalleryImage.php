<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class GalleryImage extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'gallery_album_id',
        'file_path',
        'thumbnail_path',
        'caption',
        'file_size',
        'sort_order',
        'uploaded_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'file_size'   => 'integer',
        'sort_order'  => 'integer',
    ];

    /**
     * Get the album this image belongs to.
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    /**
     * Get the user who uploaded this image.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the full public URL for this image.
     */
    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    /**
     * Get the thumbnail URL, falling back to the full image.
     */
    public function getThumbUrlAttribute(): string
    {
        if ($this->thumbnail_path) {
            return Storage::disk('public')->url($this->thumbnail_path);
        }

        return $this->url;
    }
}
