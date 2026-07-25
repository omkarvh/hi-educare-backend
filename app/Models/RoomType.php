<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomType extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'fare', 'description'];

    protected $casts = [
        'fare' => 'decimal:2',
    ];

    /**
     * Get all rooms using this room type.
     */
    public function rooms()
    {
        return $this->hasMany(HostelRoom::class);
    }
}