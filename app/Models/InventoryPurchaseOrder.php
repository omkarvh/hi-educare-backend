<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryPurchaseOrder extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'po_number',
        'inventory_supplier_id',
        'status',
        'order_date',
        'expected_delivery_date',
        'sub_total',
        'tax_amount',
        'total_amount',
        'terms',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'order_date'             => 'date',
        'expected_delivery_date' => 'date',
        'approved_at'            => 'datetime',
        'sub_total'              => 'decimal:2',
        'tax_amount'             => 'decimal:2',
        'total_amount'           => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(InventoryPurchaseOrderItem::class, 'inventory_purchase_order_id');
    }

    public function supplier()
    {
        return $this->belongsTo(InventorySupplier::class, 'inventory_supplier_id');
    }

    public function grns()
    {
        return $this->hasMany(InventoryGoodsReceivedNote::class, 'inventory_purchase_order_id');
    }

    public function payments()
    {
        return $this->hasMany(InventorySupplierPayment::class, 'inventory_purchase_order_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null
            && in_array($this->status, ['sent', 'partially_received', 'received'], true);
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    /** Can goods still be received against this PO? */
    public function isReceivable(): bool
    {
        return $this->isApproved() && $this->status !== 'received' && $this->status !== 'cancelled';
    }

    public function totalPaid(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /**
     * Recompute status from the received quantities of its line items.
     */
    public function refreshReceiptStatus(): void
    {
        if (in_array($this->status, ['draft', 'cancelled'], true)) {
            return;
        }

        $items = $this->items;
        $totalOrdered = $items->sum('quantity_ordered');
        $totalReceived = $items->sum('quantity_received');

        if ($totalReceived <= 0) {
            $this->status = 'sent';
        } elseif ($totalReceived >= $totalOrdered) {
            $this->status = 'received';
        } else {
            $this->status = 'partially_received';
        }

        $this->save();
    }
}
