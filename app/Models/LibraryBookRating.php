<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LibraryBookRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_book_id',
        'member_type',
        'member_id',
        'rating',
        'review',
    ];

    public function book()
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    public function member()
    {
        return $this->morphTo();
    }
}
