<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssetAssignment extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'asset_id',
        'assignable_type',
        'assignable_id',
        'assignee_name',
        'assigned_by',
        'assigned_date',
        'expected_return_date',
        'returned_date',
        'received_back_by',
        'condition_on_assign',
        'condition_on_return',
        'status',
        'remarks',
    ];

    protected $casts = [
        'assigned_date'        => 'date',
        'expected_return_date' => 'date',
        'returned_date'        => 'date',
    ];

    protected $appends = ['assignable_type_label'];

    // --- Relationships -------------------------------------------------------

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignable()
    {
        return $this->morphTo();
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function receivedBackBy()
    {
        return $this->belongsTo(User::class, 'received_back_by');
    }

    // --- Computed -------------------------------------------------------------

    /** Human label for the holder type, e.g. "Staff", "Department". */
    public function getAssignableTypeLabelAttribute(): string
    {
        return class_basename((string) $this->assignable_type) === 'SchoolClass'
            ? 'Class / Room'
            : class_basename((string) $this->assignable_type);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'active'
            && $this->expected_return_date !== null
            && $this->expected_return_date->isPast();
    }

    // --- Scopes --------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
