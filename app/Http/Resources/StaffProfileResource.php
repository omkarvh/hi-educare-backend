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
            // `assignedSection` (singular) is not a relation on Staff, so this
            // silently read null and always rendered "N/A". Show the posts the
            // staff member actually holds: sections they are in-charge of, plus
            // classes they coordinate.
            'class_teacher_for' => $this->supervisedLabel(),
            'subjects_taught' => $this->subjects->unique('name')->pluck('name'),
        ];
    }

    /** "Class I - A, Class II - B", or the coordinated class names, else N/A. */
    private function supervisedLabel(): string
    {
        $labels = \App\Models\Section::with('schoolClass')
            ->where('coordinator_id', $this->id)
            ->get()
            ->map(fn ($section) => trim(($section->schoolClass->name ?? '') . ' - ' . $section->name, ' -'))
            ->all();

        $coordinated = \App\Models\SchoolClass::where('coordinator_id', $this->id)
            ->pluck('name')
            ->all();

        $all = array_values(array_unique(array_filter(array_merge($labels, $coordinated))));

        return $all ? implode(', ', $all) : 'N/A';
    }
}