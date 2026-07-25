<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class QpImport extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_qp_imports';

    protected $fillable = [
        'school_id',
        'filename',
        'total_rows',
        'imported_count',
        'failed_count',
        'error_log',
        'imported_by',
    ];

    protected $casts = [
        'total_rows'     => 'integer',
        'imported_count' => 'integer',
        'failed_count'   => 'integer',
        'error_log'      => 'array',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function hasErrors(): bool
    {
        return $this->failed_count > 0;
    }
}
