<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only depreciation ledger row. Not Auditable — the ledger's
 * immutability (and the unique period key) is the audit guarantee.
 */
class AssetDepreciationEntry extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'asset_id',
        'period_start',
        'period_end',
        'financial_year',
        'method',
        'opening_book_value',
        'depreciation_amount',
        'accumulated_depreciation',
        'closing_book_value',
        'generated_by',
        'is_posted',
        'journal_entry_id',
        'notes',
    ];

    protected $casts = [
        'period_start'             => 'date',
        'period_end'               => 'date',
        'opening_book_value'       => 'decimal:2',
        'depreciation_amount'      => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'closing_book_value'       => 'decimal:2',
        'is_posted'                => 'boolean',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function scopeForFinancialYear($query, string $fy)
    {
        return $query->where('financial_year', $fy);
    }
}
