<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostelAllocation extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['school_id', 'hostel_room_id', 'student_id', 'allocated_at'];

    protected $casts = [
        'allocated_at' => 'date',
    ];

    public function hostelRoom()
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    /**
     * Alias for hostelRoom() — used by parent portal views.
     */
    public function room()
    {
        return $this->hostelRoom();
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
