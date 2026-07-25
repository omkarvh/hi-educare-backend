<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HomeworkSubmission extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'homework_id',
        'student_id',
        'description',
        'file_path',
        'submitted_at',
        // --- ADD THESE NEW FIELDS ---
        'marks',
        'remarks',
        'evaluated_by',
        'evaluated_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'evaluated_at' => 'datetime', // <-- Add this
        'marks' => 'float', // Or 'decimal:2'
        
    ];

    public function homework() { return $this->belongsTo(Homework::class); }
    public function student() { return $this->belongsTo(Student::class); }

    // --- ADD THIS NEW RELATIONSHIP ---
    public function evaluatedBy()
    {
        return $this->belongsTo(Staff::class, 'evaluated_by');
    }

    /**
     * ✅ 2. ADD THIS ENTIRE ACCESSOR METHOD
     *
     * This automatically converts the stored relative file path into a full,
     * publicly accessible URL when the model is converted to an array or JSON.
     */
    /**
     * This accessor correctly creates the full public URL for the file.
     * DO NOT CHANGE THIS.
     */
    public function getFilePathAttribute($value)
    {
        return $value ? \App\Support\Media::url($value) : null;
    }

}