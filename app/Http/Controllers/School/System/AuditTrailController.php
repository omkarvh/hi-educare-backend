<?php

namespace App\Http\Controllers\School\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;
use Yajra\DataTables\Facades\DataTables;

class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $audits = Audit::with('user')
                ->where('school_id', auth()->user()->school_id)
                ->orderBy('created_at', 'desc');

            return DataTables::of($audits)
                ->addColumn('user', fn($audit) => $audit->user->name ?? 'System')
                ->editColumn('event', function ($audit) {
                    $colors = ['created' => 'success', 'updated' => 'primary', 'deleted' => 'danger'];
                    return '<span class="badge badge-' . ($colors[$audit->event] ?? 'secondary') . '">' . ucfirst($audit->event) . '</span>';
                })
                ->addColumn('platform', fn($audit) => 'Web')

                ->addColumn('message', function (Audit $audit) {
                    $model = Str::afterLast($audit->auditable_type, '\\');
                    $html = "<div class='audit-message-main'>User {$audit->event} a <strong>{$model}</strong> record (ID: {$audit->auditable_id}).</div>";
                    $changesHtml = '<ul class="audit-changes-list list-unstyled mb-0 mt-1">';
                    $hasChanges = false;

                    // Values are user-controlled data (names, remarks, …): always
                    // escape, keep long values readable, render arrays/bools/nulls
                    // in plain language.
                    $format = function ($value) {
                        if ($value === null || $value === '') {
                            return '<em>empty</em>';
                        }
                        if (is_bool($value)) {
                            return $value ? 'Yes' : 'No';
                        }
                        if (is_array($value)) {
                            $value = json_encode($value);
                        }
                        return '<span class="audit-value">' . e(Str::limit((string) $value, 80)) . '</span>';
                    };

                    // Only show details for 'updated' and 'deleted' events
                    if ($audit->event === 'updated') {
                        foreach ($audit->new_values as $attribute => $newValue) {
                            $oldValue = $audit->old_values[$attribute] ?? null;
                            if ($oldValue != $newValue) {
                                $hasChanges = true;
                                $attributeFormatted = Str::title(str_replace('_', ' ', $attribute));
                                $changesHtml .= "<li>Changed <strong>{$attributeFormatted}</strong> from " . $format($oldValue) . ' to ' . $format($newValue) . '</li>';
                            }
                        }
                    } elseif ($audit->event === 'deleted') {
                        foreach ($audit->old_values as $attribute => $value) {
                            $hasChanges = true;
                            $attributeFormatted = Str::title(str_replace('_', ' ', $attribute));
                            $changesHtml .= "<li><strong>{$attributeFormatted}</strong> was " . $format($value) . '</li>';
                        }
                    }

                    // For 'created' events, we will show no extra details by default.

                    $changesHtml .= '</ul>';
                    return $hasChanges ? $html . $changesHtml : $html;
                })
                ->editColumn('created_at', fn($audit) => $audit->created_at->format('d M, Y h:i A'))
                ->rawColumns(['event', 'message'])
                ->make(true);
        }

        return view('school.system.audit-trail.index');
    }

    public function destroy()
    {
        // Route enforces permission:system.audit_trail.clear.
        // MUST stay scoped to the admin's own school — truncate() here would
        // wipe every school's audit history across the whole platform.
        Audit::where('school_id', auth()->user()->school_id)->delete();

        return redirect()->route('school.audit-trail.index')->with('success', 'Audit trail has been cleared successfully.');
    }
}
