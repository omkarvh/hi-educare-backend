<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Services\Parents\ParentLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

/**
 * Dedicated Parents / Guardians management.
 *
 * A "parent" is a User row with user_type = 'parent', scoped to a school. The
 * link to a child is the string match students.guardian_email == users.email
 * (NOT a foreign key) — the same relationship Student::parent()/siblings() use.
 *
 * Phase 1: read-only list + profile. Phase 2 (here): standalone create/edit
 * (contact details propagate to every linked child, email renames cascade),
 * password reset and safe delete. Attach/detach link management is Phase 3.
 * Nothing in this controller touches the existing student add/edit flow.
 */
class ParentController extends Controller
{
    public function __construct(private ParentLinkService $links)
    {
        // Every action is gated by the existing student-management permission.
        $this->middleware('permission:student.manage');
    }

    /**
     * Display a searchable list of parent accounts for the current school.
     */
    public function index(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        if ($request->ajax()) {
            // Contact details live on the child rows (denormalized), so pull a
            // representative child's phone/email via correlated subqueries.
            $childSub = fn (string $expr) => Student::withoutGlobalScopes()
                ->selectRaw($expr)
                ->whereColumn('students.guardian_email', 'users.email')
                ->where('students.school_id', $schoolId)
                ->orderBy('students.id')
                ->limit(1);

            $query = User::query()
                ->where('user_type', 'parent')
                ->where('school_id', $schoolId)
                ->select('users.*')
                ->selectSub(
                    Student::withoutGlobalScopes()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('students.guardian_email', 'users.email')
                        ->where('students.school_id', $schoolId),
                    'children_count'
                )
                ->selectSub(
                    $childSub("COALESCE(NULLIF(father_phone, ''), NULLIF(guardian_phone, ''), NULLIF(mother_phone, ''))"),
                    'contact_phone'
                )
                ->selectSub(
                    $childSub("NULLIF(parent_email, '')"),
                    'contact_email'
                )
                ->selectSub(
                    $childSub("COALESCE(NULLIF(father_photo, ''), NULLIF(mother_photo, ''))"),
                    'contact_photo'
                );

            return DataTables::eloquent($query)
                ->addColumn('name_display', function (User $parent) {
                    $initial = strtoupper(substr($parent->name ?? 'P', 0, 1));
                    $photoUrl = \App\Support\Media::url($parent->contact_photo);
                    $avatar = $photoUrl
                        ? '<img src="' . e($photoUrl) . '" alt="" class="pm-avatar pm-avatar-img">'
                        : '<span class="pm-avatar">' . e($initial) . '</span>';
                    $phone = $parent->contact_phone;
                    $email = $parent->contact_email;
                    $sub = '';
                    if ($phone) {
                        $sub .= '<span class="pm-sub-item"><i class="fas fa-phone-alt"></i> ' . e($phone) . '</span>';
                    }
                    if ($email) {
                        $sub .= '<span class="pm-sub-item"><i class="fas fa-envelope"></i> ' . e($email) . '</span>';
                    }
                    if ($sub === '') {
                        $sub = '<span class="pm-sub-item pm-sub-muted">No contact on file</span>';
                    }
                    return '<div class="pm-name-cell">'
                        . $avatar
                        . '<div class="pm-name-wrap">'
                        . '<span class="pm-name">' . e($parent->name ?: '—') . '</span>'
                        . '<span class="pm-sub">' . $sub . '</span>'
                        . '</div>'
                        . '</div>';
                })
                ->addColumn('username', fn (User $parent) => e($parent->email))
                ->addColumn('children_display', function (User $parent) {
                    $count = (int) $parent->children_count;
                    $cls = $count > 0 ? 'is-blue' : 'is-muted';
                    $label = $count === 1 ? '1 child' : $count . ' children';
                    return '<span class="tpl-chip ' . $cls . '">' . $label . '</span>';
                })
                ->addColumn('created', fn (User $parent) => optional($parent->created_at)->format('d M, Y') ?? '—')
                ->addColumn('actions', function (User $parent) {
                    $show = route('school.parents.show', $parent->id);
                    $edit = route('school.parents.edit', $parent->id);
                    return '<a href="' . $show . '" class="tpl-icon-btn" title="View parent profile"><i class="fas fa-eye"></i></a>'
                        . '<a href="' . $edit . '" class="tpl-icon-btn" title="Edit parent"><i class="fas fa-pen"></i></a>';
                })
                ->rawColumns(['name_display', 'children_display', 'actions'])
                ->make(true);
        }

        $parentCount = User::where('user_type', 'parent')->where('school_id', $schoolId)->count();

        return view('school.student.parents.index', compact('parentCount'));
    }

    /**
     * Show a single parent's profile: account details + every linked child.
     */
    public function show(User $parent)
    {
        $this->authorizeParent($parent);

        // Children are matched by the guardian_email string, school-scoped.
        $children = Student::where('guardian_email', $parent->email)
            ->where('school_id', $parent->school_id)
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->orderBy('first_name')
            ->get();

        // Contact details are denormalized onto the child rows; surface the first
        // child's values as the representative parent/guardian contact set.
        $representative = $children->first();

        return view('school.student.parents.show', compact('parent', 'children', 'representative'));
    }

