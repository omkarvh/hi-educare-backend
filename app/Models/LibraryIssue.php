<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LibraryIssue extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'library_book_id',
        'member_type',
        'member_id',
        'issue_date',
        'due_date',
        'return_date',
        'status',
        'fine_amount'
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
    ];

    public function member()
    {
        return $this->morphTo();
    }

    public function book()
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    /**
     * Alias for book to support reporting.
     */
    public function libraryBook()
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    /**
     * Check if this issue is overdue.
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'issued' && $this->due_date->isPast();
    }

    /**
     * Get overdue days count.
     */
    public function getOverdueDaysAttribute(): int
    {
        if (!$this->is_overdue) return 0;
        return $this->due_date->diffInDays(now());
    }
}
