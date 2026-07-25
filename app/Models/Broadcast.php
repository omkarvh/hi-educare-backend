<?php

namespace App\Models;

use App\Traits\BelongsToSchool; // <-- 1. Import the trait
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Broadcast extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool; // <-- 2. Use the trait
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];
    protected $casts = [
        'recipient_details' => 'array',
        'channels' => 'array',
    ];

    /**
     * Relationship to BroadcastLog entries.
     */
    public function logs()
    {
        return $this->hasMany(BroadcastLog::class);
    }

    /**
     * Relationship to get the User who sent the broadcast.
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
