<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbcPathway extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'description'];

    public function tracks(): HasMany
    {
        return $this->hasMany(CbcTrack::class);
    }
}
