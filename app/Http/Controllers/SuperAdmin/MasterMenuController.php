<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;

class MasterMenuController extends Controller
{
    /**
     * Display the menu builder interface.
     */
    public function index()
    {
        $paletteItems = MasterMenuItem::orderBy('name')->get();
        
        $roleNames = Role::where('guard_name', 'web')
            ->where('name', '!=', 'superadmin')
            ->distinct()
            ->pluck('name');
            
        $roles = Role::whereIn('name', $roleNames)->get()->unique('name');

        return view('superadmin.mastermenu.builder', compact('paletteItems', 'roles'));
    }

public function getStructureForRole(Role $role)
{
    Log::info("getStructureForRole: Fetching menu for Role ID: {$role->id}");

    $structure = RoleMenuStructure::with([
        'menuItem', // Loads MasterMenuItem for the current item
        'children' => function ($query) use ($role) {
            $query->where('role_id', $role->id) // Filters first-level children by role_id
                  ->orderBy('order')
                  ->with([
                      'menuItem', // Loads MasterMenuItem for first-level children
                      'children' => function ($subQuery) use ($role) {
                          $subQuery->where('role_id', $role->id) // Filters second-level children by role_id
                                   ->orderBy('order')
                                   ->with('menuItem'); // Loads MasterMenuItem for second-level children
                      }
                  ]);
        }
    ])
    ->where('role_id', $role->id)       // Filters top-level items by role_id
    ->whereNull('parent_id')            // Only gets top-level items
    ->orderBy('order')
    ->get();
        
    return response()->json($structure);
}

    /**
     * Save the new menu structure for a given role from an AJAX request.
     */
    public function saveStructureForRole(Request $request, $roleId)
    {
        // Start of the function log
        Log::info("--- Starting Menu Save for Role ID: {$roleId} ---");

        $request->validate(['structure' => 'required|json']);
        
        $role = Role::findById($roleId, 'web'); 
        if (!$role) {
            Log::error("Save failed: Role with ID {$roleId} not found.");
            return response()->json(['message' => 'Role not found.'], 404);
        }

        Log::info("Found Role: {$role->name} (ID: {$role->id})");

        $structure = json_decode($request->input('structure'), true);
        Log::info("Received structure from frontend:", $structure);

        try {
            DB::transaction(function () use ($role, $structure) {
                Log::info("Inside DB Transaction. Deleting old menu for Role ID: {$role->id}");
                $deletedCount = RoleMenuStructure::where('role_id', $role->id)->delete();
                Log::info("Deleted {$deletedCount} old menu entries.");
                
                if (!empty($structure)) {
                    Log::info("Starting recursive save...");
                    $this->saveStructureRecursive($role->id, $structure);
                    Log::info("Recursive save finished.");
                } else {
                    Log::info("Structure is empty. Nothing to save.");
                }
            });
        } catch (\Exception $e) {
            // If anything goes wrong in the transaction, log the error
            Log::error("!!! MENU SAVE FAILED !!! An exception occurred for Role ID: {$role->id}");
            Log::error($e->getMessage());
            Log::error($e->getTraceAsString()); // Full stack trace

            return response()->json(['message' => 'An internal error occurred while saving. Please check the logs.'], 500);
        }

        Log::info("--- Menu Save for Role ID: {$roleId} completed successfully ---");

        return response()->json(['message' => 'Menu for ' . $role->name . ' saved successfully!']);
    }


    /**
     * Copies the entire menu structure from a source role to a target role.
     */
    public function copyStructure(Request $request, Role $targetRole)
    {
        $request->validate(['source_role_id' => 'required|exists:roles,id']);
        $sourceRole = Role::findById($request->input('source_role_id'));

        $sourceStructure = RoleMenuStructure::where('role_id', $sourceRole->id)
            ->orderBy('parent_id', 'asc')->orderBy('order', 'asc')
            ->get();

        if ($sourceStructure->isEmpty()) {
            return response()->json(['message' => 'Source role has no menu to copy.'], 422);
        }

        DB::transaction(function () use ($targetRole, $sourceStructure) {
            RoleMenuStructure::where('role_id', $targetRole->id)->delete();
            
            $idMapping = []; 

            foreach ($sourceStructure as $item) {
                $newParentId = $item->parent_id ? ($idMapping[$item->parent_id] ?? null) : null;

                $newItem = RoleMenuStructure::create([
                    'role_id'             => $targetRole->id,
                    'master_menu_item_id' => $item->master_menu_item_id,
                    'parent_id'           => $newParentId,
                    'order'               => $item->order,
                ]);

                $idMapping[$item->id] = $newItem->id;
            }
        });

        //Cache::forget("menu_structure_for_role_{$targetRole->id}");

        return response()->json([
            'message' => "Menu from {$sourceRole->name} copied to {$targetRole->name} successfully!"
        ]);
    }
    
    /**
     * A helper function to recursively save the nested menu structure.
     */
    private function saveStructureRecursive($roleId, array $items, $parentId = null): void
    {
        foreach ($items as $index => $item) {
            Log::info("Saving item '{$item['id']}' with parent '{$parentId}' and order " . ($index + 1));
            
            $newItem = RoleMenuStructure::create([
                'role_id' => $roleId,
                'master_menu_item_id' => $item['id'],
                'parent_id' => $parentId,
                'order' => $index + 1,
            ]);

            if (isset($item['children']) && !empty($item['children'])) {
                $this->saveStructureRecursive($roleId, $item['children'], $newItem->id);
            }
        }
    }

}