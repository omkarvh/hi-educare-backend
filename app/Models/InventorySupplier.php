<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventorySupplier extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'contact_person',
        'phone',
        'email',
        'address',
        'gstin',
        'pan',
        'supplier_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get all stock additions from this supplier.
     */
    public function stockAdds()
    {
        return $this->hasMany(InventoryStockAdd::class, 'inventory_supplier_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
