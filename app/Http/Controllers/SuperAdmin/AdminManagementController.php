<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminManagementController extends Controller
{
    /**
     * Display a listing of the superadmin team members.
     */
    public function index(Request $request)
    {
        $query = User::where('user_type', 'superadmin')->withCount('managedSchools');

        // --- Role tab ---
        $role = $request->query('role');
        if ($role === 'root') {
            $query->where('is_restricted_admin', false);
        } elseif ($role === 'restricted') {
            $query->where('is_restricted_admin', true);
        } else {
            $role = 'all';
        }

        // --- Search on name / email ---
        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            });
        }

        // --- Sort ---
        match ($request->query('sort')) {
            'name_asc'  => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'newest'    => $query->latest(),
            'oldest'    => $query->oldest(),
            default     => $query->orderBy('is_restricted_admin', 'asc')->orderBy('name'),
        };

        $admins = $query->paginate(15)->withQueryString();

        $base = fn() => User::where('user_type', 'superadmin');
        $counts = [
            'all'        => $base()->count(),
            'root'       => $base()->where('is_restricted_admin', false)->count(),
            'restricted' => $base()->where('is_restricted_admin', true)->count(),
        ];

        return view('superadmin.team.index', compact('admins', 'counts', 'role'));
    }

    /**
     * Show the form for creating a new superadmin.
     */
    public function create()
    {
        $schools = School::orderBy('name')->get();
        return view('superadmin.team.create', compact('schools'));
    }

    /**
     * Store a newly created superadmin in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()],
            'is_restricted_admin' => ['required', 'boolean'],
            'schools' => ['required_if:is_restricted_admin,1', 'array'],
            'schools.*' => ['exists:schools,id'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'user_type' => 'superadmin',
            'is_restricted_admin' => $request->is_restricted_admin,
            'email_verified_at' => now(), // Auto-verify internal staff
        ]);

        if ($request->is_restricted_admin) {
            $user->managedSchools()->sync($request->schools);
        }

        return redirect()->route('superadmin.team.index')
            ->with('success', "Admin '{$user->name}' created successfully.");
    }

    /**
     * Show the form for editing the specified superadmin.
     */
    public function edit(User $team)
    {
        // Ensure we are only editing superadmins
        if ($team->user_type !== 'superadmin') {
            abort(404);
        }

        $schools = School::orderBy('name')->get();
        $assignedSchoolIds = $team->managedSchools()->pluck('schools.id')->toArray();
        $admin = $team;

        return view('superadmin.team.edit', compact('admin', 'schools', 'assignedSchoolIds'));
    }

    /**
     * Update the specified superadmin in storage.
     */
    public function update(Request $request, User $team)
    {
        if ($team->user_type !== 'superadmin') {
            abort(404);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $team->id],
            'password' => ['nullable', 'string', Password::min(8)->mixedCase()->numbers()],
            'is_restricted_admin' => ['required', 'boolean'],
            'schools' => ['required_if:is_restricted_admin,1', 'array'],
            'schools.*' => ['exists:schools,id'],
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'is_restricted_admin' => $request->is_restricted_admin,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $team->update($data);

        if ($request->is_restricted_admin) {
            $team->managedSchools()->sync($request->schools);
        } else {
            $team->managedSchools()->detach();
        }

        return redirect()->route('superadmin.team.index')
            ->with('success', "Admin '{$team->name}' updated successfully.");
    }

    /**
     * Remove the specified superadmin from storage.
     */
    public function destroy(User $team)
    {
        if ($team->user_type !== 'superadmin') {
            abort(404);
        }

        // Prevent self-deletion
        if ($team->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $name = $team->name;
        $team->delete();

        return redirect()->route('superadmin.team.index')
            ->with('success', "Admin '{$name}' has been removed.");
    }
}
