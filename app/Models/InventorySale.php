<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventorySale extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'invoice_number',
        'billing_mode',
        'vendor_id',
        'buyer_type',
        'buyer_id',
        'buyer_name',
        'total_amount',
        'discount_amount',
        'tax_amount',
        'net_amount',
        'payment_mode',
        'payment_reference',
        'status',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'total_amount'    => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'net_amount'      => 'decimal:2',
    ];

    /** Map of buyer types to their model classes (walk_in has no model). */
    public const BUYER_MODELS = [
        'staff'   => Staff::class,
        'student' => Student::class,
    ];

    protected $appends = ['buyer_label'];

    public function items()
    {
        return $this->hasMany(InventorySaleItem::class, 'inventory_sale_id');
    }

    public function vendor()
    {
        return $this->belongsTo(InventorySupplier::class, 'vendor_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Resolve the buyer model (student / staff), or null for walk-in. */
    public function buyer(): ?Model
    {
        $class = self::BUYER_MODELS[$this->buyer_type] ?? null;
        if (!$class || !$this->buyer_id) {
            return null;
        }

        return $class::find($this->buyer_id);
    }

    public function getBuyerLabelAttribute(): string
    {
        if ($this->buyer_type === 'walk_in') {
            return $this->buyer_name ?: 'Walk-in Customer';
        }

        $buyer = $this->buyer();
        if (!$buyer) {
            // Fall back to the snapshot taken at sale time.
            return $this->buyer_name ?: ('Deleted ' . ucfirst($this->buyer_type));
        }

        return match ($this->buyer_type) {
            'staff'   => $buyer->user?->name ?? ('Staff #' . $buyer->id),
            'student' => $buyer->full_name . ($buyer->admission_no ? ' (' . $buyer->admission_no . ')' : ''),
            default   => $this->buyer_name ?: (string) $this->buyer_id,
        };
    }

    public function isVendorOnBehalf(): bool
    {
        return $this->billing_mode === 'vendor_on_behalf';
    }
}
