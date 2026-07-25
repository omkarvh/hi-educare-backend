<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetAuditLine extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'asset_audit_id',
        'asset_id',
        'expected_location',
        'expected_holder',
        'result',
        'found_location',
        'verified_by',
        'verified_at',
        'remark',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function audit()
    {
        return $this->belongsTo(AssetAudit::class, 'asset_audit_id');
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
