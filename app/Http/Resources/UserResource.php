<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $rawPermissions = $this->getAllPermissions()->pluck('name')->toArray();
        $filteredPermissions = [];
        $school = $this->school;

        if ($school) {
            foreach ($rawPermissions as $permission) {
                $prefix = explode('.', $permission)[0];
                // If the permission prefix matches an optional module, check if it's enabled
                if (array_key_exists($prefix, config('modules', []))) {
                    if ($school->isModuleEnabled($prefix)) {
                        $filteredPermissions[] = $permission;
                    }
                } else {
                    // Core permissions or permissions not directly mapping to an optional module
                    $filteredPermissions[] = $permission;
                }
            }
        } else {
            $filteredPermissions = $rawPermissions;
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'user_type' => $this->user_type,
            'role' => $this->getRoleNames()->first() ?? null,
            'permissions' => $filteredPermissions,
            'school_name' => $school?->name,
            // This logic correctly handles both admins and staff
            'profile_photo_url' => $this->hasRole('school_admin') ? $school?->logo_url : $this->staff?->photo_url,
        ];
    }
}