<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admission_no' => $this->admission_no,
            'roll_no' => $this->roll_no,
            'full_name' => $this->full_name,
            'date_of_birth' => optional($this->date_of_birth)->format('Y-m-d'),
            'photo_url' => $this->photo ? \App\Support\Media::url($this->photo) : null,
            'class' => $this->whenLoaded('currentSession', $this->currentSession?->schoolClass?->name),
            'section' => $this->whenLoaded('currentSession', $this->currentSession?->section?->name),
            
            // ✅ THE FIX: Conditionally include the loaded attendance data.
            // This adds the 'attendances' key to the JSON only when it has been loaded by the controller.
            'attendances' => $this->whenLoaded('attendances'),
        ];
    }
}