<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class SchoolScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // 1. Static Recursion Guard: Prevent infinite loops if scoping triggers more queries
        static $isScoping = false;
        if ($isScoping) {
            return;
        }

        $isScoping = true;

        try {
            if (!Auth::check()) {
                return;
            }

            $user = Auth::user();

            // 2. Superadmin Scoping Logic
            if ($user->user_type === 'superadmin') {
                
                // If the superadmin is restricted to specific schools
                if ($user->is_restricted_admin) {
                    // Memoize the school IDs for the remainder of the request
                    static $scopedIds = null;
                    if ($scopedIds === null) {
                        $scopedIds = $user->managedSchools()->pluck('schools.id')->toArray();
                    }

                    // 2a. Determine which column to use for scoping
                    $column = ($model instanceof \App\Models\School) ? 'id' : 'school_id';

                    // 2b. Apply Scoping with Self-Exemption for User model
                    // This prevents the redirect loop by ensuring a restricted superadmin
                    // can always retrieve their own account record.
                    $builder->where(function($q) use ($model, $column, $scopedIds, $user) {
                        $q->whereIn($model->getTable() . '.' . $column, $scopedIds);
                        
                        if ($model instanceof \App\Models\User) {
                            $q->orWhere($model->getTable() . '.id', $user->id);
                        }
                    });
                }
                
                // Otherwise (Root Admin): No filter applied, sees everything.
                return;
            }

            // 3. Standard School-level Scoping (School Admin, Staff, Student, Parent)
            if ($user->school_id) {
                $column = ($model instanceof \App\Models\School) ? 'id' : 'school_id';
                $builder->where($model->getTable() . '.' . $column, $user->school_id);
            }
        } finally {
            $isScoping = false;
        }
    }
}
