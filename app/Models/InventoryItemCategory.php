<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItemCategory extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'type', 'description', 'icon'];

    /**
     * Get the items belonging to this category.
     */
    public function items()
    {
        return $this->hasMany(InventoryItem::class, 'inventory_item_category_id');
    }
}
