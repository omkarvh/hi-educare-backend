<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str; // <<< ADD THIS IMPORT

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession')->findOrFail($studentId);

        if (!$student->currentSession) {
            return response()->json(['data' => []]);
        }

        $classId = $student->currentSession->school_class_id;

        // Only the child's current session's notices (published_at window).
        $notices = Notice::where('school_id', $student->school_id)
            ->when(optional($student->currentSession->academicSession)->dateWindow(), fn (Builder $q, $window) => $q->whereBetween('published_at', $window))
            ->where(fn (Builder $q) => $this->scopeForClass($q, $classId))
            ->latest('published_at')
            ->paginate(15);

        // Transform the paginated data
        $notices->getCollection()->transform(fn (Notice $notice) => $this->transform($notice));

        return $notices;
    }

    /**
     * The single active popup ("News Alert") notice for the child, if any.
     * Returns `{data: null}` when there is nothing to show.
     */
    public function popup(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession')->findOrFail($studentId);
        $classId = $student->currentSession?->school_class_id;

        $notice = Notice::where('school_id', $student->school_id)
            ->where('is_popup', true)
            ->where('published_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('popup_expires_at')->orWhere('popup_expires_at', '>=', now());
            })
            ->where(fn (Builder $q) => $this->scopeForClass($q, $classId))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")
            ->latest('published_at')
            ->first();

        return response()->json(['data' => $notice ? $this->transform($notice) : null]);
    }

    /**
     * Recipient targeting shared by the list + popup queries: notices addressed
     * to everyone/parents, or to this child's class.
     */
    private function scopeForClass(Builder $query, $classId): Builder
    {
        return $query->where(function ($q) use ($classId) {
            $q->whereIn('recipient_type', ['all', 'parents'])
              ->orWhere(function ($inner) use ($classId) {
                  $inner->where('recipient_type', 'class')
                        ->where('noticable_id', $classId);
              });
        });
    }

    private function transform(Notice $notice): array
    {
        return [
            'id' => $notice->id,
            'title' => $notice->title,
            'published_at' => $notice->published_at,
            'priority' => $notice->priority ?? 'normal',
            'is_popup' => (bool) $notice->is_popup,
            // Full HTML content for the detail view
            'content_html' => $notice->content,
            // A plain-text, truncated preview for the list view
            'content_preview' => Str::limit(strip_tags($notice->content), 100, '...'),
        ];
    }

    private function verifyStudentAccess(Request $request, $studentId)
    {
        $user = $request->user();

        $studentExists = Student::where('id', $studentId)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->where('school_id', $user->school_id)
            ->exists();

        if (!$studentExists && $user->user_type === 'student') {
            $studentExists = Student::where('id', $studentId)->where('user_id', $user->id)->exists();
        }

        return $studentExists;
    }
}
