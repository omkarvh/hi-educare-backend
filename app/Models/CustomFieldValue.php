<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomFieldValue extends Model
{
    use HasFactory;

    /** record_type values — record_id alone is ambiguous, students and staff share the id space. */
    public const TYPE_STUDENT = 'student';
    public const TYPE_STAFF = 'staff';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'custom_field_id',
        'record_type', // 'student' | 'staff' — which table record_id points at
        'record_id',   // This is the student_id or staff_id
        'value',
    ];

    /**
     * Get the custom field that this value belongs to.
     */
    public function customField()
    {
        return $this->belongsTo(CustomField::class);
    }
}
