<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryGoodsReceivedNote extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'grn_number',
        'inventory_purchase_order_id',
        'received_date',
        'remarks',
        'received_by',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(InventoryPurchaseOrder::class, 'inventory_purchase_order_id');
    }

    public function items()
    {
        return $this->hasMany(InventoryGrnItem::class, 'inventory_goods_received_note_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
