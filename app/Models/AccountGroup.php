<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountGroup extends Model
{
    use HasFactory, BelongsToSchool;

    /** Account natures and their normal (increasing) side. */
    public const DEBIT_NATURES  = ['asset', 'expense'];
    public const CREDIT_NATURES = ['liability', 'income', 'equity'];

    protected $fillable = [
        'school_id',
        'parent_id',
        'name',
        'nature',
        'is_system',
        'sort_order',
    ];

    protected $casts = [
        'is_system'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(AccountGroup::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(AccountGroup::class, 'parent_id')->orderBy('sort_order');
    }

    public function ledgerAccounts()
    {
        return $this->hasMany(LedgerAccount::class);
    }
}
