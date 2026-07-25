<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaMigrationRun extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_files' => 'int',
        'done_files' => 'int',
        'failed_files' => 'int',
        'total_bytes' => 'int',
        'done_bytes' => 'int',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(MediaMigrationItem::class, 'run_id');
    }

    public function progressPercent(): int
    {
        if ($this->total_files <= 0) {
            return 0;
        }

        return (int) floor((($this->done_files + $this->failed_files) / $this->total_files) * 100);
    }

    public function isFinishedCopying(): bool
    {
        // total_files == 0 (nothing to do) also counts as finished so an empty
        // migrate/reconcile run completes instead of hanging in "running".
        return ($this->done_files + $this->failed_files) >= $this->total_files;
    }
}
