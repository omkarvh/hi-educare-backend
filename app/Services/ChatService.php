<?php

namespace App\Services;

use App\Jobs\SendChatMessagePush;
use App\Models\ChatMessage;
use App\Models\ChatMessageReport;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\School;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Student–Teacher Chat core (see docs/student-teacher-chat-module-plan.md).
 *
 * MySQL is the single source of truth; FCM is only the free "wake up" signal.
 * All reachability rules live here: a student/parent can only reach teachers
 * attached to the student's current section — subject teachers via
 * section_subject_staff, plus its section in-charge and class coordinator — and a
 * teacher can only reach students on the roster of their assigned sections.
 */
class ChatService
{
    public const UNSEND_WINDOW_MINUTES = 15;

    // =========================================================================
    // Config / role resolution
    // =========================================================================

    /**
     * What the calling user is allowed to do. The apps call this once to decide
     * whether to show the chat entry point at all, so it must never 403.
     */
    public function configFor(User $user): array
    {
        $school = $user->school;
        $role = $this->roleFor($user);

        $moduleOk = $school ? $this->moduleAvailable($school) : false;
        $masterOn = $moduleOk && (bool) $school->chat_enabled;

        return [
            'enabled' => $masterOn && $role !== null,
            'role' => $role,
            'teacher_student_enabled' => $masterOn && (bool) $school->chat_teacher_student_enabled,
            'teacher_parent_enabled' => $masterOn && (bool) $school->chat_teacher_parent_enabled,
            'unsend_window_minutes' => self::UNSEND_WINDOW_MINUTES,
        ];
    }

    /** teacher | student | parent | null (role has no seat in chat v1). */
    public function roleFor(User $user): ?string
    {
        if ($user->user_type === 'student') {
            return 'student';
        }
        if ($user->user_type === 'parent') {
            return 'parent';
        }
        if (in_array($user->user_type, ['superadmin'], true)) {
            return null;
        }

        // Any staff-side user with a Staff profile that teaches at least one
        // section counts as a teacher for chat purposes.
        return Staff::where('user_id', $user->id)->exists() ? 'teacher' : null;
    }

    /**
     * Mirror of CheckModuleAccess for the `chat` module, usable outside
     * middleware (the /chat/config endpoint must answer instead of 403ing).
     */
    private function moduleAvailable(School $school): bool
    {
        $config = config('modules.chat', []);
        if ($config['is_core'] ?? false) {
            return true;
        }

        $planFeatures = is_array($school->plan?->features) ? $school->plan->features : [];
        if (!in_array('chat', $planFeatures, true)) {
            return false;
        }

        $disabled = is_array($school->disabled_modules) ? $school->disabled_modules : [];
        $restricted = is_array($school->restricted_modules) ? $school->restricted_modules : [];

        return !in_array('chat', $disabled, true) && !in_array('chat', $restricted, true);
    }

    // =========================================================================
    // Contacts (who can I open a thread with?)
    // =========================================================================

    public function contactsFor(User $user): array
    {
        $role = $this->roleFor($user);

        return match ($role) {
            'teacher' => $this->teacherContacts($user),
            'student' => $this->studentContacts($user),
            'parent' => $this->parentContacts($user),
            default => throw new HttpException(403, 'Chat is not available for this account.'),
        };
    }

