<?php

namespace App\Models\School;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiometricLog extends Model
{
    use HasFactory;

    protected $guarded = []; // Allow all fields to be mass assigned

    protected $casts = [
         'timestamp' => 'datetime',
         'raw_data' => 'array',
         'is_processed' => 'boolean'
    ];

    public function device()
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }

    public function school()
    {
        return $this->belongsTo(\App\Models\School::class);
    }
}
