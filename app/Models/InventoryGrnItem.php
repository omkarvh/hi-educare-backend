<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryGrnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'inventory_goods_received_note_id',
        'inventory_item_id',
        'inventory_purchase_order_item_id',
        'item_name',
        'quantity_received',
        'quantity_rejected',
        'rejection_reason',
    ];

    protected $casts = [
        'quantity_received' => 'integer',
        'quantity_rejected' => 'integer',
    ];

    public function grn()
    {
        return $this->belongsTo(InventoryGoodsReceivedNote::class, 'inventory_goods_received_note_id');
    }

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(InventoryPurchaseOrderItem::class, 'inventory_purchase_order_item_id');
    }
}
