<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryStockAdd extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['school_id', 'inventory_item_id', 'inventory_supplier_id', 'quantity', 'date', 'cost', 'description'];

    protected $casts = [
        'date' => 'date',
        'cost' => 'decimal:2',
    ];

    /**
     * Get the inventory item this stock was added to.
     */
    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /**
     * Get the supplier for this stock addition.
     */
    public function supplier()
    {
        return $this->belongsTo(InventorySupplier::class, 'inventory_supplier_id');
    }
}