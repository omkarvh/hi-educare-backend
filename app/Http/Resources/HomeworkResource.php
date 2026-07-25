<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str; // <<< ADD THIS IMPORT

class HomeworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $studentId = $request->input('student_id');
        $submission = null;

        if ($studentId) {
            $submission = $this->submissions()->where('student_id', $studentId)->first();
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'subject' => $this->subject->name,
            'teacher' => $this->staff->user->name,
            'description_html' => $this->description, // Full HTML description
            'description_preview' => Str::limit(strip_tags($this->description), 100, '...'), // Plain-text preview
            'due_date' => $this->due_date->format('d M, Y'),
            'file_url' => $this->file_path ? \App\Support\Media::url($this->file_path) : null,
            'submission' => $submission ? [
                'submitted_at' => $submission->submitted_at->format('d M, Y h:i A'),
                'file_url' => $submission->file_path,
                'status' => $submission->marks !== null ? 'Evaluated' : 'Submitted',
                'marks' => $submission->marks,
                'remarks' => $submission->remarks,
            ] : null,
        ];
    }
}