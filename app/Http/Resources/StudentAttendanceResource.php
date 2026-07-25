<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentAttendanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Get the first (and only) attendance record for the student on the loaded date.
        $attendance = $this->attendances->first();

        return [
            'id' => $this->id,
            'full_name' => $this->full_name, // Uses the accessor
            'roll_no' => $this->roll_no,
            // This is the key part: it will be the status string or null.
            'status' => $attendance ? $attendance->status : null,
        ];
    }
}