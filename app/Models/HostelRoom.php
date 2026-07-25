<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostelRoom extends Model
{
    use HasFactory;

    // This model doesn't need the BelongsToSchool trait directly
    // because we will always access it through a Hostel which has the trait.
    
    protected $fillable = ['hostel_id', 'room_type_id', 'room_number', 'capacity'];

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function allocations()
    {
        return $this->hasMany(HostelAllocation::class);
    }
}