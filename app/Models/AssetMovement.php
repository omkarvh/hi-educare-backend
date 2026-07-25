<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only lifecycle ledger row. Not Auditable — immutability IS the audit.
 */
class AssetMovement extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'asset_id',
        'movement_type',
        'from_location',
        'to_location',
        'from_label',
        'to_label',
        'reference_type',
        'reference_id',
        'moved_by',
        'moved_at',
        'remarks',
    ];

    protected $casts = [
        'moved_at' => 'datetime',
    ];

    /** Human label for the timeline UI. */
    public const TYPE_LABELS = [
        'registered'      => 'Registered',
        'assigned'        => 'Assigned',
        'returned'        => 'Returned',
        'transferred'     => 'Transferred',
        'location_change' => 'Location changed',
        'status_change'   => 'Status changed',
        'maintenance_out' => 'Sent for maintenance',
        'maintenance_in'  => 'Back from maintenance',
        'depreciation'    => 'Depreciation posted',
        'disposed'        => 'Disposed',
        'audit_verified'  => 'Audit verified',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function mover()
    {
        return $this->belongsTo(User::class, 'moved_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->movement_type] ?? ucfirst(str_replace('_', ' ', (string) $this->movement_type));
    }
}
