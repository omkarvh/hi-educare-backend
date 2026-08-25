<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Student;
use Illuminate\Support\Facades\Storage;

/**
 * The student half of the placeholder map, shared by the certificate generator
 * and the ID Cards module so both print identical data from the same design.
 */
trait BuildsStudentCardPlaceholders
{
    /**
     * Standard placeholder data for a student, including the embedded photo.
     */
    protected function studentPlaceholders(Student $student): array
    {
        $placeholders = $student->getPlaceholderData();

        if ($student->photo && Storage::disk('public')->exists($student->photo)) {
            $imageData = Storage::disk('public')->get($student->photo);
            $imageMime = Storage::disk('public')->mimeType($student->photo);
            $placeholders['[student_photo_url]'] = 'data:' . $imageMime . ';base64,' . base64_encode($imageData);
        } else {
            $placeholders['[student_photo_url]'] = '';
        }

        return $placeholders;
    }
}
