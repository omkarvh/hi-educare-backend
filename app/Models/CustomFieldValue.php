<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomFieldValue extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'custom_field_id',
        'record_id', // This is the student_id or staff_id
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