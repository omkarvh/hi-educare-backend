<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Notifications\NewNoticeNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;

class NoticeController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    /**
     * Display a list of notices created by the school.
     */
    public function index(Request $request)
    {
        if (! $request->user()->can('communicate.notice.manage')) {
            abort(403, 'This action is unauthorized.');
        }

        $user = $request->user();
        $query = Notice::where('school_id', $user->school_id)
            ->when($this->currentSessionWindow(), fn ($q, $window) => $q->whereBetween('published_at', $window))
            ->with('noticable');

        // === RESTRICTION LOGIC FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherClassIds = $user->staff->getAllottedClassIds();

            $query->where(function ($q) use ($teacherClassIds) {
                $q->whereIn('recipient_type', ['all', 'parents'])
                    ->orWhere(function ($q2) use ($teacherClassIds) {
                        $q2->where('recipient_type', 'class')
                            ->whereIn('noticable_id', $teacherClassIds);
                    });
            });
        }
        // === END OF RESTRICTION LOGIC ===

        // === FILTERING & SORTING ===
        if ($request->filled('recipient_type') && $request->recipient_type !== 'all_types') {
            $query->where('recipient_type', $request->recipient_type);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $sort = $request->input('sort', 'desc');
        if ($sort === 'asc') {
            $query->oldest('published_at');
        } else {
            $query->latest('published_at');
        }
        // === END OF FILTERING & SORTING ===

        $notices = $query->paginate(20);

        return $notices;
    }

    /**
     * Store a new notice.
     */
    public function store(Request $request)
    {
        if (! $request->user()->can('communicate.notice.manage')) {
            abort(403, 'This action is unauthorized.');
        }

        $user = $request->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'published_at' => 'required|date',
            'recipient_type' => ['required', Rule::in(['all', 'parents', 'class'])],
            
            // SECURITY PATCH: Ensure class belongs to the user's school
            'noticable_id' => [
                'required_if:recipient_type,class',
                'nullable',
                'integer',
                Rule::exists('school_classes', 'id')->where('school_id', $user->school_id)
            ],
        ]);

        // === SECURITY VALIDATION FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            if ($validated['recipient_type'] !== 'class') {
                return response()->json(['message' => 'Teachers are only authorized to send notices to specific classes.'], 403);
            }

            $teacherClassIds = $user->staff->getAllottedClassIds();
            if (!$teacherClassIds->contains($validated['noticable_id'])) {
                return response()->json(['message' => 'You are not authorized to send a notice to this class.'], 403);
            }
        }
        // === END OF SECURITY VALIDATION ===

        $noticeData = [
            'school_id' => $user->school_id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'published_at' => $validated['published_at'],
            'recipient_type' => $validated['recipient_type'],
        ];

        if ($validated['recipient_type'] === 'class' && isset($validated['noticable_id'])) {
            $noticeData['noticable_type'] = SchoolClass::class;
            $noticeData['noticable_id'] = $validated['noticable_id'];
        }

        $notice = Notice::create($noticeData);

        // --- Notification Dispatch Logic ---
        try {
            $recipients = $this->getNoticeRecipients($notice, $validated['recipient_type'], $validated['noticable_id'] ?? null);
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new NewNoticeNotification($notice));
            }
        } catch (\Exception $e) {
            Log::error('API Notice notification failed: ' . $e->getMessage());
        }

        return response()->json(['message' => 'Notice published successfully.', 'data' => $notice], 201);
    }

    /**
     * Helper method to get the list of users to notify.
     */
    private function getNoticeRecipients($notice, $recipientType, $classId = null)
    {
        $query = User::where('school_id', $notice->school_id);

        switch ($recipientType) {
            case 'staff':
                return $query->whereIn('user_type', ['teacher', 'school_admin'])->get();
            case 'parents':
                return $query->whereIn('user_type', ['parent', 'student'])->whereHas('student')->get();
            case 'class':
                return $query->whereIn('user_type', ['parent', 'student'])
                    ->whereHas('student.sessions', fn($q) => $q->where('school_class_id', $classId))
                    ->get();
            case 'all':
            default:
                return $query->whereNotNull('school_id')->get();
        }
    }
}