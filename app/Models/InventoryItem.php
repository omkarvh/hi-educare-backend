<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class InventoryItem extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'inventory_item_category_id',
        'name',
        'sku',
        'item_type',
        'unit',
        'unit_price',
        'selling_price',
        'stock_quantity',
        'minimum_stock_level',
        'expiry_date',
        'location',
        'barcode',
        'image',
        'description',
        'is_active',
    ];

    protected $casts = [
        'unit_price'          => 'decimal:2',
        'selling_price'       => 'decimal:2',
        'stock_quantity'      => 'integer',
        'minimum_stock_level' => 'integer',
        'expiry_date'         => 'date',
        'is_active'           => 'boolean',
    ];

    protected $appends = ['is_low_stock', 'is_expired', 'image_url'];

    public function category()
    {
        return $this->belongsTo(InventoryItemCategory::class, 'inventory_item_category_id');
    }

    /**
     * Get all issue records for this item.
     */
    public function issues()
    {
        return $this->hasMany(InventoryItemIssue::class, 'inventory_item_id');
    }

    /**
     * Get all stock addition records for this item.
     */
    public function stockAdds()
    {
        return $this->hasMany(InventoryStockAdd::class, 'inventory_item_id');
    }

    /**
     * Get all manual stock adjustments for this item.
     */
    public function adjustments()
    {
        return $this->hasMany(InventoryStockAdjustment::class, 'inventory_item_id');
    }

    // --- Computed attributes -------------------------------------------------

    public function getIsLowStockAttribute(): bool
    {
        return $this->minimum_stock_level > 0
            && $this->stock_quantity <= $this->minimum_stock_level;
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date !== null
            && $this->expiry_date->isPast();
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** Total purchase value of the stock currently on hand. */
    public function getStockValueAttribute(): float
    {
        return (float) $this->stock_quantity * (float) ($this->unit_price ?? 0);
    }

    // --- Query scopes --------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock_quantity', '<=', 'minimum_stock_level')
            ->where('minimum_stock_level', '>', 0);
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', Carbon::today());
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', Carbon::today())
            ->whereDate('expiry_date', '<=', Carbon::today()->addDays($days));
    }
}
