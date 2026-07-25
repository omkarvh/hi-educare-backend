<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class Asset extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    /** Statuses from which an asset can no longer be allocated/edited operationally. */
    public const TERMINAL_STATUSES = ['disposed', 'retired', 'lost'];

    protected $fillable = [
        'school_id',
        'asset_category_id',
        'asset_tag',
        'name',
        'description',
        'brand',
        'model_number',
        'serial_number',
        'quantity',
        'status',
        'condition',
        'location',
        'supplier_id',
        'purchase_date',
        'purchase_cost',
        'invoice_number',
        'funding_source',
        'depreciation_method',
        'depreciation_start_date',
        'useful_life_months',
        'salvage_value',
        'depreciation_rate',
        'opening_book_value',
        'accumulated_depreciation',
        'current_book_value',
        'last_depreciated_on',
        'warranty_provider',
        'warranty_expiry_date',
        'warranty_document',
        'is_insured',
        'insurance_provider',
        'insurance_policy_number',
        'insurance_expiry_date',
        'image',
        'purchase_document',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'quantity'                 => 'integer',
        'purchase_date'            => 'date',
        'purchase_cost'            => 'decimal:2',
        'depreciation_start_date'  => 'date',
        'useful_life_months'       => 'integer',
        'salvage_value'            => 'decimal:2',
        'depreciation_rate'        => 'decimal:4',
        'opening_book_value'       => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'current_book_value'       => 'decimal:2',
        'last_depreciated_on'      => 'date',
        'warranty_expiry_date'     => 'date',
        'is_insured'               => 'boolean',
        'insurance_expiry_date'    => 'date',
    ];

    protected $appends = ['image_url', 'status_label', 'condition_label', 'is_warranty_expiring', 'is_locked'];

    // --- Relationships -------------------------------------------------------

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    public function supplier()
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements()
    {
        return $this->hasMany(AssetMovement::class)->latest('moved_at');
    }

    public function assignments()
    {
        return $this->hasMany(AssetAssignment::class)->latest('assigned_date');
    }

    /** The current active custody record, if any. */
    public function currentAssignment()
    {
        return $this->hasOne(AssetAssignment::class)->where('status', 'active')->latestOfMany();
    }

    public function depreciationEntries()
    {
        return $this->hasMany(AssetDepreciationEntry::class)->orderBy('period_end');
    }

    public function maintenanceSchedules()
    {
        return $this->hasMany(AssetMaintenanceSchedule::class);
    }

    public function maintenances()
    {
        return $this->hasMany(AssetMaintenance::class)->latest('reported_date');
    }

    public function disposals()
    {
        return $this->hasMany(AssetDisposal::class)->latest('id');
    }

    /** The current non-rejected disposal request, if any. */
    public function activeDisposal()
    {
        return $this->hasOne(AssetDisposal::class)->whereIn('status', ['pending_approval', 'approved', 'completed'])->latestOfMany();
    }

    // --- Computed attributes -------------------------------------------------

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function getStatusLabelAttribute(): string
    {
        return config('asset.statuses.' . $this->status, ucfirst(str_replace('_', ' ', (string) $this->status)));
    }

    public function getConditionLabelAttribute(): string
    {
        return config('asset.conditions.' . $this->condition, ucfirst((string) $this->condition));
    }

    public function getIsWarrantyExpiringAttribute(): bool
    {
        if (! $this->warranty_expiry_date) {
            return false;
        }
        $window = (int) config('asset.warranty_window_days', 30);

        return $this->warranty_expiry_date->isFuture()
            && $this->warranty_expiry_date->lte(Carbon::today()->addDays($window));
    }

    /** A disposed/retired/lost asset is read-only (locked) for operational changes. */
    public function getIsLockedAttribute(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    /** Book value falls back to cost when depreciation has not yet run. */
    public function getBookValueAttribute(): float
    {
        return (float) ($this->current_book_value ?? $this->purchase_cost ?? 0);
    }

    // --- Scopes --------------------------------------------------------------

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', self::TERMINAL_STATUSES);
    }

    public function scopeDepreciable($query)
    {
        return $query->where('depreciation_method', '!=', 'none')
            ->whereNotIn('status', ['disposed']);
    }

    public function scopeWarrantyExpiringSoon($query, ?int $days = null)
    {
        $days ??= (int) config('asset.warranty_window_days', 30);

        return $query->whereNotNull('warranty_expiry_date')
            ->whereDate('warranty_expiry_date', '>=', Carbon::today())
            ->whereDate('warranty_expiry_date', '<=', Carbon::today()->addDays($days));
    }
}
