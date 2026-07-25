<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

class AssetMaintenanceSchedule extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'asset_id',
        'title',
        'maintenance_type',
        'frequency',
        'interval_days',
        'next_due_date',
        'last_performed_date',
        'assigned_to',
        'vendor_id',
        'estimated_cost',
        'reminder_days_before',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'next_due_date'        => 'date',
        'last_performed_date'  => 'date',
        'interval_days'        => 'integer',
        'estimated_cost'       => 'decimal:2',
        'reminder_days_before' => 'integer',
        'is_active'            => 'boolean',
    ];

    protected $appends = ['is_due', 'is_overdue'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function vendor()
    {
        return $this->belongsTo(InventorySupplier::class, 'vendor_id');
    }

    public function maintenances()
    {
        return $this->hasMany(AssetMaintenance::class);
    }

    // --- Computed -------------------------------------------------------------

    public function getIsOverdueAttribute(): bool
    {
        return $this->is_active && $this->next_due_date !== null && $this->next_due_date->isPast();
    }

    /** Due within the reminder window (or already overdue). */
    public function getIsDueAttribute(): bool
    {
        if (! $this->is_active || $this->next_due_date === null) {
            return false;
        }

        return $this->next_due_date->lte(Carbon::today()->addDays((int) $this->reminder_days_before));
    }

    // --- Scopes --------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Active schedules due within their own reminder window or overdue. */
    public function scopeDueSoon($query)
    {
        return $query->where('is_active', true)
            ->whereRaw('next_due_date <= DATE_ADD(CURDATE(), INTERVAL reminder_days_before DAY)');
    }
}
