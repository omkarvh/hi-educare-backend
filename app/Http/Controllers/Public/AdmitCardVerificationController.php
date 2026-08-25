<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public admit card verification — what the QR on a printed card points at.
 *
 * An invigilator scans the card at the hall door and gets a page that either
 * confirms the candidate or says the card is not genuine. That is the whole
 * job; nothing here is a login and nothing here is editable.
 *
 * Reached only through a **signed** URL, so the link cannot be guessed or
 * enumerated and its student/exam pair cannot be tampered with — a materially
 * stronger guard than the fee-receipt verification page, which keys on a
 * sequential receipt number.
 *
 * Deliberately minimal disclosure: the details already printed on the card the
 * scanner is holding, and nothing more. No contact numbers, no address, no
 * fee or result data.
 */
class AdmitCardVerificationController extends Controller
{
    public function verify(Request $request, int $student, int $exam): View
    {
        // The signature middleware has already proved this URL was issued by us,
        // so the ids are trustworthy — but the records may since have been
        // deleted, and the page must say so rather than blow up.
        $studentRecord = Student::withoutGlobalScopes()
            ->with(['school', 'currentSession.schoolClass', 'currentSession.section'])
            ->find($student);

        $examRecord = Exam::withoutGlobalScopes()
            ->with('academicSession', 'admitCardSetting')
            ->find($exam);

        // Cross-tenant sanity: a signed URL for a student and an exam from two
        // different schools is not a valid card, whoever signed it.
        $valid = $studentRecord
            && $examRecord
            && $studentRecord->school_id === $examRecord->school_id;

        $hallTicketNo = null;
        if ($valid) {
            $prefix = (string) optional($examRecord->admitCardSetting)->hall_ticket_prefix;
            $hallTicketNo = $prefix . ($studentRecord->roll_no ?: $studentRecord->admission_no);
        }

        return view('public.verify-admit-card', [
            'valid'        => $valid,
            'student'      => $valid ? $studentRecord : null,
            'exam'         => $valid ? $examRecord : null,
            'hallTicketNo' => $hallTicketNo,
        ]);
    }
}
