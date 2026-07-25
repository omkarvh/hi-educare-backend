<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\NotificationDeliverabilityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CommunicationHistoryController extends Controller
{
    private function getLogs($channel)
    {
        $studentId = Session::get('active_student_id');
        $schoolId = Auth::user()->school_id;

        return NotificationDeliverabilityLog::where('school_id', $schoolId)
            ->where(function ($q) use ($studentId) {
                $q->where(function ($sq) use ($studentId) {
                    $sq->where('notifiable_type', \App\Models\Student::class)
                       ->where('notifiable_id', $studentId);
                })->orWhere(function ($sq) {
                    $sq->where('notifiable_type', \App\Models\User::class)
                       ->where('notifiable_id', Auth::id());
                });
            })
            ->where('channel', $channel)
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    public function sms()
    {
        $logs = $this->getLogs('sms');
        return view('parent.communication.sms', compact('logs'));
    }

    public function email()
    {
        $logs = $this->getLogs('mail');
        return view('parent.communication.email', compact('logs'));
    }

    public function whatsapp()
    {
        $logs = $this->getLogs('whatsapp');
        return view('parent.communication.whatsapp', compact('logs'));
    }
}
