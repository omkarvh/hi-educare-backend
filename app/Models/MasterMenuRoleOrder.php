<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class MasterMenuRoleOrder extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'master_menu_role_order';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'role_id',
        'master_menu_item_id',
        'order',
    ];

    /**
     * Get the role associated with this order entry.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the menu item associated with this order entry.
     */
    public function menuItem()
    {
        return $this->belongsTo(MasterMenuItem::class, 'master_menu_item_id');
    }
}