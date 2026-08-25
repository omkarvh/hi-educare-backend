<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    public function index()
    {
        return view('school.events.index');
    }

    public function getData()
    {
        $events = Event::with('eventable')
            ->where('school_id', Auth::user()->school_id);

        return DataTables::of($events)
            ->addIndexColumn() // DT_RowIndex — the "#" counter column.
            ->addColumn('type_badge', function ($event) {
                if ($event->type == 'holiday') {
                    $label = match($event->applies_to) {
                        'students_only' => 'Holiday (Students)',
                        'staff_only' => 'Holiday (Staff)',
                        default => 'Holiday (All)',
                    };
                    return '<span class="tpl-chip is-red">' . $label . '</span>';
                } else {
                    return '<span class="tpl-chip is-blue">Event</span>';
                }
            })
            ->addColumn('audience', function ($event) {
                if ($event->eventable_type == \App\Models\SchoolClass::class && $event->eventable) {
                    return '<span class="tpl-chip is-green">Class: ' . e($event->eventable->name) . '</span>';
                } else {
                    return '<span class="tpl-chip is-indigo">Entire School</span>';
                }
            })
            ->editColumn('start_date', function ($event) {
                return $event->start_date->format('d M, Y');
            })
            ->editColumn('end_date', function ($event) {
                return $event->end_date->format('d M, Y');
            })
            ->addColumn('actions', function ($event) {
                $editUrl = route('school.events.edit', $event);
                $deleteUrl = route('school.events.destroy', $event);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <a href="' . $editUrl . '" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline m-0" onsubmit="return confirm(\'Are you sure you want to delete this entry?\');">
                        ' . $csrf . '
                        ' . $method . '
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                ';
            })
            ->addColumn('social', function ($event) {
                $posted = $event->social_posted_to;
                if (empty($posted)) return '';
                $badges = '';
                if (!empty($posted['facebook'])) {
                    $badges .= '<span class="tpl-chip is-blue mr-1" title="Posted to Facebook"><i class="fab fa-facebook-f"></i></span>';
                }
                if (!empty($posted['instagram'])) {
                    $badges .= '<span class="tpl-chip is-violet" title="Posted to Instagram"><i class="fab fa-instagram"></i></span>';
                }
                return $badges;
            })
            ->rawColumns(['type_badge', 'audience', 'actions', 'social'])
            ->make(true);
    }

    public function create()
    {
        $classes = SchoolClass::orderedByLevel()->get();
        return view('school.events.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:event,holiday',
            'applies_to' => 'nullable|in:all,students_only,staff_only',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'audience_type' => 'required|in:all,class',
            'class_id' => ['nullable', 'required_if:audience_type,class', Rule::exists('school_classes', 'id')->where('school_id', Auth::user()->school_id)],
            'description' => 'nullable|string',
        ]);

        $data = $request->only('title', 'type', 'start_date', 'end_date', 'description');
        $data['applies_to'] = $request->type === 'holiday'
            ? ($request->applies_to ?? 'all')
            : 'all';

        if ($request->audience_type === 'class') {
            $data['eventable_id'] = $request->class_id;
            $data['eventable_type'] = SchoolClass::class;
        }

        Event::create($data);

        // --- Social Media Autopost ---
        if ($request->has('post_to_facebook') || $request->has('post_to_instagram')) {
            $school = Auth::user()->school;
            $event = Event::where('school_id', $school->id)->latest()->first();
            $typeEmoji = $request->type === 'holiday' ? '🎉' : '📅';
            $socialMessage = "{$typeEmoji} {$request->title}\n\n"
                . ($request->description ?? '') . "\n\n"
                . "📆 " . \Carbon\Carbon::parse($request->start_date)->format('d M Y')
                . " — " . \Carbon\Carbon::parse($request->end_date)->format('d M Y') . "\n"
                . "🏫 " . ($school->name ?? '');

            $fbResult = false;
            $igResult = false;
            $service = app(\App\Services\SocialMediaService::class);

            if ($request->has('post_to_facebook')) {
                $fbResult = $service->postToFacebook($school, $socialMessage);
            }
            if ($request->has('post_to_instagram')) {
                $igResult = $service->postToInstagram($school, $socialMessage, '');
            }

            if ($event) {
                $event->update(['social_posted_to' => [
                    'facebook'  => $fbResult,
                    'instagram' => $igResult,
                ]]);
            }
        }

        return redirect()->route('school.events.index')->with('success', 'Event created successfully.');
    }

    public function edit(Event $event)
    {
        // Defense-in-depth: verify event belongs to current school
        if ($event->school_id !== Auth::user()->school_id) {
            abort(403, 'Unauthorized action.');
        }
        $classes = SchoolClass::orderedByLevel()->get();
        return view('school.events.edit', compact('event', 'classes'));
    }

    public function update(Request $request, Event $event)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:event,holiday',
            'applies_to' => 'nullable|in:all,students_only,staff_only',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'audience_type' => 'required|in:all,class',
            'class_id' => ['nullable', 'required_if:audience_type,class', Rule::exists('school_classes', 'id')->where('school_id', Auth::user()->school_id)],
            'description' => 'nullable|string',
        ]);

        $data = $request->only('title', 'type', 'start_date', 'end_date', 'description');
        $data['applies_to'] = $request->type === 'holiday'
            ? ($request->applies_to ?? 'all')
            : 'all';

        $data['eventable_id'] = null;
        $data['eventable_type'] = null;

        if ($request->audience_type === 'class') {
            $data['eventable_id'] = $request->class_id;
            $data['eventable_type'] = SchoolClass::class;
        }

        $event->update($data);

        return redirect()->route('school.events.index')->with('success', 'Event updated successfully.');
    }

    public function destroy(Event $event)
    {
        // Defense-in-depth: verify event belongs to current school
        if ($event->school_id !== Auth::user()->school_id) {
            abort(403, 'Unauthorized action.');
        }
        $event->delete();
        return back()->with('success', 'Event deleted successfully.');
    }
}
