<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Notifications\TransportFeesNotification;
use App\Services\TransportFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StudentTransportController extends Controller
{
    protected TransportFeeService $transportFeeService;

    public function __construct(TransportFeeService $transportFeeService)
    {
        $this->transportFeeService = $transportFeeService;
    }

    /**
     * Assign a student to a specific route and stop.
     * Also auto-creates transport fee items if fare > 0.
     */
    public function store(Request $request, TransportRoute $route)
    {
        $validated = $request->validate([
            'student_id' => [
                'required',
                Rule::exists('students', 'id')->where('school_id', auth()->user()->school_id),
                Rule::unique('student_transports')->where(function ($query) {
                    return $query->where('school_id', auth()->user()->school_id);
                }),
            ],
            'route_stop_id' => [
                'required',
                Rule::exists('route_stops', 'id')->where('transport_route_id', $route->id),
            ],
        ], [
            'student_id.unique' => 'This student is already assigned to a transport route.',
        ]);

        try {
            $validated['school_id'] = auth()->user()->school_id;
            $validated['transport_route_id'] = $route->id;

            $assignment = StudentTransport::create($validated);

            // Auto-assign transport fees
            $student = Student::findOrFail($validated['student_id']);
            $stop = \App\Models\RouteStop::findOrFail($validated['route_stop_id']);

            $studentFee = $this->transportFeeService->assignTransportFee($student, $route, $stop);

            if ($studentFee) {
                $fare = ((float) $stop->fare > 0) ? (float) $stop->fare : (float) $route->fare;
                $school = auth()->user()->school;
                $symbol = $school->currency_symbol ?? '₹';

                // Notify the parent of the assigned transport fee. Fail-safe:
                // a notification error must never affect the assignment.
                $this->notifyTransportFee($student, $route->name ?? '', $stop->name ?? '', $fare, $symbol);

                return back()->with('success',
                    "Student assigned successfully. Transport fee of {$symbol}" . number_format($fare, 2) .
                    "/month created for {$studentFee->items()->count()} months."
                );
            }

            return back()->with('success', 'Student assigned to route successfully. No transport fee — fare is ₹0.');
        } catch (\Exception $e) {
            Log::error('Student Transport Assign Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to assign student: ' . $e->getMessage());
        }
    }

    /**
     * Dispatch the transport_fees notification to the student's parent account
     * (falling back to the student's own account).
     */
    private function notifyTransportFee(Student $student, string $routeName, string $stopName, float $fare, string $currency): void
    {
        try {
            $student->loadMissing(['parent.user', 'user']);

            $notifiable = null;
            if ($student->parent && $student->parent->user) {
                $notifiable = $student->parent->user;
            } elseif ($student->user) {
                $notifiable = $student->user;
            }

            if ($notifiable) {
                $notifiable->notify(new TransportFeesNotification($student, $routeName, $stopName, $fare, $currency));
            }
        } catch (\Throwable $e) {
            Log::error('[Transport] fee notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Remove a student's assignment from a route.
     * Also removes unpaid transport fee items.
     */
    public function destroy(StudentTransport $assignment)
    {
        if ($assignment->school_id !== auth()->user()->school_id) {
            abort(403);
        }

        try {
            $student = $assignment->student;

            // Attempt to remove transport fees first (will throw if payments exist)
            $this->transportFeeService->removeTransportFee($student);

            $assignment->delete();
            return back()->with('success', 'Student unassigned from route successfully. Unpaid transport fees removed.');
        } catch (\Exception $e) {
            Log::error('Student Transport Unassign Error: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Search for unassigned students for Select2.
     */
    public function select2Search(Request $request)
    {
        $searchTerm = $request->input('q', '');

        try {
            $students = Student::where('status', 'active')
                ->whereDoesntHave('transportAssignment')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('first_name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('last_name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('admission_no', 'like', '%' . $searchTerm . '%');
                })
                ->limit(10)
                ->get(['id', 'first_name', 'last_name', 'admission_no']);

            $results = $students->map(function ($student) {
                return [
                    'id' => $student->id,
                    'text' => "{$student->admission_no} - {$student->first_name} {$student->last_name}"
                ];
            });

            return response()->json([
                'results' => $results
            ]);
        } catch (\Exception $e) {
            Log::error('Student Search Error: ' . $e->getMessage());
            return response()->json(['results' => []]);
        }
    }
}
