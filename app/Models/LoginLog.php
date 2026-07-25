<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    // BelongsToSchool applies SchoolScope so a Group/Branch admin's login
    // reports never expose sign-ins from schools outside their assignment.
    // Superadmin logins carry a null school_id and so stay invisible to them.
    use BelongsToSchool;

    protected $fillable = [
        'user_id',
        'school_id',
        'ip_address',
        'user_agent',
        'login_at',
    ];

    protected $casts = [
        'login_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
