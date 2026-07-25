<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        // This view doesn't need to change, it's just a form.
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // We no longer need to validate plan_id from the user.
        ]);

        // --- THE CRITICAL FIX STARTS HERE ---

        try {
            // 1. Find the official Trial Plan. This plan MUST exist.
            $trialPlan = Plan::where('price_monthly', 0)->firstOrFail();
            
            $user = DB::transaction(function () use ($request, $trialPlan) {
                
                // 2. Create the school and ALWAYS assign the Trial Plan.
                $school = School::create([
                    'name' => $request->school_name,
                    'email' => $request->email,
                    'plan_id' => $trialPlan->id, // Assign the trial plan ID
                    'status' => 'active',
                    // Give them a 14-day trial period.
                    'subscription_ends_at' => now()->addDays(14), 
                ]);

                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'user_type' => 'school_admin',
                    'school_id' => $school->id,
                ]);

                // Assign the 'school_admin' role
                $adminRole = Role::where('name', 'school_admin')->first();
                if ($adminRole) {
                    $user->assignRole($adminRole);
                }

                return $user;
            });

            event(new Registered($user));
            Auth::login($user);

            // 3. ALWAYS redirect to the dashboard, as they are now on a valid trial.
            return redirect()->route('school.dashboard')->with('success', 'Welcome! Your 14-day free trial has started.');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // This happens if the Super Admin has not created a free/trial plan.
            return redirect()->route('home')->with('error', 'Registration is currently unavailable. Please contact support.');
        } catch (\Exception $e) {
            // Generic error handling
            \Illuminate\Support\Facades\Log::error('Registration failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'An unexpected error occurred during registration. Please try again.');
        }
    }
}