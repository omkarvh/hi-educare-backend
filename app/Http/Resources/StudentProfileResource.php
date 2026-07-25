<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StudentProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Basic Info
            'id' => $this->id,
            'full_name' => $this->full_name,
            'admission_no' => $this->admission_no,
            'roll_no' => $this->roll_no,
            'photo_url' => $this->photo ? \App\Support\Media::url($this->photo) : null,
            'status' => $this->status,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->format('d M, Y'),
            'place_of_birth' => $this->place_of_birth ?? 'N/A',
            'nationality' => $this->nationality ?? 'N/A',
            'biometric_id' => $this->biometric_id ?? 'N/A',
            'pen_number' => $this->pen_number ?? 'N/A',
            'house' => $this->studentHouse?->name ?? 'N/A',

            // Academic Info
            'class' => $this->currentSession?->schoolClass?->name ?? 'N/A',
            'section' => $this->currentSession?->section?->name ?? 'N/A',
            'category' => $this->category?->name ?? 'N/A',
            'admission_date' => $this->admission_date?->format('d F, Y') ?? $this->created_at?->format('d F, Y'),

            // Contact Info
            'student_phone' => $this->student_phone ?? 'N/A',
            'student_email' => $this->student_email ?? 'N/A',
            'parent_email' => $this->parent_email ?? 'N/A',

            // Parent Info
            'father_name' => $this->father_name ?? 'N/A',
            'father_phone' => $this->father_phone ?? 'N/A',
            'father_occupation' => $this->father_occupation ?? 'N/A',
            'father_qualification' => $this->father_qualification ?? 'N/A',
            'father_annual_income' => $this->father_annual_income ?? 'N/A',
            'father_aadhaar' => $this->father_aadhaar ?? 'N/A',
            'father_photo_url' => $this->father_photo ? \App\Support\Media::url($this->father_photo) : null,

            'mother_name' => $this->mother_name ?? 'N/A',
            'mother_phone' => $this->mother_phone ?? 'N/A',
            'mother_occupation' => $this->mother_occupation ?? 'N/A',
            'mother_qualification' => $this->mother_qualification ?? 'N/A',
            'mother_aadhaar' => $this->mother_aadhaar ?? 'N/A',
            'mother_photo_url' => $this->mother_photo ? \App\Support\Media::url($this->mother_photo) : null,

            // Guardian Info
            'guardian_name' => $this->guardian_name ?? 'N/A',
            'guardian_phone' => $this->guardian_phone ?? 'N/A',
            'guardian_email' => $this->guardian_email ?? 'N/A',
            'guardian_relation' => $this->guardian_relation ?? 'N/A',
            'guardian_occupation' => $this->guardian_occupation ?? 'N/A',
            'guardian_address' => $this->guardian_address ?? 'N/A',

            // Supplemental Info
            'religion' => $this->religion ?? 'N/A',
            'caste' => $this->caste ?? 'N/A',
            'sub_caste' => $this->sub_caste ?? 'N/A',
            'blood_group' => $this->blood_group ?? 'N/A',
            'national_id_number' => $this->national_id_number ?? 'N/A',
            'current_address' => $this->current_address ?? 'N/A',
            'permanent_address' => $this->permanent_address ?? 'N/A',
            'mother_tongue' => $this->mother_tongue ?? 'N/A',
            'is_bpl' => $this->is_bpl ? 'Yes' : 'No',
            'is_rte' => $this->is_rte ? 'Yes' : 'No',

            // Health & Medical Details
            'height' => $this->height ?? 'N/A',
            'weight' => $this->weight ?? 'N/A',
            'medical_history' => $this->medical_history ?? 'N/A',

            // Bank Details
            'bank_name' => $this->bank_name ?? 'N/A',
            'bank_account_no' => $this->bank_account_no ?? 'N/A',
            'ifsc_code' => $this->ifsc_code ?? 'N/A',

            // Previous School Details
            'previous_school_details' => $this->previous_school_details ?? 'N/A',

            // Emergency Contact Info
            'emergency_contact_name' => $this->emergency_contact_name ?? 'N/A',
            'emergency_contact_phone' => $this->emergency_contact_phone ?? 'N/A',

            // Attendance & Fees Summaries
            'attendance_percentage' => $this->attendance_percentage,
            'fee_summary' => [
                'total_assigned' => (float) ($this->total_assigned_fees ?? 0),
                'total_paid' => (float) ($this->total_paid_fees ?? 0),
                'total_due' => (float) ($this->total_due_fees ?? 0),
                'currency_symbol' => $this->school->currency_symbol,
            ]
        ];
    }
}
