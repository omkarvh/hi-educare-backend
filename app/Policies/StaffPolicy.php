<?php

namespace App\Policies;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StaffPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Anyone with permission to view staff list can access the index page.
        return $user->can('hr.staff.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Staff $staff): bool
    {
        // Anyone with permission to view staff can see individual profiles.
        return $user->can('hr.staff.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only users with the 'manage' permission can create new staff.
        return $user->can('hr.staff.manage');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Staff $staff): bool
    {
        // Only users with the 'manage' permission can edit staff.
        return $user->can('hr.staff.manage');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function destroy(User $user, Staff $staff): bool
    {
        // Only users with the 'manage' permission can delete staff.
        return $user->can('hr.staff.manage');
    }

    /**
     * Determine whether the user can manage documents for the staff member.
     */
    public function manageDocuments(User $user, Staff $staff): bool
    {
        // Only users with the 'manage' permission can upload/delete documents.
        return $user->can('hr.staff.manage');
    }
}