    private function teacherContacts(User $user): array
    {
        $staff = Staff::where('user_id', $user->id)->firstOrFail();
        // Subject assignments AND timetable AND posts held as class coordinator
        // / section in-charge — previously the pivot only.
        $sectionIds = $staff->getRelatedSectionIds();

        if ($sectionIds->isEmpty()) {
            return ['role' => 'teacher', 'sections' => []];
        }

        $sections = Section::with('schoolClass')
            ->whereIn('id', $sectionIds)
            ->get()
            ->keyBy('id');

        // NOTE: onRoster()'s joinEnrollment() ends with select('students.*'),
        // wiping any select added before it (see withsum-select-wipe-trap).
        // It already exposes the roster section as `enrollment_section_id`.
        $alias = Student::ENROLLMENT_ALIAS;
        $students = Student::query()
            ->onRoster()
            ->whereIn("{$alias}.section_id", $sectionIds)
            ->with(['user:id,name', 'parent:id,name,email,school_id,user_type'])
            ->orderBy('students.first_name')
            ->get();

        $grouped = $students->groupBy('enrollment_section_id');

        $result = [];
        foreach ($sectionIds as $sectionId) {
            $section = $sections->get($sectionId);
            if (!$section) {
                continue;
            }

            $result[] = [
                'section_id' => $sectionId,
                'label' => trim(($section->schoolClass->name ?? '') . ' - ' . $section->name, ' -'),
                'students' => ($grouped->get($sectionId) ?? collect())->map(fn (Student $s) => [
                    'student_id' => $s->id,
                    'name' => trim($s->first_name . ' ' . $s->last_name),
                    'can_student_chat' => $s->user_id !== null,
                    'can_parent_chat' => $s->parent !== null,
                ])->values()->all(),
            ];
        }

        return ['role' => 'teacher', 'sections' => $result];
    }

    private function studentContacts(User $user): array
    {
        $student = Student::where('user_id', $user->id)->firstOrFail();
        $sectionId = $student->currentSession?->section_id;

        return [
            'role' => 'student',
            'student_id' => $student->id,
            'teachers' => $sectionId ? $this->teachersOfSection($sectionId) : [],
        ];
    }

    private function parentContacts(User $user): array
    {
        $children = $this->childrenOf($user);

        $childrenPayload = $children->map(function (Student $child) {
            $sectionId = $child->currentSession?->section_id;
            $section = $sectionId ? Section::with('schoolClass')->find($sectionId) : null;

            return [
                'student_id' => $child->id,
                'name' => trim($child->first_name . ' ' . $child->last_name),
                'section_label' => $section
                    ? trim(($section->schoolClass->name ?? '') . ' - ' . $section->name, ' -')
                    : null,
                'teachers' => $sectionId ? $this->teachersOfSection($sectionId) : [],
            ];
        })->values()->all();

        return ['role' => 'parent', 'children' => $childrenPayload];
    }

