<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssetCategory extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'parent_id',
        'name',
        'code',
        'description',
        'default_depreciation_method',
        'default_useful_life_months',
        'default_salvage_value_pct',
        'default_depreciation_rate',
        'is_active',
    ];

    protected $casts = [
        'default_useful_life_months' => 'integer',
        'default_salvage_value_pct'  => 'decimal:2',
        'default_depreciation_rate'  => 'decimal:4',
        'is_active'                  => 'boolean',
    ];

    // --- Relationships -------------------------------------------------------

    public function assets()
    {
        return $this->hasMany(Asset::class, 'asset_category_id');
    }

    public function parent()
    {
        return $this->belongsTo(AssetCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(AssetCategory::class, 'parent_id');
    }

    // --- Scopes --------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
