<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentHouse extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['school_id', 'name'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
