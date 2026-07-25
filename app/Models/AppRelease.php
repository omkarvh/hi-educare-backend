<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One uploaded app binary (APK / Windows EXE). The active release per
 * (app_key, platform) is the one served by the panel download route.
 * App metadata (labels, store links, audience visibility) lives in
 * config/app_distribution.php + Setting appdist_* keys.
 */
class AppRelease extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'file_size' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFor(Builder $query, string $appKey, string $platform): Builder
    {
        return $query->where('app_key', $appKey)->where('platform', $platform);
    }

    /** The release currently served for an app/platform, or null. */
    public static function activeFor(string $appKey, string $platform): ?self
    {
        return static::query()->for($appKey, $platform)->active()->latest('id')->first();
    }

    /** Make this release the served one — deactivates all siblings first. */
    public function activate(): void
    {
        static::query()
            ->for($this->app_key, $this->platform)
            ->where('id', '!=', $this->getKey())
            ->update(['is_active' => false]);

        $this->forceFill(['is_active' => true])->save();
    }

    /** Human-readable size, e.g. "48.2 MB". */
    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / 1048576, 1) . ' MB';
    }
}
