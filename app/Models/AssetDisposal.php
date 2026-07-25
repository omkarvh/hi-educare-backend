<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssetDisposal extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    public const METHODS = [
        'sold'               => 'Sold',
        'scrapped'           => 'Scrapped',
        'donated'            => 'Donated',
        'written_off'        => 'Written Off',
        'lost'               => 'Lost',
        'returned_to_vendor' => 'Returned to Vendor',
        'traded_in'          => 'Traded In',
    ];

    protected $fillable = [
        'school_id',
        'asset_id',
        'disposal_method',
        'disposal_date',
        'reason',
        'realised_value',
        'book_value_at_disposal',
        'gain_loss',
        'recipient',
        'requested_by',
        'approved_by',
        'status',
        'document',
        'remarks',
    ];

    protected $casts = [
        'disposal_date'          => 'date',
        'realised_value'         => 'decimal:2',
        'book_value_at_disposal' => 'decimal:2',
        'gain_loss'              => 'decimal:2',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->disposal_method] ?? ucfirst(str_replace('_', ' ', (string) $this->disposal_method));
    }

    public function scopeLive($query)
    {
        return $query->whereIn('status', ['pending_approval', 'approved', 'completed']);
    }
}
