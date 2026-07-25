<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StaffProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'photo_url' => $this->photo ? \App\Support\Media::url($this->photo) : null,
            'designation' => $this->designation,
            'department' => $this->department,
            'phone' => $this->phone,
            'date_of_joining' => $this->date_of_joining->format('d M, Y'),
            'class_teacher_for' => $this->assignedSection 
                                    ? ($this->assignedSection->schoolClass->name . ' - ' . $this->assignedSection->name) 
                                    : 'N/A',
            'subjects_taught' => $this->subjects->unique('name')->pluck('name'),
        ];
    }
}