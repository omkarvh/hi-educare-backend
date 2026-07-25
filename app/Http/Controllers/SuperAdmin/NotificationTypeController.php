<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\NotificationType;
use Illuminate\Http\Request;

class NotificationTypeController extends Controller
{
    /**
     * Display a listing of the notification types.
     */
    public function index()
    {
        $notificationTypes = NotificationType::latest()->get();
        return view('superadmin.notification-types.index', compact('notificationTypes'));
    }

    /**
     * Show the form for creating a new notification type.
     */
    public function create()
    {
        return view('superadmin.notification-types.create');
    }

    /**
     * Store a newly created notification type in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:notification_types,name|regex:/^[a-z_]+$/',
            'description' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        NotificationType::create($request->all());

        return redirect()->route('superadmin.notification-types.index')
            ->with('success', 'Notification Type created successfully.');
    }

    /**
     * Display the specified resource.
     * We don't need a dedicated show page, so we redirect to edit.
     */
    public function show(NotificationType $notificationType)
    {
        return redirect()->route('superadmin.notification-types.edit', $notificationType);
    }

    /**
     * Show the form for editing the specified notification type.
     */
    public function edit(NotificationType $notificationType)
    {
        return view('superadmin.notification-types.edit', compact('notificationType'));
    }

    /**
     * Update the specified notification type in storage.
     */
    public function update(Request $request, NotificationType $notificationType)
    {
        $request->validate([
            'name' => 'required|string|unique:notification_types,name,' . $notificationType->id . '|regex:/^[a-z_]+$/',
            'description' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $notificationType->update($request->all());

        return redirect()->route('superadmin.notification-types.index')
            ->with('success', 'Notification Type updated successfully.');
    }

    /**
     * Remove the specified notification type from storage.
     */
    public function destroy(NotificationType $notificationType)
    {
        // Add logic here to check if the type is in use by schools before deleting
        $notificationType->delete();

        return redirect()->route('superadmin.notification-types.index')
            ->with('success', 'Notification Type deleted successfully.');
    }

    /**
     * Toggle the active status of the notification type.
     */
    public function toggleStatus(NotificationType $notificationType)
    {
        $notificationType->update([
            'is_active' => !$notificationType->is_active
        ]);

        $status = $notificationType->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "Notification Type successfully {$status}.");
    }
}
