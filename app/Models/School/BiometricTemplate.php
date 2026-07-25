<?php

namespace App\Models\School;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\School;

class BiometricTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'user_id',
        'finger_index',
        'template_data',
        'template_version'
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
