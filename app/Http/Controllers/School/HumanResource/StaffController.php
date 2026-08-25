<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Staff;
use App\Models\StaffDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Log;
use App\Notifications\StaffLoginCredentialNotification;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->can('hr.staff.view')) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $data = Staff::with('user.roles')->select('staff.*');
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('role', fn($row) => ($row->user && $row->user->roles->first()) ? Str::title(str_replace('_', ' ', $row->user->roles->first()->name)) : 'N/A')
                ->addColumn('actions', function ($row) {
                    $btn = '';
                    if (Auth::user()->can('hr.staff.view')) {
                        $btn .= '<a href="' . route('school.staff.show', $row) . '" class="btn btn-xs btn-info mr-1" title="View"><i class="fas fa-eye"></i></a>';
                    }
                    if (Auth::user()->can('hr.staff.manage')) {
                        $btn .= '<a href="' . route('school.staff.edit', $row) . '" class="btn btn-xs btn-primary mr-1" title="Edit"><i class="fas fa-edit"></i></a>';
                        $btn .= '<form action="' . route('school.staff.destroy', $row) . '" method="POST" class="d-inline">' . csrf_field() . method_field('DELETE') . '<button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></button></form>';
                    }
                    return $btn;
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
        return view('school.human-resource.staff.index');
    }

    public function create(Request $request)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }
        $roles = Role::where('guard_name', 'web')->pluck('name', 'name');
        $customFields = $this->staffCustomFields();
        $departments = Department::pluck('name', 'name');
        $designations = Designation::pluck('name', 'name');
        $reportingManagers = $this->reportingManagerOptions();

        return view('school.human-resource.staff.create', compact('roles', 'customFields', 'departments', 'designations', 'reportingManagers'));
    }

    public function store(Request $request)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }
        $customFields = $this->staffCustomFields();
        $validated = $request->validate(
            $this->getValidationRules() + $this->customFieldRules($customFields),
            [],
            $this->customFieldAttributes($customFields)
        );

        try {
            DB::transaction(function () use ($request, $validated, $customFields) {
                $password = 'password';

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($password),
                    'user_type' => $validated['role'],
                    'school_id' => Auth::user()->school_id,
                ]);

                $user->assignRole($validated['role']);

                if ($request->hasFile('photo')) {
                    $validated['photo'] = $request->file('photo')->store('staff_photos', 'public');
                }

                $staffData = $validated;
                unset($staffData['custom_fields']);
                $staffData['user_id'] = $user->id;
                $staff = Staff::create($staffData);

                $this->syncCustomFields($request, $staff, $customFields);
            });
        } catch (\Exception $e) {
            Log::error('Staff creation failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Failed to create staff member. Please try again.');
        }

        return redirect()->route('school.staff.index')->with('success', 'Staff member created successfully.');
    }

    public function show(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.view')) {
            abort(403, 'Unauthorized action.');
        }
        $staff->load('user.roles', 'customFieldValues.customField', 'payrolls.payroll', 'leaveRequests.leaveType', 'attendances', 'documents', 'reportingManager.user', 'employmentEvents.createdBy', 'appraisals.cycle');
        $audits = $request->user()->can('hr.staff.manage')
            ? $staff->audits()->with('user')->latest()->take(50)->get()
            : collect();
        $designations = Designation::pluck('name', 'name');
        $departments = Department::pluck('name', 'name');
        $salaryTemplates = \App\Models\SalaryTemplate::orderBy('name')->pluck('name', 'id');
        return view('school.human-resource.staff.show', compact('staff', 'audits', 'designations', 'departments', 'salaryTemplates'));
    }

    /**
     * Display the profile of the currently authenticated staff member.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function myProfile()
    {
        // Get the authenticated user's related staff record
        $staff = Auth::user()->staff;

        // A safety check in case a user is logged in but has no associated staff profile
        if (!$staff) {
            return redirect()->route('school.dashboard')->with('error', 'Your staff profile could not be found.');
        }

        // Load all the same data relationships that the normal 'show' method uses
        $staff->load('user.roles', 'customFieldValues.customField', 'payrolls.payroll', 'leaveRequests.leaveType', 'attendances', 'documents', 'reportingManager.user', 'employmentEvents.createdBy', 'appraisals.cycle');

        // Audit trail is admin-only; self-view sees an empty collection (tab hidden in the view).
        $audits = Auth::user()->can('hr.staff.manage')
            ? $staff->audits()->with('user')->latest()->take(50)->get()
            : collect();

        $designations = Designation::pluck('name', 'name');
        $departments = Department::pluck('name', 'name');
        $salaryTemplates = \App\Models\SalaryTemplate::orderBy('name')->pluck('name', 'id');

        // Reuse the exact same view file, passing in the authenticated staff member's data
        return view('school.human-resource.staff.show', compact('staff', 'audits', 'designations', 'departments', 'salaryTemplates'));
    }


    public function edit(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }
        $staff->load('user.roles', 'customFieldValues.customField');
        $roles = Role::where('guard_name', 'web')->pluck('name', 'name');
        $customFields = $this->staffCustomFields();
        $existingValues = $staff->customFieldValues->pluck('value', 'custom_field_id');
        $departments = Department::pluck('name', 'name');
        $designations = Designation::pluck('name', 'name');
        $reportingManagers = $this->reportingManagerOptions($staff->id);

        return view('school.human-resource.staff.edit', compact('staff', 'roles', 'customFields', 'existingValues', 'departments', 'designations', 'reportingManagers'));
    }

    public function update(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }
        // NOTE: Password is NOT validated or updated here.
        $customFields = $this->staffCustomFields();
        $validated = $request->validate(
            $this->getValidationRules($staff->user_id)
            + $this->customFieldRules($customFields, $staff->customFieldValues()->pluck('value', 'custom_field_id')->all()),
            [],
            $this->customFieldAttributes($customFields)
        );

        try {
            DB::transaction(function () use ($request, $staff, $validated, $customFields) {
                $staff->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'user_type' => $validated['role'],
                ]);
                $staff->user->syncRoles($validated['role']);

                if ($request->hasFile('photo')) {
                    if ($staff->photo) Storage::disk('public')->delete($staff->photo);
                    $validated['photo'] = $request->file('photo')->store('staff_photos', 'public');
                }

                unset($validated['custom_fields']);
                $staff->update($validated);

                $this->syncCustomFields($request, $staff, $customFields);
            });
        } catch (\Exception $e) {
            Log::error('Staff update failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Failed to update staff member. Please try again.');
        }

        // If the member was just deactivated (suspended / resigned / terminated),
        // revoke their API tokens so any logged-in mobile session is cut off
        // immediately. Web access is already blocked at the next login attempt.
        if ($staff->isLoginBlocked()) {
            $staff->user->tokens()->delete();
        }

        return redirect()->route('school.staff.index')->with('success', 'Staff member updated successfully.');
    }

    // =========================================================================
    // THE FIX: New method to handle password updates
    // =========================================================================
    /**
     * Update the password for a specific staff member.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Staff  $staff
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePassword(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $staff->user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('school.staff.edit', $staff)->with('success', "Password for {$staff->user->name} updated successfully.");
    }

    /**
     * Clear a staff member's device binding so they can log in from a new phone.
     *
     * Staff accounts lock to the first device they log in from (to stop one
     * person marking attendance for several colleagues on one phone). When a
     * staff member genuinely changes/replaces their device, an admin resets the
     * binding here instead of editing the database by hand.
     */
    public function resetDevice(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $staff->user->forceFill(['bound_device_uuid' => null])->save();

        // Revoke API tokens so the old device's session is cut off; the staff
        // member re-logs in on the new device, which re-binds the account.
        $staff->user->tokens()->delete();

        return redirect()->route('school.staff.edit', $staff)
            ->with('success', "Device binding reset for {$staff->user->name}. They can now log in from a new device.");
    }

    /**
     * Send login credentials to the staff member.
     */
    public function sendCredentials(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'channel' => 'required|in:email,sms,whatsapp,all',
        ]);

        $channel = $request->channel;

        try {
            $user = $staff->user;
            $password = ""; // S2 FIX: Always regenerate since we no longer store plain_password

            // If no plain password exists (which is now always for security), generate a new one
            if (empty($password)) {
                $password = Str::random(10);
                $user->update([
                    'password' => Hash::make($password),
                ]);
            }

            // We notify the User model which is the Notifiable
            $user->notify(new StaffLoginCredentialNotification($staff, $password, $channel));

            // S2 FIX: Flash the generated password so the admin can see/copy it
            session()->flash('generated_credentials', ['staff' => ['username' => $user->email, 'password' => $password]]);

            if ($request->ajax()) {
                return response()->json(['status' => 'success', 'message' => "Credentials sent via configured channels."]);
            }

            return back()->with('success', "Credentials sent successfully.");
        } catch (\Exception $e) {
            Log::error('Failed to send staff credentials: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json(['status' => 'error', 'message' => "Failed to send credentials."], 500);
            }

            return back()->with('error', "Failed to send credentials. Please check settings.");
        }
    }

    public function destroy(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        // H9: Prevent deletion if staff has paid payroll items
        $hasPaidPayroll = \App\Models\PayrollItem::where('staff_id', $staff->id)
            ->where('status', 'paid')->exists();
        if ($hasPaidPayroll) {
            return redirect()->route('school.staff.index')
                ->with('error', 'Cannot delete this staff member — they have paid payroll records.');
        }



        // Prevent deletion if staff is assigned to teach subjects/sections
        if ($staff->assignedSections()->exists()) {
            return redirect()->route('school.staff.index')
                ->with('error', 'Cannot delete this staff member — they are assigned to teach subjects in one or more classes. Please remove their subject allocations first.');
        }

        // Prevent deletion if staff has timetable entries
        $hasTimetable = \App\Models\Timetable::where('staff_id', $staff->id)->exists();
        if ($hasTimetable) {
            return redirect()->route('school.staff.index')
                ->with('error', 'Cannot delete this staff member — they have timetable entries. Please remove their timetable slots first.');
        }
        DB::transaction(function () use ($staff) {
            // Clean up related records
            $staff->salary()->delete();
            $staff->attendances()->delete();
            $staff->leaveRequests()->delete();
            $staff->documents()->delete();
            $staff->payrolls()->delete(); // Unpaid payroll items only (paid ones blocked above)
            $staff->employmentEvents()->delete();

            // Orphaned answers would otherwise linger forever and permanently block
            // deleting the custom field itself (the definition's delete guard).
            foreach ($staff->customFieldValues()->get() as $customValue) {
                if (optional($customValue->customField)->type === 'file') {
                    \App\Support\Media::delete($customValue->value);
                }
                $customValue->delete();
            }

            if ($staff->photo) Storage::disk('public')->delete($staff->photo);
            if ($staff->user) {
                $staff->user->delete();
            }
        });
        return redirect()->route('school.staff.index')->with('success', 'Staff member deleted successfully.');
    }

    public function storeDocument(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }
        // Formats and size match the bulk ZIP import (ProcessBulkStaffDocuments)
        // so a file accepted in bulk is not rejected here, and vice versa.
        $request->validate([
            'name'     => 'required|string|max:255',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,gif,doc,docx|max:10240',
        ]);

        $file = $request->file('document');

        // N1: Sanitize filename to prevent path traversal attacks.
        // The extension comes from the file's CONTENT (guessed), never from the
        // client-supplied name — the original name is attacker-controlled and
        // would otherwise write e.g. ".phtml" into the storage path.
        $extension = $file->extension() ?: $file->getClientOriginalExtension();

        // Str::slug() returns '' for a wholly non-latin filename (e.g. "आधार.pdf"),
        // which would leave a bare "_xxxx.pdf", so fall back to a generic stem.
        $stem = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document';

        // Random (not time()-based) suffix: two uploads in the same second with
        // the same filename would otherwise overwrite each other.
        $safeName = $stem . '_' . Str::random(12) . '.' . $extension;

        $filePath = $file->storeAs(
            'staff_documents/' . $staff->id,
            $safeName,
            \App\Support\Media::diskFor('staff_documents')
        );

        // storeAs() returns false when the write fails (permissions, full disk).
        // Persisting that would create a document row pointing at nothing — the
        // record lists fine but every download 404s.
        if ($filePath === false) {
            Log::error('Staff document upload failed to write to disk', [
                'staff_id' => $staff->id,
                'disk'     => \App\Support\Media::diskFor('staff_documents'),
            ]);

            return back()->with('error', 'Could not save the document — the file could not be written to storage. Please try again or contact your administrator.');
        }

        $staff->documents()->create(['name' => $request->name, 'file_path' => $filePath]);
        return back()->with('success', 'Document uploaded successfully.');
    }

    public function destroyDocument(Request $request, Staff $staff, StaffDocument $document)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        // E3: Verify document belongs to this staff member
        if ($document->staff_id !== $staff->id) {
            abort(403, 'Document does not belong to this staff member.');
        }

        \App\Support\Media::delete($document->file_path);
        $document->delete();
        return back()->with('success', 'Document deleted successfully.');
    }

    public function downloadDocument(Request $request, Staff $staff, StaffDocument $document)
    {
        if (!$request->user()->can('hr.staff.view') && $request->user()->id !== $staff->user_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($document->staff_id !== $staff->id) {
            abort(403, 'Document does not belong to this staff member.');
        }

        $disk = Storage::disk(\App\Support\Media::existingDiskName($document->file_path));
        if (!$disk->exists($document->file_path)) {
            abort(404, 'Document not found.');
        }

        return $disk->response($document->file_path);
    }

    /**
     * Build the reporting-manager dropdown options (id => "Name — Designation"),
     * tenant-scoped by the Staff global scope. Optionally exclude one staff id
     * (so a member can't be set as their own manager).
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function reportingManagerOptions(?int $excludeId = null)
    {
        return Staff::with('user')
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get()
            ->mapWithKeys(fn ($s) => [
                $s->id => trim(($s->user->name ?? 'Unnamed') . ($s->designation ? ' — ' . $s->designation : '')),
            ]);
    }

    /**
     * This school's staff custom fields — the ONLY ids accepted from the form.
     * CustomField is school-scoped, so this is also what stops a posted id from
     * another school (or from the student bucket) reaching the FK.
     */
    private function staffCustomFields(): Collection
    {
        return CustomField::where('belongs_to', 'staff')->orderBy('id')->get();
    }

    /**
     * Validation rules for the custom-field inputs.
     *
     * `is_required` used to be enforced by nothing but an HTML attribute, so a
     * direct POST — or the browser skipping a control hidden on an inactive tab —
     * saved the staff member with the mandatory field blank.
     *
     * @param Collection<int, CustomField> $customFields
     * @param array<int, string>           $existingValues field id => stored value, so an
     *                                                     already-uploaded file is not demanded again
     */
    private function customFieldRules(Collection $customFields, array $existingValues = []): array
    {
        if ($customFields->isEmpty()) {
            return [];
        }

        $rules = ['custom_fields' => 'nullable|array'];

        foreach ($customFields as $field) {
            $stored = $existingValues[$field->id] ?? null;
            $rule = [$field->is_required && ($stored === null || $stored === '') ? 'required' : 'nullable'];

            switch ($field->type) {
                case 'file':
                    $rule[] = 'file';
                    $rule[] = 'max:5120';
                    break;
                case 'number':
                    $rule[] = 'numeric';
                    break;
                case 'date':
                    $rule[] = 'date';
                    break;
                case 'dropdown':
                    $rule[] = 'string';
                    if (is_array($field->options) && $field->options !== []) {
                        $rule[] = Rule::in($field->options);
                    }
                    break;
                default:
                    $rule[] = 'string';
                    $rule[] = 'max:5000';
                    break;
            }

            $rules['custom_fields.' . $field->id] = $rule;
        }

        return $rules;
    }

    /**
     * Show the admin the field's own label — the default would read
     * "The custom fields.4 field is required."
     *
     * @param Collection<int, CustomField> $customFields
     */
    private function customFieldAttributes(Collection $customFields): array
    {
        return $customFields
            ->mapWithKeys(fn (CustomField $field) => ['custom_fields.' . $field->id => $field->name])
            ->all();
    }

    /**
     * Write the custom-field answers for this staff member.
     *
     * Iterates the field DEFINITIONS rather than the request payload, so an id
     * that isn't a staff field of this school simply has nowhere to land.
     *
     * @param Collection<int, CustomField> $customFields
     */
    private function syncCustomFields(Request $request, Staff $staff, Collection $customFields): void
    {
        foreach ($customFields as $field) {
            $input = 'custom_fields.' . $field->id;

            // record_type belongs in the lookup key: a relation `where` filters the
            // query but is not copied onto models created through the relation.
            $key = [
                'custom_field_id' => $field->id,
                'record_type'     => CustomFieldValue::TYPE_STAFF,
            ];

            if ($request->hasFile($input)) {
                $previous = $staff->customFieldValues()->where('custom_field_id', $field->id)->value('value');
                $path = \App\Support\Media::store($request->file($input), 'custom_fields');
                $staff->customFieldValues()->updateOrCreate($key, ['value' => $path]);

                if ($previous && $previous !== $path) {
                    \App\Support\Media::delete($previous);
                }
                continue;
            }

            $value = $request->input($input);

            // A file field with no new upload keeps whatever is already stored —
            // an empty file input must not wipe the existing document.
            if (($value === null || $value === '') && $field->type === 'file') {
                continue;
            }

            if ($value === null || $value === '') {
                $staff->customFieldValues()->where('custom_field_id', $field->id)->delete();
                continue;
            }

            $staff->customFieldValues()->updateOrCreate($key, ['value' => $value]);
        }
    }

    private function getValidationRules($userId = null): array
    {
        // E2: Safe null handling — ->first() can return null if staff record doesn't exist
        $staffId = $userId ? optional(Staff::where('user_id', $userId)->first())->id : null;
        $schoolId = Auth::user()->school_id;

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'role' => 'required|string|exists:roles,name',
            'staff_id_card' => ['required', 'string', 'max:255', Rule::unique('staff')->ignore($staffId)],
            'designation' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'nullable|date',
            'date_of_joining' => 'nullable|date',
            'address' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'marital_status' => 'nullable|string|max:255',
            'father_name' => 'nullable|string|max:255',
            'mother_name' => 'nullable|string|max:255',
            'qualification' => 'nullable|string|max:255',
            'work_experience' => 'nullable|string',
            'note' => 'nullable|string',
            'bank_account_title' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_branch_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:255',
            'bank_ifsc_code' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'linkedin_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'biometric_id' => ['nullable', 'string', 'max:50', Rule::unique('staff')->ignore($staffId)],

            // Phase 1 — Employment
            'employee_code' => ['nullable', 'string', 'max:100', Rule::unique('staff')->ignore($staffId)->where(fn ($q) => $q->where('school_id', $schoolId))],
            'employment_type' => 'nullable|in:full_time,part_time,contract,probation',
            'confirmation_date' => 'nullable|date',
            'reporting_manager_id' => ['nullable', 'integer', Rule::exists('staff', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)), Rule::notIn([$staffId])],

            // Phase 1 — Emergency & personal
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'blood_group' => 'nullable|string|max:10',

            // Phase 1 — Statutory IDs (labels are region-specific; kept as flexible strings)
            'pan_number' => 'nullable|string|max:50',
            'aadhaar_number' => 'nullable|string|max:50',
            'pf_number' => 'nullable|string|max:50',
            'esi_number' => 'nullable|string|max:50',
            'uan_number' => 'nullable|string|max:50',
            'tax_regime' => 'nullable|string|max:50',

            // Phase 1 — Lifecycle / separation
            'status' => 'nullable|in:active,on_leave,suspended,resigned,terminated',
            'exit_date' => 'nullable|date',
            'exit_reason' => 'nullable|string',
        ];
    }
}
