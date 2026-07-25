<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookCategory extends Model
{
    use HasFactory, BelongsToSchool;
    
    protected $fillable = ['school_id', 'name'];

    /**
     * Books in this category.
     */
    public function books()
    {
        return $this->hasMany(LibraryBook::class, 'book_category_id');
    }
}