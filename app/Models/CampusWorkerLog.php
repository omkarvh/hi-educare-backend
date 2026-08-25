<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per worker per day. `(campus_worker_id, log_date)` is unique, which is also the
 * duplicate-scan guard: the second scan of a day fills `out_at` rather than opening a new
 * row.
 *
 * Not Auditable — these rows are the record itself and are written once by the gate, not
 * edited.
 *
 * Must never declare booted() — BelongsToSchool owns it.
 */
class CampusWorkerLog extends Model
{
    use HasFactory;
    use BelongsToSchool;

    public const SOURCE_GATE = 'gate_terminal';
    public const SOURCE_STAFF_APP = 'staff_app';
    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'school_id',
        'campus_worker_id',
        'log_date',
        'in_at',
        'out_at',
        'in_by_user_id',
        'out_by_user_id',
        'gate_name',
        'source',
    ];

    protected $casts = [
        'log_date' => 'date',
        'in_at' => 'datetime',
        'out_at' => 'datetime',
    ];

    public function worker()
    {
        return $this->belongsTo(CampusWorker::class, 'campus_worker_id');
    }

    public function inBy()
    {
        return $this->belongsTo(User::class, 'in_by_user_id');
    }

    public function outBy()
    {
        return $this->belongsTo(User::class, 'out_by_user_id');
    }

    /** Still on campus: scanned in, not yet scanned out. */
    public function scopeOnCampus(Builder $query): Builder
    {
        return $query->whereNotNull('in_at')->whereNull('out_at');
    }

    public function scopeForDate(Builder $query, $date = null): Builder
    {
        return $query->whereDate('log_date', $date ?: now()->toDateString());
    }

    public function isOnCampus(): bool
    {
        return $this->in_at !== null && $this->out_at === null;
    }

    /** Minutes on site, for the log the school hands the agency. */
    public function minutesOnSite(): ?int
    {
        if (! $this->in_at || ! $this->out_at) {
            return null;
        }

        return (int) abs($this->in_at->diffInMinutes($this->out_at));
    }
}
