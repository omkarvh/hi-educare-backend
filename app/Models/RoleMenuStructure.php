<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role;

class RoleMenuStructure extends Model
{
    protected $table = 'role_menu_structure';
    protected $fillable = ['role_id', 'master_menu_item_id', 'parent_id', 'order'];

    /**
     * Any change to the role menu structure invalidates every cached sidebar
     * payload (see App\Support\AdminMenuCache).
     */
    protected static function booted(): void
    {
        $bump = fn () => \App\Support\AdminMenuCache::bump();
        static::saved($bump);
        static::deleted($bump);
    }

    public function menuItem(): BelongsTo {
        return $this->belongsTo(MasterMenuItem::class, 'master_menu_item_id');
    }

    public function children(): HasMany {
        return $this->hasMany(RoleMenuStructure::class, 'parent_id', 'id')
                     ->orderBy('order');
    }

    /**
     * Get the master menu item that this entry belongs to.
     */
    public function masterMenuItem(): BelongsTo
    {
        return $this->belongsTo(MasterMenuItem::class, 'master_menu_item_id');
    }    
    /**
     * Get the role that this entry belongs to.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }    
}