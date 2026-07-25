<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssetMaintenance extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'asset_id',
        'asset_maintenance_schedule_id',
        'maintenance_type',
        'status',
        'reported_date',
        'scheduled_date',
        'completed_date',
        'performed_by',
        'vendor_id',
        'external_provider',
        'problem_description',
        'action_taken',
        'cost',
        'document',
        'remarks',
    ];

    protected $casts = [
        'reported_date'  => 'date',
        'scheduled_date' => 'date',
        'completed_date' => 'date',
        'cost'           => 'decimal:2',
    ];

    public const OPEN_STATUSES = ['scheduled', 'in_progress'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function schedule()
    {
        return $this->belongsTo(AssetMaintenanceSchedule::class, 'asset_maintenance_schedule_id');
    }

    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function vendor()
    {
        return $this->belongsTo(InventorySupplier::class, 'vendor_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }
}
