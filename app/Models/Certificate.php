<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Certificate extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['name', 'content', 'content_json', 'back_content', 'back_content_json', 'type', 'editor_type', 'card_width_mm', 'card_height_mm', 'school_id', 'thumbnail_path', 'ready_template_id'];

    public const EDITOR_TYPES = ['summernote', 'fabric'];

    protected $casts = [
        'card_width_mm' => 'float',
        'card_height_mm' => 'float',
    ];

    // Disable auditing for the 'content' field to improve performance and prevent DB bloat
    protected $auditExclude = [
        'content',
        'content_json',
        'back_content',
        'back_content_json',
        'thumbnail_path',
    ];

    /**
     * The source ReadyTemplate this certificate was created from (if any).
     */
    public function readyTemplate(): BelongsTo
    {
        return $this->belongsTo(ReadyTemplate::class);
    }

    /**
     * Get the effective thumbnail with inheritance info.
     *
     * Returns an array with 'url' and 'inherited' flag, or null if no thumbnail available.
     * Priority: own thumbnail_path > inherited from source ReadyTemplate > null (iframe fallback)
     *
     * @return array{url: string, inherited: bool}|null
     */
    public function getEffectiveThumbnailAttribute(): ?array
    {
        if ($this->thumbnail_path) {
            return ['url' => Storage::disk('public')->url($this->thumbnail_path), 'inherited' => false];
        }

        if ($this->readyTemplate?->thumbnail_path) {
            return ['url' => Storage::disk('public')->url($this->readyTemplate->thumbnail_path), 'inherited' => true];
        }

        return null;
    }
}
