<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AppsExportPreset extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_export_presets';

    protected $fillable = [
        'school_id',
        'user_id',
        'source_key',
        'name',
        'columns_json',
        'filters_json',
        'is_shared',
    ];

    protected $casts = [
        'columns_json' => 'array',
        'filters_json' => 'array',
        'is_shared'    => 'boolean',
    ];
}
