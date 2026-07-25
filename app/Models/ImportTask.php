<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImportTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'type',
        'file_path',
        'status',
        'total_rows',
        'processed_rows',
        'success_count',
        'failed_count',
        'errors',
        'created_by',
    ];

    protected $casts = [
        'errors' => 'array',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
