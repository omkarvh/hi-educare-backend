<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // <-- Use Authenticatable

class Login extends Authenticatable // <-- Extend Authenticatable
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'username',
        'password',
        'loginable_id',
        'loginable_type',
    ];

    protected $hidden = [
        'password',
    ];

    public function loginable()
    {
        return $this->morphTo();
    }
}
