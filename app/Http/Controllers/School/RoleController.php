<?php
namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Support\AdminMenuCache;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * These roles are hardcoded throughout the system (Dashboard, API, Blade views).
     * They MUST NOT be deleted or renamed, or the entire application will break.
     */
    protected const PROTECTED_ROLES = [
        'school_admin',
        'teacher',
        'accountant',
        'Accademic Master',
        'librarian',
        'receptionist',
    ];

    public function index()
    {
        $roles = Role::latest()->get();
        $protectedRoles = self::PROTECTED_ROLES;
        return view('school.roles.index', compact('roles', 'protectedRoles'));
    }

    public function create()
    {
        $permissions = Permission::all()->groupBy(function ($permission) {
            return explode('.', $permission->name)[0]; // Group by module (e.g., 'student', 'fees')
        });
        return view('school.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'required|array',
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->permissions);

        // A new role has no rows in role_menu_structure, so its sidebar is
        // derived from these permissions (RoleMenuPayload's fallback). That
        // payload is cached per role, so any permission change must invalidate it.
        AdminMenuCache::bump();

        return redirect()->route('school.roles.index')
            ->with('success', 'Role created successfully. Its menu is built from the permissions you selected — a superadmin can fine-tune the layout in Settings > Menu Builder.');
    }

    public function edit(Role $role)
    {
        $permissions = Permission::all()->groupBy(function ($permission) {
            return explode('.', $permission->name)[0];
        });
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $isProtected = in_array($role->name, self::PROTECTED_ROLES);
        return view('school.roles.edit', compact('role', 'permissions', 'rolePermissions', 'isProtected'));
    }

    public function update(Request $request, Role $role)
    {
        $isProtected = in_array($role->name, self::PROTECTED_ROLES);

        // Protected roles: permissions can be updated, but name cannot be changed
        if ($isProtected) {
            $request->validate([
                'permissions' => 'required|array',
            ]);
            // Ignore any name change attempt — keep the original name
            $role->syncPermissions($request->permissions);
        } else {
            $request->validate([
                'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
                'permissions' => 'required|array',
            ]);
            $role->update(['name' => $request->name]);
            $role->syncPermissions($request->permissions);
        }

        // Permission-derived sidebars are cached per role — see store().
        AdminMenuCache::bump();

        return redirect()->route('school.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        // CRITICAL: Block deletion of system roles
        if (in_array($role->name, self::PROTECTED_ROLES)) {
            return redirect()->route('school.roles.index')
                ->with('error', "The \"{$role->name}\" role is a system role and cannot be deleted. Removing it would break the application.");
        }

        // Check if any users are assigned to this role
        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            return redirect()->route('school.roles.index')
                ->with('error', "Cannot delete \"{$role->name}\" — {$usersCount} user(s) are still assigned to this role.");
        }

        $role->delete();
        return redirect()->route('school.roles.index')->with('success', 'Role deleted successfully.');
    }
}