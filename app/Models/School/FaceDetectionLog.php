<?php

namespace App\Models\School;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaceDetectionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'biometric_device_id',
        'detected_user_id',
        'detected_name',
        'detection_type',
        'confidence',
        'is_live',
        'snapshot_path',
        'detected_at',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
        'confidence' => 'float',
        'is_live' => 'boolean',
    ];

    public function device(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }

    public function school(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\School::class);
    }
}
