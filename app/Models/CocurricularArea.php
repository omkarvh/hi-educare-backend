<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CocurricularArea extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
    ];

    /**
     * Classes this cocurricular area is assigned to.
     */
    public function schoolClasses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'cocurricular_area_class');
    }

    /**
     * Scope: areas assigned to a specific class OR areas with no class assignment (global/legacy).
     */
    public function scopeForClass(Builder $query, int $classId): Builder
    {
        return $query->where(function ($q) use ($classId) {
            $q->whereHas('schoolClasses', fn(Builder $sq) => $sq->where('school_classes.id', $classId))
                ->orWhereDoesntHave('schoolClasses');
        });
    }
}
