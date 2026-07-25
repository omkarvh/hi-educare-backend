<?php

namespace App\Http\Controllers\Concerns;

trait HasResourcePermissions
{
    /**
     * Intelligently apply permission middleware to a resource controller.
     *
     * @param string $permission The full permission string (e.g., 'academics.subject.manage')
     * OR the base resource name for granular permissions (e.g., 'student').
     */
    protected function applyResourcePermissions(string $permission)
    {
        $permissionMap = [];

        // Heuristic: If the string contains a dot '.', we assume it's a full permission
        // string that should be applied to all actions (the simple case).
        if (str_contains($permission, '.')) {
            $permissionMap = [
                'index|show|create|store|edit|update|destroy' => $permission,
            ];
        } 
        // Otherwise, we assume it's a base name for granular permissions (the complex case).
        else {
            $baseName = $permission;
            // This map is more explicit and reliable, just like your original working version.
            $permissionMap = [
                'index'        => "{$baseName}.list.view",
                'show'         => "{$baseName}.profile.view",
                'create|store' => "{$baseName}.admission.create",
                'edit|update'  => "{$baseName}.profile.edit",
                'destroy'      => "{$baseName}.profile.delete",
            ];
        }

        // Apply the middleware using the generated map
        foreach ($permissionMap as $methods => $perm) {
            $this->middleware("permission:{$perm}", ['only' => explode('|', $methods)]);
        }
    }
}