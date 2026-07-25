<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationType extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function schoolSettings()
    {
        return $this->hasMany(SchoolNotificationSetting::class);
    }

    /**
     * Get icon for a notification type by name (technical key)
     */
    public static function getIcon(string $name): string
    {
        return static::where('name', $name)->first()?->icon ?? 'fas fa-info-circle';
    }
}
