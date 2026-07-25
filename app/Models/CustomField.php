<?php
namespace App\Models;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class CustomField extends Model {
    use HasFactory, BelongsToSchool;
    protected $fillable = ['school_id', 'name', 'type', 'options', 'belongs_to', 'is_required'];

    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
    ];
}