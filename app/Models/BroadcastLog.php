<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class BroadcastLog extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    protected $casts = [
        'delivered_at' => 'datetime',
        'opened_at' => 'datetime',
    ];

    public function broadcast()
    {
        return $this->belongsTo(Broadcast::class);
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
