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

    protected $fillable = ['name', 'content', 'content_json', 'back_content', 'back_content_json', 'type', 'category', 'is_exit_document', 'editor_type', 'card_width_mm', 'card_height_mm', 'school_id', 'thumbnail_path', 'ready_template_id'];

    public const EDITOR_TYPES = ['summernote', 'fabric'];

    /**
     * WHAT the template is, as opposed to `type` (WHO it is for). Only the two
     * card categories are user-selectable; the rest follow from `type`.
     *
     * The last four are Engagement & Creatives designs (Tier 1). They live in
     * this same table so they reuse the canvas designer, thumbnails and render
     * pipeline, but they are always saved with type='engagement' and are kept
     * OUT of the Certificates / ID-card lists via ENGAGEMENT_CATEGORIES below.
     */
    public const CATEGORIES = [
        'id_card', 'staff_id_card', 'certificate', 'marksheet', 'fee_receipt', 'admit_card',
        'birthday_card', 'festival_banner', 'story_card', 'popup_card',
    ];

    /**
     * Categories owned by the Engagement module. Excluded from every
     * certificate/ID-card query so a birthday card never surfaces in the
     * student document generator, and vice-versa.
     */
    public const ENGAGEMENT_CATEGORIES = ['birthday_card', 'festival_banner', 'story_card', 'popup_card'];

    protected $casts = [
        'card_width_mm' => 'float',
        'card_height_mm' => 'float',
        'is_exit_document' => 'boolean',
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
     * Student ID-card designs — what the ID Cards module prints from.
     */
    public function scopeStudentCards($query)
    {
        return $query->where('type', 'student')->where('category', 'id_card');
    }

    /**
     * Admit card designs — what the exam module prints from. The office print,
     * the parent portal and the parent app all resolve through here, so a school
     * edits its admit card in one place and every surface follows.
     */
    public function scopeAdmitCards($query)
    {
        return $query->where('category', 'admit_card');
    }

    /**
     * Student certificates (TC, bonafide, character…) — everything the student
     * document generator should offer now that cards have their own home.
     * Engagement designs are excluded even if one were mis-typed as 'student'.
     */
    public function scopeStudentCertificates($query)
    {
        return $query->where('type', 'student')
            ->whereNotIn('category', self::ENGAGEMENT_CATEGORIES)
            ->where(function ($q) {
                $q->where('category', '!=', 'id_card')->orWhereNull('category');
            });
    }

    /**
     * Templates a school has marked as a Transfer / Leaving Certificate.
     *
     * This is what lets the TC & Exit module recognise an exit document in the
     * archive. Without the flag a TC is indistinguishable from a bonafide, since
     * `type` only records who the template is for.
     */
    public function scopeExitDocuments($query)
    {
        return $query->where('is_exit_document', true);
    }

    /**
     * Engagement & Creatives designs (birthday cards, festival banners, …).
     * The Engagement module lists from here; certificate/ID-card pages must use
     * the opposite guard (whereNotIn category, ENGAGEMENT_CATEGORIES).
     */
    public function scopeEngagement($query)
    {
        return $query->whereIn('category', self::ENGAGEMENT_CATEGORIES);
    }

    /**
     * Everything that is NOT an engagement design — the certificate/ID-card
     * template library and document generator scope from here.
     */
    public function scopeExcludingEngagement($query)
    {
        return $query->whereNotIn('category', self::ENGAGEMENT_CATEGORIES);
    }

    /**
     * Best-effort classification for a template that has no explicit category:
     * the gallery design it came from wins, then the physical card size, then
     * the name. Called on save and by the backfill migration — never guessed in
     * two different places.
     *
     * NOTE: deliberately a plain static helper rather than a booted() hook —
     * declaring booted() on a BelongsToSchool model silently drops the tenant
     * scope.
     */
    public static function deriveCategory(?string $type, ?string $name, $widthMm, $heightMm, ?string $readyCategory = null): string
    {
        if (in_array($type, ['marksheet', 'fee_receipt', 'admit_card'], true)) {
            return $type;
        }

        if ($type === 'staff_id_card' || $readyCategory === 'staff_id_card') {
            return 'staff_id_card';
        }

        if ($readyCategory === 'id_card') {
            return 'id_card';
        }

        $w = (float) $widthMm;
        $h = (float) $heightMm;
        if ($w > 0 && $h > 0 && max($w, $h) <= 150 && min($w, $h) <= 110) {
            return 'id_card'; // CR80, A7 badge, A6 badge — anything hand-held
        }

        if ($name && preg_match('/\b(id[\s\-_]?card|i[\s\-]?card|identity|badge)\b/i', $name)) {
            return 'id_card';
        }

        return 'certificate';
    }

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