    /**
     * Show the standalone "create parent" form (no student required).
     */
    public function create()
    {
        return view('school.student.parents.create');
    }

    /**
     * Persist a brand-new parent account.
     */
    public function store(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'email')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'email.unique' => 'That username/email is already used by another account in this school.',
        ]);

        // Password default mirrors the student flow: cleaned phone, else random.
        $cleanedPhone = preg_replace('/[^0-9]/', '', (string) ($data['phone'] ?? ''));
        $password = $cleanedPhone !== '' ? $cleanedPhone : strtoupper(Str::random(6));

        $parent = User::create([
            'school_id' => $schoolId,
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($password),
            'user_type' => 'parent',
        ]);

        // Show the credentials once (never stored) so the admin can hand them over.
        session()->flash('generated_credentials', [
            'parent' => ['username' => $parent->email, 'password' => $password],
        ]);

        return redirect()->route('school.parents.show', $parent->id)
            ->with('success', 'Parent account created.');
    }

    /**
     * Show the edit form: account fields + contact details from a representative child.
     */
    public function edit(User $parent)
    {
        $this->authorizeParent($parent);

        // Contact details live on the child rows; surface the first child's values
        // as the editable representative set (same approach as searchParents).
        $representative = $this->links->childrenOf($parent)->orderBy('first_name')->first();
        $childCount = $this->links->childrenOf($parent)->count();

        return view('school.student.parents.edit', compact('parent', 'representative', 'childCount'));
    }

    /**
     * Update the account (name/email) and propagate contact details to all children.
     */
    public function update(Request $request, User $parent)
    {
        $this->authorizeParent($parent);
        $schoolId = Auth::user()->school_id;

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'email')->ignore($parent->id)->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'father_name'       => ['nullable', 'string', 'max:255'],
            'father_phone'      => ['nullable', 'string', 'max:20'],
            'father_occupation' => ['nullable', 'string', 'max:255'],
            'mother_name'       => ['nullable', 'string', 'max:255'],
            'mother_phone'      => ['nullable', 'string', 'max:20'],
            'mother_occupation' => ['nullable', 'string', 'max:255'],
            'guardian_address'  => ['nullable', 'string', 'max:1000'],
        ], [
            'email.unique' => 'That username/email is already used by another account in this school.',
        ]);

        try {
            // 1. Rename the login/email and cascade to children (throws on collision).
            $this->links->renameEmail($parent, $data['email']);

            // 2. Update the account holder's display name.
            $parent->update(['name' => $data['name']]);

            // 3. Propagate contact details to every linked child.
            $contact = array_intersect_key($data, array_flip(ParentLinkService::CONTACT_FIELDS));
            $updated = $this->links->propagateContactToChildren($parent, $contact);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = 'Parent account updated.';
        if ($updated > 0) {
            $msg .= " Contact details applied to {$updated} " . Str::plural('child', $updated) . '.';
        }

        return redirect()->route('school.parents.show', $parent->id)->with('success', $msg);
    }

    /**
     * Reset the parent's password to a fresh random value (shown once).
     */
    public function resetPassword(User $parent)
    {
        $this->authorizeParent($parent);

        $newPassword = strtoupper(Str::random(6));
        $parent->update(['password' => Hash::make($newPassword)]);

        // Shown once, never stored — same pattern as the student credential flow.
        session()->flash('generated_credentials', [
            'parent' => ['username' => $parent->email, 'password' => $newPassword],
        ]);

        return back()->with('success', 'Parent password regenerated.');
    }

    /**
     * Delete a parent account — blocked while any child is still linked.
     */
    public function destroy(User $parent)
    {
        $this->authorizeParent($parent);

        $childCount = $this->links->childrenOf($parent)->count();
        if ($childCount > 0) {
            return back()->with('error',
                "Cannot delete: {$childCount} " . Str::plural('child', $childCount) .
                ' still linked to this parent. Re-link those students first.');
        }

        $parent->delete();

        return redirect()->route('school.parents.index')->with('success', 'Parent account deleted.');
    }

    // =========================================================================
    // PHASE 3 — LINK MANAGEMENT (attach / move). Move-only: a child is never
    // left orphaned; every operation reassigns it to a concrete parent through
    // ParentLinkService::reassignStudent(). The existing student add/edit,
    // bulk import/export and all read-side parent APIs are untouched.
    // =========================================================================

    /**
     * Select2 AJAX: search students in this school to attach to a parent,
     * annotated with their current guardian link so the admin sees the move.
     */
    public function searchStudentsToAttach(Request $request): JsonResponse
    {
        $schoolId = Auth::user()->school_id;
        $term = trim((string) $request->query('q', ''));

        $students = Student::where('school_id', $schoolId)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('first_name', 'like', "%{$term}%")
                        ->orWhere('middle_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('admission_no', 'like', "%{$term}%");
                });
            })
            ->orderBy('first_name')
            ->limit(20)
            ->get();

        $results = $students->map(function (Student $s) {
            $current = $s->guardian_email
                ? 'Currently: ' . $s->guardian_email
                : 'No parent linked';
            return [
                'id'   => $s->id,
                'text' => trim($s->full_name) . ' (' . $s->admission_no . ') — ' . $current,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Attach an existing student to this parent (move it here from wherever it is).
     */
    public function attachStudent(Request $request, User $parent)
    {
        $this->authorizeParent($parent);

        $data = $request->validate(['student_id' => ['required', 'integer']]);

        $student = Student::where('id', $data['student_id'])
            ->where('school_id', $parent->school_id)
            ->first();

        if (! $student) {
            return back()->with('error', 'That student was not found in your school.');
        }

        if ($student->guardian_email === $parent->email) {
            return back()->with('error', $student->full_name . ' is already linked to this parent.');
        }

        $fromEmail = $this->links->reassignStudent($student, $parent);

        return redirect()->route('school.parents.show', $parent->id)
            ->with('success', $this->moveMessage($student, $fromEmail, $parent));
    }

    /**
     * Move a child currently under $parent to another parent — an existing
     * account or a brand-new one created inline. This is "change parent" and
     * the safe form of "detach": the child is reassigned in one step, never
     * left without a parent.
     */
    public function moveChild(Request $request, User $parent)
    {
        $this->authorizeParent($parent);
        $schoolId = $parent->school_id;

        $data = $request->validate([
            'student_id'  => ['required', 'integer'],
            'target_type' => ['required', Rule::in(['existing', 'new'])],
            'target_parent_id' => ['required_if:target_type,existing', 'nullable', 'integer'],
            'name'  => ['required_if:target_type,new', 'nullable', 'string', 'max:255'],
            'email' => [
                'required_if:target_type,new', 'nullable', 'string', 'max:255',
                Rule::unique('users', 'email')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'email.unique' => 'That username/email is already used by another account in this school.',
        ]);

        // The child must currently belong to THIS parent.
        $student = Student::where('id', $data['student_id'])
            ->where('school_id', $schoolId)
            ->where('guardian_email', $parent->email)
            ->first();

        if (! $student) {
            return back()->with('error', 'That child is not currently linked to this parent.');
        }

        // Resolve the destination parent.
        if ($data['target_type'] === 'existing') {
            $target = User::where('id', $data['target_parent_id'])
                ->where('school_id', $schoolId)
                ->where('user_type', 'parent')
                ->first();

            if (! $target) {
                return back()->with('error', 'The selected destination parent is invalid.');
            }
            if ($target->id === $parent->id) {
                return back()->with('error', 'Pick a different parent to move the child to.');
            }
        } else {
            $cleanedPhone = preg_replace('/[^0-9]/', '', (string) ($data['phone'] ?? ''));
            $password = $cleanedPhone !== '' ? $cleanedPhone : strtoupper(Str::random(6));

            $target = User::create([
                'school_id' => $schoolId,
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => Hash::make($password),
                'user_type' => 'parent',
            ]);

            session()->flash('generated_credentials', [
                'parent' => ['username' => $target->email, 'password' => $password],
            ]);
        }

        // For a brand-new parent there is no existing family to copy from, so
        // seed the moved child's father phone from what was typed here.
        $seed = ($data['target_type'] === 'new' && ! empty($data['phone']))
            ? ['father_phone' => $data['phone']]
            : [];

        $fromEmail = $this->links->reassignStudent($student, $target, true, $seed);

        return redirect()->route('school.parents.show', $parent->id)
            ->with('success', $this->moveMessage($student, $fromEmail, $target, true));
    }

    /**
     * Build a human-readable result message and flag when the previous parent
     * has been left with no children (and therefore can no longer sign in).
     */
    private function moveMessage(Student $student, string $fromEmail, User $toParent, bool $showTargetLink = false): string
    {
        $name = trim($student->full_name);
        $msg = $showTargetLink
            ? "{$name} moved to {$toParent->name} ({$toParent->email})."
            : "{$name} linked to {$toParent->name} ({$toParent->email}).";

        if ($fromEmail !== '' && $fromEmail !== $toParent->email) {
            $oldParent = User::where('email', $fromEmail)
                ->where('school_id', $toParent->school_id)
                ->where('user_type', 'parent')
                ->first();

            if ($oldParent) {
                $remaining = $this->links->childrenOf($oldParent)->count();
                if ($remaining === 0) {
                    $msg .= " Note: {$oldParent->name} now has no children and can no longer sign in — you may delete that account.";
                }
            }
        }

        return $msg;
    }

    /**
     * Guard: the record must be a parent account within the current school.
     */
    private function authorizeParent(User $parent): void
    {
        abort_unless(
            $parent->user_type === 'parent' && (int) $parent->school_id === (int) Auth::user()->school_id,
            404
        );
    }
}
