<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaMigrationItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'size' => 'int',
        'dest_size' => 'int',
        'attempts' => 'int',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(MediaMigrationRun::class, 'run_id');
    }
}
