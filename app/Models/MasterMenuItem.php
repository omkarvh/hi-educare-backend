<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterMenuItem extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'route', 'icon', 'module_key', 'is_header'];

    /**
     * Editing a master menu item (name/icon/route/module) invalidates every
     * cached sidebar payload (see App\Support\AdminMenuCache).
     */
    protected static function booted(): void
    {
        $bump = fn () => \App\Support\AdminMenuCache::bump();
        static::saved($bump);
        static::deleted($bump);
    }

    /**
     * Get the role-specific structures for this master menu item.
     */
    public function roleStructures(): HasMany
    {
        return $this->hasMany(RoleMenuStructure::class, 'master_menu_item_id');
    }
}
