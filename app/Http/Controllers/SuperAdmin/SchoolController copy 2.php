<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Models\FeeDeposit;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;  


class SchoolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $schools = School::with('plan')->latest()->paginate(1500);
        return view('superadmin.schools.index', compact('schools'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $plans = Plan::all();
        if ($plans->isEmpty()) {
            return redirect()->route('superadmin.plans.create')->with('error', 'Please create a subscription plan before adding a school.');
        }
        return view('superadmin.schools.create', compact('plans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            
            
            // Check uniqueness in BOTH 'users' table AND 'schools' table
            'admin_email' => [
                'required', 
                'string', 
                'email', 
                'max:255', 
                'unique:users,email', 
                'unique:schools,email'
            ],
            
            
            
            'plan_id' => ['required', 'exists:plans,id'],
            'subscription_type' => ['required', 'in:monthly,yearly'],
        ]);

        // =========================================================================
        // THE FIX STARTS HERE
        // =========================================================================

        // 1. Generate a plain-text password and store it in a variable.
        $plainPassword = Str::random(10); // Increased to 10 characters for better security

        $subscription_ends_at = ($request->subscription_type === 'monthly')
                                ? now()->addMonth()
                                : now()->addYear();

        $school = School::create([
            'name' => $request->school_name,
            'email' => $request->admin_email,
            'status' => 'active',
            'plan_id' => $request->plan_id,
            'subscription_ends_at' => $subscription_ends_at,
            'online_fee_payment_enabled' => false,
            'sms_notifications_enabled' => false,
        ]);

        $schoolAdmin = User::create([
            'name' => $request->admin_name,
            'email' => $request->admin_email,
            // 2. Use the variable to save the HASHED password.
            'password' => Hash::make($plainPassword),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
        ]);

        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole) {
            $schoolAdmin->assignRole($adminRole);
        }

        // 3. Create a detailed success message that INCLUDES the plain-text password.
        $successMessage = "School created successfully for {$request->school_name}.<br>" .
                          "<strong>Admin Email:</strong> {$request->admin_email}<br>" .
                          "<strong>Admin Password:</strong> <code id='admin-password'>{$plainPassword}</code>" .
                          "<button class='btn btn-sm btn-light ml-2' onclick='copyPassword()'><i class='fas fa-copy'></i> Copy</button>";

        return redirect()->route('superadmin.schools.index')->with('success', $successMessage);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(School $school)
    {
        $plans = Plan::all();
        return view('superadmin.schools.edit', compact('school', 'plans'));
    }

/**
     * Update the specified resource in storage.
     */
    public function update(Request $request, School $school)
    {
        // 1. Find the Admin User associated with this school first
        // We need this ID to ignore it during the unique validation check for the 'users' table
        $adminUser = $school->users()->where('user_type', 'school_admin')->first();
        $adminUserId = $adminUser ? $adminUser->id : null;

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            
            // THE FIX: Validate uniqueness on BOTH tables, ignoring the current IDs
            'email' => [
                'required', 
                'string', 
                'email', 
                'max:255', 
                'unique:schools,email,' . $school->id, // Ignore current school ID
                'unique:users,email,' . $adminUserId   // Ignore current user ID
            ],
            
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'plan_id' => ['required', 'exists:plans,id'],
            'subscription_ends_at' => ['nullable', 'date'],
            'online_fee_payment_enabled' => ['required', 'boolean'], 
            'sms_notifications_enabled' => ['required', 'boolean'],
        ]);

        // 2. Prepare School Data
        $data = [
            'name' => $request->name,
            'email' => $request->email, // This updates the schools table
            'status' => $request->status,
            'plan_id' => $request->plan_id,
            'subscription_ends_at' => $request->subscription_ends_at,
            'online_fee_payment_enabled' => $request->input('online_fee_payment_enabled', 0),
            'sms_notifications_enabled' => $request->input('sms_notifications_enabled', 0),
        ];
        
        // 3. Update the School Record
        $school->update($data);

        // 4. THE FIX: Update the associated Admin User Record
        if ($adminUser) {
            $adminUser->update([
                'email' => $request->email,
                // Optional: If you want to sync the user name with school name, uncomment below
                // 'name' => $request->name 
            ]);
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School details and Admin login updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(School $school)
    {
        // First, manually set the foreign key to null to break the integrity constraint.
        if ($school->fee_receipt_template_id) {
            $school->fee_receipt_template_id = null;
            $school->save();
        }

        // Now, the school and all its related data (via ON DELETE CASCADE) can be deleted.
        $school->delete();

        return redirect()->route('superadmin.schools.index')->with('success', 'School deleted successfully!');
    }

    public function analytics(School $school)
    {
        $school->load('plan');

        // --- Basic KPIs ---
        $studentCount = $school->students()->count();
        $staffCount = $school->staff()->count();

        // --- Storage Calculation with Breakdown ---
        // WARNING: This can be slow. Consider caching this result.
        $storageBreakdown = [];
        $directories = [
            'student_photos' => 'Student Photos',
            'student_documents' => 'Student Docs',
            'staff_photos' => 'Staff Photos',
            'staff_documents' => 'Staff Docs',
            'logos' => 'Logos',
            'homework_attachments' => 'Homework',
            // Add other relevant directories here
        ];

        foreach ($directories as $dir => $label) {
            $path = storage_path("app/public/{$dir}");
            if (!File::exists($path)) continue;

            // Simplified logic: for school-specific directories, sum all files.
            // This assumes a structure like storage/app/public/student_documents/{student_id}/*
            // You may need to refine this based on your exact file storage logic.
            $files = File::allFiles($path);
            $size = 0;
            foreach ($files as $file) {
                // This is a simplified check. A more robust way is to link files to schools in the DB.
                 if ($school->students()->whereHas('documents', fn($q) => $q->where('file_path', 'like', '%'.$file->getFilename().'%'))->exists() ||
                    $school->staff()->whereHas('documents', fn($q) => $q->where('file_path', 'like', '%'.$file->getFilename().'%'))->exists() ||
                    Str::contains($file->getFilename(), 'school_'.$school->id) || Str::contains($school->logo, $file->getFilename())) {
                     $size += $file->getSize();
                 }
            }
            if ($size > 0) {
                 $storageBreakdown[$label] = round($size / 1024 / 1024, 2);
            }
        }
        $storageUsedMB = array_sum($storageBreakdown);

        // --- NEW: Setup Status Checklist ---
        $setupStatus = [
            'academic_session' => $school->academicSessions()->where('is_current', true)->exists(),
            'classes_sections' => $school->schoolClasses()->whereHas('sections')->exists(),
            'subjects' => $school->subjects()->exists(),
            'payment_gateway' => $school->gateways()->where('school_gateway.is_active', true)->exists(),
            'fees_assigned' => $school->studentFees()->exists(),
        ];
        
        // --- NEW: User Breakdown Data ---
        $userBreakdown = $school->users()
            ->select('user_type', DB::raw('count(*) as count'))
            ->groupBy('user_type')
            ->get()->pluck('count', 'user_type');

        // --- NEW: Student Growth Chart Data (Last 12 Months) ---
        // (This logic is already good, no changes needed)
        $studentGrowth = $school->students()
            ->select(DB::raw('count(id) as `count`'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"))
            ->where('created_at', '>=', now()->subYear())
            ->groupBy('month')->get()->pluck('count', 'month');
        $studentLabels = []; $studentData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $studentLabels[] = now()->subMonths($i)->format('M Y');
            $studentData[] = $studentGrowth[$month] ?? 0;
        }

        // --- NEW: Fee Collection Chart Data (Last 12 Months) ---
        // (This logic is also fine, no changes needed)
        $feeCollection = FeeDeposit::where('school_id', $school->id)
            ->select(DB::raw('sum(amount) as `total`'), DB::raw("DATE_FORMAT(payment_date, '%Y-%m') as month"))
            ->where('payment_date', '>=', now()->subYear())
            ->groupBy('month')->get()->pluck('total', 'month');
        $feeLabels = []; $feeData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $feeLabels[] = now()->subMonths($i)->format('M Y');
            $feeData[] = $feeCollection[$month] ?? 0;
        }
        
        // --- NEW: Calendar Events ---
        $studentClassIds = $school->schoolClasses()->pluck('id');
        $events = Event::where('school_id', $school->id)
            ->where(function($query) use ($studentClassIds) {
                $query->whereNull('eventable_id') // School-wide events
                      ->orWhere(function($q) use ($studentClassIds) {
                          $q->where('eventable_type', \App\Models\SchoolClass::class)
                            ->whereIn('eventable_id', $studentClassIds);
                      });
            })->get();

        $calendarEvents = $events->map(function ($event) {
            return [
                'title' => $event->title,
                'start' => $event->start_date->format('Y-m-d'),
                'end' => $event->end_date->addDay()->format('Y-m-d'),
                'backgroundColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
                'borderColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
            ];
        });

        return view('superadmin.schools.analytics', compact(
            'school', 'studentCount', 'staffCount', 'storageUsedMB', 'storageBreakdown',
            'setupStatus', 'userBreakdown',
            'studentLabels', 'studentData',
            'feeLabels', 'feeData',
            'calendarEvents'
        ));
    }

    /**
     * Regenerate the password for a school's admin user.
     */
    public function regeneratePassword(School $school)
    {
        // Find the admin user associated with this school
        $adminUser = $school->users()->where('user_type', 'school_admin')->first();

        // Handle case where admin user might not be found
        if (!$adminUser) {
            return redirect()->back()->with('error', 'Could not find an admin user for this school. Cannot regenerate password.');
        }

        // Generate a new secure, random password
        $newPassword = Str::random(10);

        // Update the user's record with the new hashed password
        $adminUser->password = Hash::make($newPassword);
        $adminUser->save();

        // Prepare a clear success message with the new credentials
        $successMessage = "New password generated for {$school->name}.<br>" .
                          "<strong>Admin Email:</strong> {$adminUser->email}<br>" .
                          "<strong>New Password:</strong> <code id='admin-password'>{$newPassword}</code>" .
                          "<button class='btn btn-sm btn-light ml-2' onclick='copyPassword()'><i class='fas fa-copy'></i> Copy</button>";

        // Redirect back to the schools list with the success message
        return redirect()->route('superadmin.schools.index')->with('success', $successMessage);
    }


}