<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RouteStop extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transport_route_id',
        'name',
        'latitude',
        'longitude',
        'stop_order',
        'fare',
        'pickup_time',
        'drop_time',
    ];

    protected $casts = [
        'fare' => 'decimal:2',
    ];

    /**
     * Get the route that this stop belongs to.
     */
    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    /**
     * Get the effective fare for this stop.
     * Falls back to route-level fare if stop fare is 0.
     */
    public function getEffectiveFareAttribute(): float
    {
        if ((float) $this->fare > 0) {
            return (float) $this->fare;
        }
        return (float) $this->route->fare;
    }

    /**
     * Check if any fee items reference this stop.
     */
    public function studentFeeItems()
    {
        return $this->hasMany(StudentFeeItem::class, 'route_stop_id');
    }
}