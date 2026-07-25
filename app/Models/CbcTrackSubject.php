<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbcTrackSubject extends Model
{
    protected $fillable = ['cbc_track_id', 'subject_id', 'is_compulsory'];

    protected $casts = [
        'is_compulsory' => 'boolean',
    ];

    public function track(): BelongsTo
    {
        return $this->belongsTo(CbcTrack::class, 'cbc_track_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
