<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryStockAdjustment extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'inventory_item_id',
        'quantity_change',
        'reason',
        'notes',
        'adjusted_by',
    ];

    protected $casts = [
        'quantity_change' => 'integer',
    ];

    public const REASONS = ['damaged', 'expired', 'lost', 'correction', 'opening_balance', 'other'];

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function adjustedBy()
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
