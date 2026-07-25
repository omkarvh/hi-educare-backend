<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DepartmentHead extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'department_heads';

    protected $fillable = [
        'school_id',
        'department',
        'head_staff_id',
    ];

    // Relationships
    public function head() { return $this->belongsTo(Staff::class, 'head_staff_id'); }
}
