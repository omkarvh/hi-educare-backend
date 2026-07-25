<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssetAudit extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'title',
        'scope',
        'asset_category_id',
        'location',
        'status',
        'conducted_by',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function lines()
    {
        return $this->hasMany(AssetAuditLine::class);
    }

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    public function conductedBy()
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    /** Counts by result, e.g. ['present'=>10,'missing'=>2]. */
    public function resultSummary(): array
    {
        return $this->lines()
            ->selectRaw('result, COUNT(*) as c')
            ->groupBy('result')
            ->pluck('c', 'result')
            ->all();
    }
}
