<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Models;

use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AppsExportLog extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_export_logs';

    protected $fillable = [
        'school_id',
        'user_id',
        'source_key',
        'format',
        'row_count',
        'column_count',
        'columns_json',
        'filters_json',
        'contains_sensitive',
    ];

    protected $casts = [
        'columns_json'       => 'array',
        'filters_json'       => 'array',
        'contains_sensitive' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
