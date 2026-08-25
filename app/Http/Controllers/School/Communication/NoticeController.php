<?php

// app/Http/Controllers/School/Communication/NoticeController.php

namespace App\Http\Controllers\School\Communication;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Notifications\NewNoticeNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class NoticeController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request)
    {
        $showAll = $request->query('session') === 'all';
        return view('school.communication.notices.index', compact('showAll'));
    }

    public function getData(Request $request)
    {
        $user = Auth::user();
        $query = Notice::with('noticable')
            ->where('school_id', $user->school_id);

        if ($window = $this->sessionWindow($request)) {
            $query->whereBetween('published_at', $window);
        }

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

        return DataTables::of($query)
            ->addIndexColumn() // DT_RowIndex — the "#" counter column.
            ->addColumn('sent_to', function ($notice) {
                if ($notice->recipient_type === 'all') {
                    return '<span class="tpl-chip is-indigo">Entire School</span>';
                } elseif ($notice->recipient_type === 'staff') {
                    return '<span class="tpl-chip is-blue">All Staff</span>';
                } elseif ($notice->recipient_type === 'parents') {
                    return '<span class="tpl-chip is-amber">All Parents</span>';
                } elseif ($notice->recipient_type === 'class' && $notice->noticable) {
                    return '<span class="tpl-chip is-green">Class: ' . e($notice->noticable->name) . '</span>';
                }
                return '<span class="tpl-chip is-muted">N/A</span>';
            })
            ->editColumn('published_at', function ($notice) {
                return Carbon::parse($notice->published_at)->format('d M, Y');
            })
            ->addColumn('actions', function ($notice) {
                $editUrl = route('school.notices.edit', $notice->id);
                $deleteUrl = route('school.notices.destroy', $notice->id);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <a href="' . $editUrl . '" class="tpl-icon-btn" title="Edit notice"><i class="fas fa-pen"></i></a>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline m-0" onsubmit="return confirm(\'Are you sure you want to delete this notice?\');">
                        ' . $csrf . '
                        ' . $method . '
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete notice"><i class="fas fa-trash"></i></button>
                    </form>
                ';
            })
            ->addColumn('social', function ($notice) {
                $posted = $notice->social_posted_to;
                if (empty($posted)) return '';
                $badges = '';
                if (!empty($posted['facebook'])) {
                    $badges .= '<span class="tpl-chip is-blue mr-1" title="Posted to Facebook"><i class="fab fa-facebook-f"></i></span>';
                }
                if (!empty($posted['instagram'])) {
                    $badges .= '<span class="tpl-chip is-violet" title="Posted to Instagram"><i class="fab fa-instagram"></i></span>';
                }
                return $badges;
            })
            ->rawColumns(['sent_to', 'actions', 'social'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     * For teachers, the class dropdown is filtered.
     */
    public function create()
    {
        $user = Auth::user();
        $classesQuery = SchoolClass::orderedByLevel();

        // === RESTRICTION LOGIC FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherClassIds = $user->staff->getAllottedClassIds();
            $classesQuery->whereIn('id', $teacherClassIds);
        }
        // === END OF RESTRICTION LOGIC ===

        $classes = $classesQuery->get();
        return view('school.communication.notices.create', compact('classes'));
    }

    /**
     * Store a newly created resource in storage.
     * Includes validation to prevent teachers from sending unauthorized notices.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'published_at' => 'required|date',
            'priority' => 'nullable|in:normal,high,urgent',
            'is_popup' => 'nullable|boolean',
            'popup_expires_at' => 'nullable|date',
            'recipient_type' => 'required|string|in:all,staff,parents,class',
            'class_id' => ['nullable', 'required_if:recipient_type,class', Rule::exists('school_classes', 'id')->where('school_id', Auth::user()->school_id)],
        ]);

        $user = Auth::user();

        // === SECURITY VALIDATION FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            // 1. A teacher can ONLY send notices to a 'class'.
            if ($request->recipient_type !== 'class') {
                return redirect()->back()->with('error', 'You are only authorized to send notices to specific classes.')->withInput();
            }

            // 2. A teacher can only send to a class they are ALLOTTED to.
            $teacherClassIds = $user->staff->getAllottedClassIds();
            if (!$teacherClassIds->contains($request->class_id)) {
                return redirect()->back()->with('error', 'You are not authorized to send a notice to this class.')->withInput();
            }
        }
        // === END OF SECURITY VALIDATION ===

        $data = $request->only('title', 'content', 'published_at', 'recipient_type');
        $data['school_id'] = $user->school_id; // Ensure school_id is set
        $data['priority'] = $request->input('priority', 'normal');
        $data['is_popup'] = $request->boolean('is_popup');
        $data['popup_expires_at'] = $data['is_popup'] ? $request->input('popup_expires_at') : null;

        if ($request->recipient_type === 'class') {
            $data['noticable_id'] = $request->class_id;
            $data['noticable_type'] = \App\Models\SchoolClass::class;
        }

        $notice = Notice::create($data);

        // --- Notification Dispatch Logic ---
        try {
            $recipients = $this->getNoticeRecipients($notice, $request->recipient_type, $request->class_id);
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new NewNoticeNotification($notice));
            }
        } catch (\Exception $e) {
            Log::error('Notice notification failed: ' . $e->getMessage());
        }

        // --- Social Media Autopost ---
        if ($request->has('post_to_facebook') || $request->has('post_to_instagram')) {
            $school = Auth::user()->school;
            $socialMessage = "📢 {$notice->title}\n\n"
                . strip_tags($notice->content) . "\n\n"
                . "🏫 " . ($school->name ?? '');

            $fbResult = false;
            $igResult = false;
            $service = app(\App\Services\SocialMediaService::class);

            if ($request->has('post_to_facebook')) {
                $fbResult = $service->postToFacebook($school, $socialMessage);
            }
            if ($request->has('post_to_instagram')) {
                $igResult = $service->postToInstagram($school, $socialMessage, '');
            }

            $notice->update(['social_posted_to' => [
                'facebook'  => $fbResult,
                'instagram' => $igResult,
            ]]);
        }

        return redirect()->route('school.notices.index')->with('success', 'Notice published and notifications sent successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Notice $notice)
    {
        $user = Auth::user();
        $classesQuery = SchoolClass::orderedByLevel();

        // Security check: Teacher can only edit notices for their own classes.
        if ($user->user_type === 'teacher' && $user->staff) {
            if ($notice->recipient_type === 'class') {
                $teacherClassIds = $user->staff->getAllottedClassIds();
                if (!$teacherClassIds->contains($notice->noticable_id)) {
                    abort(403, 'Unauthorized action.');
                }
            } else {
                // Teachers cannot edit notices sent to 'all', 'parents', or 'staff'.
                abort(403, 'Unauthorized action.');
            }
            // Also filter the dropdown for the edit form
            $classesQuery->whereIn('id', $user->staff->getAllottedClassIds());
        }

        $classes = $classesQuery->get();
        return view('school.communication.notices.edit', compact('notice', 'classes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Notice $notice)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'published_at' => 'required|date',
            'priority' => 'nullable|in:normal,high,urgent',
            'is_popup' => 'nullable|boolean',
            'popup_expires_at' => 'nullable|date',
            'recipient_type' => 'required|string|in:all,staff,parents,class',
            'class_id' => ['nullable', 'required_if:recipient_type,class', Rule::exists('school_classes', 'id')->where('school_id', Auth::user()->school_id)],
        ]);

        // Apply the same validation logic as the store method for teachers
        $user = Auth::user();
        if ($user->user_type === 'teacher' && $user->staff) {
            if ($request->recipient_type !== 'class') {
                return redirect()->back()->with('error', 'You can only manage notices for specific classes.')->withInput();
            }
            $teacherClassIds = $user->staff->getAllottedClassIds();
            if (!$teacherClassIds->contains($request->class_id)) {
                return redirect()->back()->with('error', 'You are not authorized to manage notices for this class.')->withInput();
            }
        }

        $data = $request->only('title', 'content', 'published_at', 'recipient_type');
        $data['priority'] = $request->input('priority', 'normal');
        $data['is_popup'] = $request->boolean('is_popup');
        $data['popup_expires_at'] = $data['is_popup'] ? $request->input('popup_expires_at') : null;

        $data['noticable_id'] = null;
        $data['noticable_type'] = null;

        if ($request->recipient_type === 'class') {
            $data['noticable_id'] = $request->class_id;
            $data['noticable_type'] = SchoolClass::class;
        }

        $notice->update($data);

        return redirect()->route('school.notices.index')->with('success', 'Notice updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Notice $notice)
    {
        // Apply the same security check as the edit method
        $user = Auth::user();
        if ($user->user_type === 'teacher' && $user->staff) {
            if ($notice->recipient_type === 'class') {
                $teacherClassIds = $user->staff->getAllottedClassIds();
                if (!$teacherClassIds->contains($notice->noticable_id)) {
                    abort(403, 'Unauthorized action.');
                }
            } else {
                abort(403, 'Unauthorized action.');
            }
        }

        $notice->delete();
        return redirect()->route('school.notices.index')->with('success', 'Notice deleted successfully.');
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
