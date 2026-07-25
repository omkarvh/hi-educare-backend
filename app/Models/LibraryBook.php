<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'book_category_id',
        'class_id',
        'title',
        'author',
        'publisher',
        'isbn',
        'description',
        'publication_year',
        'edition',
        'language',
        'page_count',
        'cover_image_url',
        'ebook_url',
        'book_type',
        'subject',
        'barcode',
        'quantity',
        'available_quantity',
        'rack_number',
        'cover_image',
    ];

    protected $casts = [
        'publication_year' => 'integer',
        'page_count' => 'integer',
        'quantity' => 'integer',
        'available_quantity' => 'integer',
    ];

    // =========================================================================
    // ACCESSORS
    // =========================================================================

    /**
     * Priority: cover_image_url (Google Books) → cover_image (uploaded) → placeholder.
     */
    public function getCoverUrlAttribute(): string
    {
        // 1. Google Books API thumbnail
        if (!empty($this->cover_image_url)) {
            return $this->cover_image_url;
        }

        // 2. Manually uploaded cover
        if ($this->cover_image && file_exists(public_path('uploads/books/' . $this->cover_image))) {
            return asset('uploads/books/' . $this->cover_image);
        }

        // 3. Placeholder with title
        $initial = strtoupper(substr($this->title ?? 'B', 0, 1));
        return "https://ui-avatars.com/api/?name={$initial}&background=4E73DF&color=fff&size=200&bold=true&format=svg";
    }

    /**
     * Availability percentage.
     */
    public function getAvailabilityPercentAttribute(): int
    {
        if ($this->quantity <= 0) {
            return 0;
        }
        return (int) round(($this->available_quantity / $this->quantity) * 100);
    }

    /**
     * Is the book currently fully checked out?
     */
    public function getIsUnavailableAttribute(): bool
    {
        return $this->available_quantity <= 0;
    }

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'book_category_id');
    }

    /**
     * All issue records for this book.
     */
    public function issues(): HasMany
    {
        return $this->hasMany(LibraryIssue::class);
    }

    /**
     * Currently active (issued, not returned) issues.
     */
    public function activeIssues(): HasMany
    {
        return $this->hasMany(LibraryIssue::class)->where('status', 'issued');
    }

    /**
     * Overdue issues (issued + past due date).
     */
    public function overdueIssues(): HasMany
    {
        return $this->hasMany(LibraryIssue::class)
            ->where('status', 'issued')
            ->where('due_date', '<', today());
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LibraryBookRequest::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(LibraryBookRating::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
