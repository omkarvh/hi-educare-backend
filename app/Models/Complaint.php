<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\BelongsToSchool;

class Complaint extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'complainant_name',
        'phone',
        'type',
        'description',
        'action_taken',
        'complaint_date',
        'assigned_to',
        'status',
    ];

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_to');
    }
}