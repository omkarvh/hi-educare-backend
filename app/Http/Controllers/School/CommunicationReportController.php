<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\NotificationDeliverabilityLog;
use Illuminate\Http\Request;

class CommunicationReportController extends Controller
{
    /**
     * Display a listing of deliverability failures for the current school.
     */
    public function deliverabilityReport(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        if ($request->ajax()) {
            $query = NotificationDeliverabilityLog::where('school_id', $schoolId)
                ->with(['notifiable']);

            if ($request->has('channel_filter') && $request->channel_filter != 'all') {
                $query->where('channel', $request->channel_filter);
            }

            return datatables()->of($query)
                ->addColumn('date', function ($row) {
                    return $row->created_at->format('d M Y, h:i A');
                })
                ->addColumn('recipient', function ($row) {
                    if ($row->notifiable) {
                        $type = class_basename($row->notifiable_type);
                        $name = $row->notifiable->first_name ?? $row->notifiable->name ?? 'N/A';
                        return '<span class="badge badge-secondary">' . $type . '</span> ' . $name;
                    }
                    return '<span class="text-muted">Deleted Account</span>';
                })
                ->addColumn('notification_type', function ($row) {
                    $channelBadge = '';
                    if ($row->channel === 'mail') {
                        $channelBadge = '<span class="badge badge-info mb-1"><i class="fas fa-envelope"></i> Mail</span><br>';
                    } elseif ($row->channel === 'sms') {
                        $channelBadge = '<span class="badge badge-primary mb-1"><i class="fas fa-sms"></i> SMS</span><br>';
                    } elseif ($row->channel === 'whatsapp') {
                        $channelBadge = '<span class="badge badge-success mb-1"><i class="fab fa-whatsapp"></i> WhatsApp</span><br>';
                    }

                    return $channelBadge . '<small class="text-muted">' . (class_basename($row->notification_class) ?: 'General') . '</small>';
                })
                ->addColumn('status_badge', function ($row) {
                    if ($row->status === 'sent') {
                        return '<span class="badge badge-success px-2"><i class="fas fa-check"></i> SENT</span>';
                    }
                    return '<span class="badge badge-warning px-2"><i class="fas fa-exclamation-triangle"></i> SKIPPED</span>';
                })
                ->addColumn('details', function ($row) {
                    $messageBtn = '';
                    if ($row->message_content) {
                        $escapedContent = htmlspecialchars($row->message_content, ENT_QUOTES, 'UTF-8');
                        $escapedSubject = $row->subject ? htmlspecialchars($row->subject, ENT_QUOTES, 'UTF-8') : 'Message Content';
                        $messageBtn = '<button type="button" class="btn btn-xs btn-outline-info ml-2 view-msg-btn" data-subject="' . $escapedSubject . '" data-message="' . $escapedContent . '"><i class="fas fa-eye"></i> View</button>';
                    }

                    if ($row->status === 'skipped') {
                        return '<span class="text-danger font-weight-bold">' . $row->reason . '</span>' . $messageBtn;
                    }
                    return '<span class="text-muted small">' . $row->reason . '</span>' . $messageBtn;
                })
                ->rawColumns(['recipient', 'notification_type', 'status_badge', 'details'])
                ->make(true);
        }

        return view('school.reports.deliverability');
    }

    /**
     * Clear all communication logs for the current school.
     */
    public function clearDeliverabilityLog()
    {
        $schoolId = auth()->user()->school_id;

        NotificationDeliverabilityLog::where('school_id', $schoolId)->delete();

        return redirect()->back()->with('success', 'Communication log cleared successfully.');
    }
}
