<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbcStrand extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'subject_id', 'name'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function subStrands(): HasMany
    {
        return $this->hasMany(CbcSubStrand::class);
    }
}
