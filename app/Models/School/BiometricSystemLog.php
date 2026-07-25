<?php

namespace App\Models\School;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiometricSystemLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'timestamp' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(\App\Models\School::class);
    }
}
