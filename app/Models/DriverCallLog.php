<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit of guardian phone numbers revealed to a driver.
 */
class DriverCallLog extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'transport_driver_id',
        'student_id',
        'vehicle_trip_id',
        'phone_masked',
        'called_at',
    ];

    protected $casts = [
        'called_at' => 'datetime',
    ];

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** 98765 43210 → 98765•••10. Enough to identify a call, not to place one. */
    public static function mask(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '' || strlen($digits) < 6) {
            return null;
        }

        return substr($digits, 0, 3) . str_repeat('•', max(0, strlen($digits) - 5)) . substr($digits, -2);
    }
}
