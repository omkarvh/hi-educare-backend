<?php

namespace App\Models;

use App\Support\Media;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A file attached to a question: image, audio, video or PDF.
 *
 * Modelling audio and video as ATTACHMENTS rather than question types is what
 * lets any type carry them — a listening-comprehension MCQ, a video-based short
 * answer, an image-based matching exercise. Two dedicated "audio question" and
 * "video question" types would each have been a dead end locked to one answer
 * shape.
 *
 * Files live on the private disk (`question_attachments` is registered in
 * config/media.php `private_prefixes`), so URLs are short-lived and signed — a
 * permanent public link to a listening clip is a leaked paper that keeps
 * working long after the exam window shuts.
 */
class QuestionAttachment extends Model
{
    use HasFactory, BelongsToSchool;

    public const KIND_IMAGE = 'image';
    public const KIND_AUDIO = 'audio';
    public const KIND_VIDEO = 'video';
    public const KIND_PDF = 'pdf';

    protected $fillable = [
        'school_id', 'question_bank_id', 'kind', 'path', 'original_name',
        'mime', 'size_bytes', 'caption', 'position',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'position'   => 'integer',
    ];

    /** The raw path must never be serialized — only the signed URL is useful. */
    protected $hidden = ['path'];

    protected $appends = ['url'];

    /**
     * NOTE: boot(), not booted() — BelongsToSchool installs SchoolScope in
     * booted() and defining it here would silently shadow it.
     */
    protected static function boot(): void
    {
        parent::boot();

        // Delete the file with the row. Without this, every edited question
        // leaves its old media behind and the bucket grows forever.
        static::deleting(function (self $attachment) {
            Media::delete($attachment->path);
        });
    }

    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    /** A short-lived signed URL. Never a permanent one — see the class docblock. */
    public function getUrlAttribute(): ?string
    {
        return Media::url($this->path);
    }

    /** @return array<int, string> */
    public static function kinds(): array
    {
        return [self::KIND_IMAGE, self::KIND_AUDIO, self::KIND_VIDEO, self::KIND_PDF];
    }

    /** Map a mime type onto one of our four kinds. */
    public static function kindForMime(?string $mime): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') => self::KIND_IMAGE,
            str_starts_with((string) $mime, 'audio/') => self::KIND_AUDIO,
            str_starts_with((string) $mime, 'video/') => self::KIND_VIDEO,
            default => self::KIND_PDF,
        };
    }
}