    /** Teachers assigned to a section, with the subjects they teach there. */
    private function teachersOfSection(int $sectionId): array
    {
        $rows = DB::table('section_subject_staff')
            ->join('staff', 'staff.id', '=', 'section_subject_staff.staff_id')
            ->join('users', 'users.id', '=', 'staff.user_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'section_subject_staff.subject_id')
            ->where('section_subject_staff.section_id', $sectionId)
            ->whereNotNull('staff.user_id')
            ->get([
                'users.id as user_id',
                'users.name as name',
                'subjects.name as subject_name',
            ]);

        $contacts = $rows->groupBy('user_id')->map(fn ($group) => [
            'user_id' => (int) $group->first()->user_id,
            'name' => $group->first()->name,
            'subjects' => $group->pluck('subject_name')->filter()->unique()->values()->all(),
        ])->values()->all();

        // The section in-charge / class coordinator is the person a parent most
        // wants to reach, and they need no subject row to hold the post — so
        // they were missing from this list entirely.
        foreach ($this->supervisorsOfSection($sectionId) as $supervisor) {
            $existing = array_search($supervisor['user_id'], array_column($contacts, 'user_id'), true);

            if ($existing === false) {
                $contacts[] = $supervisor;
            } else {
                $contacts[$existing]['role_label'] = $supervisor['role_label'];
            }
        }

        return $contacts;
    }

    /**
     * The appointed in-charge of a section plus the coordinator of its class,
     * as chat contacts. Keyed the same shape as teachersOfSection() rows.
     *
     * @return array<int, array{user_id: int, name: string, subjects: array, role_label: string}>
     */
    private function supervisorsOfSection(int $sectionId): array
    {
        $section = Section::with(['inCharge.user:id,name', 'schoolClass.coordinator.user:id,name'])
            ->find($sectionId);

        if (!$section) {
            return [];
        }

        $out = [];

        foreach ([
            [$section->inCharge, 'Section In-charge'],
            [$section->schoolClass?->coordinator, 'Class Coordinator'],
        ] as [$staff, $label]) {
            if (!$staff || !$staff->user_id || !$staff->user) {
                continue;
            }
            if (isset($out[$staff->user_id])) {
                continue;
            }

            $out[$staff->user_id] = [
                'user_id' => (int) $staff->user_id,
                'name' => $staff->user->name,
                'subjects' => [],
                'role_label' => $label,
            ];
        }

        return array_values($out);
    }

    /** Active students linked to a parent user (guardian/parent email match). */
    private function childrenOf(User $user): \Illuminate\Support\Collection
    {
        return Student::where('school_id', $user->school_id)
            ->where('status', 'active')
            ->where(function ($q) use ($user) {
                $q->where('guardian_email', $user->email)
                    ->orWhere('parent_email', $user->email);
            })
            ->get();
    }

    // =========================================================================
    // Threads
    // =========================================================================

    /**
     * Find or create the thread for a (teacher, student|parent, student) triple.
     *
     * Caller-role rules:
     *  - teacher: needs type + student_id; the student must be on the roster of
     *    one of the teacher's sections.
     *  - student: needs teacher_user_id; type is forced to teacher_student.
     *  - parent: needs teacher_user_id + student_id (their own child); type is
     *    forced to teacher_parent.
     */
    public function findOrCreateThread(User $user, array $input): ChatThread
    {
        $role = $this->roleFor($user);
        $school = $user->school;
        $this->assertChatOn($school);

        [$type, $teacherUser, $counterpart, $student] = match ($role) {
            'teacher' => $this->resolveAsTeacher($user, $input),
            'student' => $this->resolveAsStudent($user, $input),
            'parent' => $this->resolveAsParent($user, $input),
            default => throw new HttpException(403, 'Chat is not available for this account.'),
        };

        $this->assertPairEnabled($school, $type);

        return DB::transaction(function () use ($type, $teacherUser, $counterpart, $student) {
            $thread = ChatThread::firstOrCreate(
                [
                    'type' => $type,
                    'teacher_id' => $teacherUser->id,
                    'counterpart_id' => $counterpart->id,
                    'student_id' => $student->id,
                ],
                [
                    'section_id' => $student->currentSession?->section_id,
                ]
            );

            if ($thread->wasRecentlyCreated) {
                foreach ([$teacherUser->id, $counterpart->id] as $uid) {
                    ChatParticipant::firstOrCreate([
                        'thread_id' => $thread->id,
                        'user_id' => $uid,
                    ]);
                }
            }

            return $thread;
        });
    }

    private function resolveAsTeacher(User $user, array $input): array
    {
        $type = $input['type'] ?? null;
        $studentId = $input['student_id'] ?? null;
        if (!in_array($type, [ChatThread::TYPE_TEACHER_STUDENT, ChatThread::TYPE_TEACHER_PARENT], true) || !$studentId) {
            throw ValidationException::withMessages(['type' => 'type and student_id are required.']);
        }

        $student = $this->reachableStudentForTeacher($user, (int) $studentId);

        if ($type === ChatThread::TYPE_TEACHER_STUDENT) {
            $counterpart = $student->user;
            if (!$counterpart) {
                throw ValidationException::withMessages(['student_id' => 'This student has no app login account.']);
            }
        } else {
            $counterpart = $student->parent;
            if (!$counterpart) {
                throw ValidationException::withMessages(['student_id' => 'No parent account is linked to this student.']);
            }
        }

        return [$type, $user, $counterpart, $student];
    }

    private function resolveAsStudent(User $user, array $input): array
    {
        $student = Student::where('user_id', $user->id)->firstOrFail();
        $teacher = $this->reachableTeacherForStudent($student, (int) ($input['teacher_user_id'] ?? 0));

        return [ChatThread::TYPE_TEACHER_STUDENT, $teacher, $user, $student];
    }

    private function resolveAsParent(User $user, array $input): array
    {
        $studentId = (int) ($input['student_id'] ?? 0);
        $student = $this->childrenOf($user)->firstWhere('id', $studentId);
        if (!$student) {
            throw ValidationException::withMessages(['student_id' => 'This student is not linked to your account.']);
        }

        $teacher = $this->reachableTeacherForStudent($student, (int) ($input['teacher_user_id'] ?? 0));

        return [ChatThread::TYPE_TEACHER_PARENT, $teacher, $user, $student];
    }

    /** A student the teacher may contact: on the roster of an assigned section. */
    private function reachableStudentForTeacher(User $teacherUser, int $studentId): Student
    {
        $staff = Staff::where('user_id', $teacherUser->id)->firstOrFail();
        $sectionIds = $staff->getRelatedSectionIds();

        $alias = Student::ENROLLMENT_ALIAS;
        $student = Student::query()
            ->select('students.*')
            ->onRoster()
            ->whereIn("{$alias}.section_id", $sectionIds)
            ->where('students.id', $studentId)
            ->first();

        if (!$student) {
            throw new HttpException(403, 'This student is not in any of your assigned sections.');
        }

        return $student;
    }

    /** A teacher the student/parent may contact: teaches the student's section. */
    private function reachableTeacherForStudent(Student $student, int $teacherUserId): User
    {
        $sectionId = $student->currentSession?->section_id;
        if (!$sectionId || !$teacherUserId) {
            throw new HttpException(403, 'No teacher is reachable for this student.');
        }

        $teaches = DB::table('section_subject_staff')
            ->join('staff', 'staff.id', '=', 'section_subject_staff.staff_id')
            ->where('section_subject_staff.section_id', $sectionId)
            ->where('staff.user_id', $teacherUserId)
            ->exists();

        // Mirrors teachersOfSection(): whoever we offered as a contact must also
        // be reachable, or opening the thread 403s.
        if (!$teaches) {
            $teaches = in_array(
                $teacherUserId,
                array_column($this->supervisorsOfSection($sectionId), 'user_id'),
                true
            );
        }

        if (!$teaches) {
            throw new HttpException(403, 'This teacher is not assigned to the student\'s section.');
        }

        return User::findOrFail($teacherUserId);
    }

    /** Thread list for the user's inbox, newest activity first. */
    public function listThreads(User $user): array
    {
        $threads = ChatThread::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['teacher:id,name', 'counterpart:id,name', 'student', 'lastMessage', 'participants'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return $threads->map(function (ChatThread $thread) use ($user) {
            $me = $thread->participantFor($user->id);
            $studentName = trim($thread->student->first_name . ' ' . $thread->student->last_name);

            // What the *other side* of this thread should be called in my inbox.
            if ($user->id === $thread->teacher_id) {
                $title = $thread->type === ChatThread::TYPE_TEACHER_PARENT
                    ? 'Parent of ' . $studentName
                    : $studentName;
            } else {
                $title = $thread->teacher->name;
            }

            return [
                'id' => $thread->id,
                'type' => $thread->type,
                'title' => $title,
                'student_id' => $thread->student_id,
                'student_name' => $studentName,
                'is_frozen' => (bool) $thread->is_frozen,
                'unread_count' => (int) ($me->unread_count ?? 0),
                'last_message' => $thread->lastMessage?->toApiArray(),
                'last_message_at' => $thread->last_message_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    // =========================================================================
    // Messages
    // =========================================================================

    public function assertMember(ChatThread $thread, User $user): ChatParticipant
    {
        $participant = ChatParticipant::where('thread_id', $thread->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$participant) {
            throw new HttpException(403, 'You are not a participant of this conversation.');
        }

        return $participant;
    }

    /**
     * Incremental fetch (after_id — the live poll) or history page (before_id).
     * Soft-deleted messages are included as "message removed" placeholders.
     */
    public function messages(ChatThread $thread, ?int $afterId, ?int $beforeId, int $limit = 50): array
    {
        $query = ChatMessage::withTrashed()->where('thread_id', $thread->id);

        if ($afterId) {
            $messages = $query->where('id', '>', $afterId)->orderBy('id')->limit($limit)->get();
        } elseif ($beforeId) {
            $messages = $query->where('id', '<', $beforeId)->orderByDesc('id')->limit($limit)->get()->reverse()->values();
        } else {
            $messages = $query->orderByDesc('id')->limit($limit)->get()->reverse()->values();
        }

        return $messages->map(fn (ChatMessage $m) => $m->toApiArray())->all();
    }

    public function sendMessage(ChatThread $thread, User $user, ?string $body, ?UploadedFile $attachment): ChatMessage
    {
        $this->assertMember($thread, $user);
        $this->assertChatOn($user->school);
        $this->assertPairEnabled($user->school, $thread->type);

        if ($thread->is_frozen) {
            throw new HttpException(423, 'This conversation has been locked by the school.');
        }

        $body = $body !== null ? trim($body) : null;
        if (($body === null || $body === '') && !$attachment) {
            throw ValidationException::withMessages(['body' => 'Message cannot be empty.']);
        }

        $attachmentData = $attachment ? $this->storeAttachment($thread, $attachment) : [];

        $message = DB::transaction(function () use ($thread, $user, $body, $attachmentData) {
            $message = ChatMessage::create(array_merge([
                'thread_id' => $thread->id,
                'sender_id' => $user->id,
                'body' => $body,
            ], $attachmentData));

            $thread->forceFill([
                'last_message_id' => $message->id,
                'last_message_at' => $message->created_at,
            ])->save();

            // My read cursor follows my own message; the other side gains one unread.
            ChatParticipant::where('thread_id', $thread->id)
                ->where('user_id', $user->id)
                ->update(['last_read_message_id' => $message->id]);

            ChatParticipant::where('thread_id', $thread->id)
                ->where('user_id', '!=', $user->id)
                ->increment('unread_count');

            return $message;
        });

        // Best-effort push: never let FCM slow down or fail the send. On the
        // sync queue driver afterResponse() still runs post-request.
        dispatch(new SendChatMessagePush($message->id))->afterResponse();

        return $message;
    }

    private function storeAttachment(ChatThread $thread, UploadedFile $file): array
    {
        $folder = "chat_attachments/{$thread->school_id}/{$thread->id}";
        $path = $file->store($folder, \App\Support\Media::diskFor('chat_attachments'));

        return [
            'attachment_path' => $path,
            'attachment_type' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'image' : 'pdf',
            'attachment_name' => $file->getClientOriginalName(),
        ];
    }

    public function markRead(ChatThread $thread, User $user, int $upToMessageId): array
    {
        $participant = $this->assertMember($thread, $user);

        $lastRead = max((int) $participant->last_read_message_id, $upToMessageId);
        $unread = ChatMessage::withTrashed()
            ->where('thread_id', $thread->id)
            ->where('sender_id', '!=', $user->id)
            ->where('id', '>', $lastRead)
            ->count();

        $participant->update([
            'last_read_message_id' => $lastRead,
            'unread_count' => $unread,
        ]);

        return ['last_read_message_id' => $lastRead, 'unread_count' => $unread];
    }

    /** Total unread across all threads — for app dashboard badges. */
    public function unreadTotal(User $user): int
    {
        return (int) ChatParticipant::where('user_id', $user->id)->sum('unread_count');
    }

    public function unsend(ChatMessage $message, User $user): void
    {
        if ($message->sender_id !== $user->id) {
            throw new HttpException(403, 'You can only unsend your own messages.');
        }
        if ($message->created_at->diffInMinutes(now()) > self::UNSEND_WINDOW_MINUTES) {
            throw new HttpException(422, 'Messages can only be unsent within ' . self::UNSEND_WINDOW_MINUTES . ' minutes.');
        }

        $message->delete();
    }

    public function report(ChatMessage $message, User $user, ?string $reason): ChatMessageReport
    {
        $this->assertMember($message->thread, $user);

        return ChatMessageReport::firstOrCreate(
            [
                'message_id' => $message->id,
                'reported_by' => $user->id,
            ],
            [
                'reason' => $reason,
                'status' => ChatMessageReport::STATUS_OPEN,
            ]
        );
    }

    // =========================================================================
    // Guards
    // =========================================================================

    private function assertChatOn(?School $school): void
    {
        if (!$school || !$school->chat_enabled || !$this->moduleAvailable($school)) {
            throw new HttpException(403, 'Chat is not enabled for this school.');
        }
    }

    private function assertPairEnabled(School $school, string $type): void
    {
        $enabled = $type === ChatThread::TYPE_TEACHER_STUDENT
            ? (bool) $school->chat_teacher_student_enabled
            : (bool) $school->chat_teacher_parent_enabled;

        if (!$enabled) {
            throw new HttpException(403, 'This conversation type is disabled for this school.');
        }
    }
}
