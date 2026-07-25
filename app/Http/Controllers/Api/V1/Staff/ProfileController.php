<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Show the authenticated user's profile.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $user->load('school', 'staff');
        return response()->json([
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Get detailed profile specifically for the mobile app Staff Profile screen.
     */
    public function getDetailedProfile(Request $request)
    {
        $user = $request->user();
        $user->load('school');

        $staff = null;
        if (!$user->hasRole('school_admin')) {
            $staff = $user->staff()->first();
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first() ?? null,
                'avatar' => $user->hasRole('school_admin') ? $user->school?->logo_url : $staff?->photo_url,
                'school_name' => $user->school?->name ?? 'School Name',
                'school_logo' => $user->school?->logo_url,
            ],
            'staff' => $staff ? [
                'id' => $staff->id,
                'staff_id_card' => $staff->staff_id_card,
                'department' => $staff->department ?? 'N/A',
                'designation' => $staff->designation ?? 'N/A',
                'date_of_joining' => $staff->date_of_joining,
                'phone' => $staff->phone,
                'emergency_contact' => $staff->emergency_contact,
                'marital_status' => $staff->marital_status,
                'current_address' => $staff->current_address,
                'permanent_address' => $staff->permanent_address,
                'basic_salary' => $staff->basic_salary,
                // EXTENDED DATA //
                'gender' => $staff->gender ?? 'N/A',
                'date_of_birth' => $staff->date_of_birth,
                'father_name' => $staff->father_name ?? 'N/A',
                'mother_name' => $staff->mother_name ?? 'N/A',
                'qualification' => $staff->qualification ?? 'N/A',
                'work_experience' => $staff->work_experience ?? 'N/A',
                'note' => $staff->note ?? 'N/A',
                // NEW EMPLOYMENT DETAILS //
                'employee_code' => $staff->employee_code ?? 'N/A',
                'employment_type' => $staff->employment_type ?? 'N/A',
                'status' => $staff->status ?? 'N/A',
                'confirmation_date' => $staff->confirmation_date,
                'reporting_manager_id' => $staff->reporting_manager_id,
                // NEW EMERGENCY CONTACT DETAILS //
                'emergency_contact_name' => $staff->emergency_contact_name ?? 'N/A',
                'emergency_contact_phone' => $staff->emergency_contact_phone ?? 'N/A',
                'blood_group' => $staff->blood_group ?? 'N/A',
                // NEW STATUTORY IDs //
                'pan_number' => $staff->pan_number ?? 'N/A',
                'aadhaar_number' => $staff->aadhaar_number ?? 'N/A',
                'pf_number' => $staff->pf_number ?? 'N/A',
                'esi_number' => $staff->esi_number ?? 'N/A',
                'uan_number' => $staff->uan_number ?? 'N/A',
                // BANK DETAILS //
                'bank_account_title' => $staff->bank_account_title ?? 'N/A',
                'bank_name' => $staff->bank_name ?? 'N/A',
                'bank_branch_name' => $staff->bank_branch_name ?? 'N/A',
                'bank_account_number' => $staff->bank_account_number ?? 'N/A',
                'bank_ifsc_code' => $staff->bank_ifsc_code ?? 'N/A',
                // SOCIAL LINKS //
                'facebook_url' => $staff->facebook_url ?? 'N/A',
                'twitter_url' => $staff->twitter_url ?? 'N/A',
                'linkedin_url' => $staff->linkedin_url ?? 'N/A',
                'instagram_url' => $staff->instagram_url ?? 'N/A',
            ] : null,
        ]);
    }

    /**
     * Update the authenticated staff member's profile image.
     */
    public function updateImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = $request->user();
        
        if ($user->hasRole('school_admin')) {
             return response()->json(['message' => 'Admins update logo via web.'], 403);
        }

        $staff = $user->staff;
        if (!$staff) {
            return response()->json(['message' => 'Staff profile not found.'], 404);
        }

        if ($request->hasFile('image')) {
            // Delete old photo if exists
            if ($staff->photo) {
                Storage::disk('public')->delete($staff->photo);
            }

            $path = $request->file('image')->store('staff_photos', 'public');
            $staff->photo = $path;
            $staff->save();

            return response()->json([
                'message' => 'Profile image updated successfully.',
                'photo_url' => $staff->photo_url
            ]);
        }

        return response()->json(['message' => 'No image uploaded.'], 400);
    }

    /**
     * Update the user's password securely.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json(['message' => 'Password updated successfully.']);
    }
}