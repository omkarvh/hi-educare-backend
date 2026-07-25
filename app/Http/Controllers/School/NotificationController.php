<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display a listing of notifications.
     */
    public function index()
    {
        $user = Auth::user();
        $notifications = $user->notifications()->paginate(20);

        // The topbar bell merges system notifications + pending leave approvals,
        // so surface the same actionable leave count here — otherwise a user who
        // saw "Pending Leave Requests" in the bell wouldn't find them on this page.
        $pendingLeaveCount = $user->can('hr.leave.approve')
            ? LeaveRequest::where('status', 'pending')->where('school_id', $user->school_id)->count()
            : 0;

        return view('school.notifications.index', compact('notifications', 'pendingLeaveCount'));
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        if (request()->ajax()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
