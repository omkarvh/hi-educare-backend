<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Notifications\LoginCredentialNotification;
use App\Services\Student\BulkCredentialService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Bulk provisioning, export and delivery of student/parent portal credentials.
 * Solves the "I imported 1000 students and now have to send passwords one by one"
 * problem. See App\Services\Student\BulkCredentialService for the design notes.
 */
class BulkCredentialController extends Controller
{
    public function __construct(private BulkCredentialService $service)
    {
    }

    /**
     * Download credential slips (PDF) or a spreadsheet (CSV).
     */
    public function export(Request $request)
    {
        $data = $this->validated($request, [
            'format' => 'required|in:pdf,csv',
        ]);

        [$school, $rows, $stats] = $this->collect($data);

        if (empty($rows)) {
            return back()->with('warning', 'No matching students to export. If you targeted students who have already logged in, enable "Include everyone" or "Force reset".');
        }

        $filename = 'credentials-' . now()->format('Y-m-d-His');

        if ($data['format'] === 'csv') {
            return $this->csv($rows, $data['who'], $filename);
        }

        $pdf = Pdf::loadView('school.student.credentials.pdf', [
            'school' => $school,
            'rows'   => $rows,
            'who'    => $data['who'],
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename . '.pdf');
    }

    /**
     * Send credentials to students/parents over email/SMS/WhatsApp.
     */
    public function send(Request $request)
    {
        $data = $this->validated($request, [
            'channel' => 'required|in:all,email,sms,whatsapp',
        ]);

        [$school, $rows, $stats, $students] = $this->collect($data, withModels: true);

        // Only students that actually produced a deliverable password get a message.
        $sendable = collect($rows)->filter(
            fn ($r) => ($r['student']['password'] ?? null) || ($r['parent']['password'] ?? null)
        );

        if ($sendable->isEmpty()) {
            return back()->with('warning', 'Nothing to send — the selected students had no resettable credentials.');
        }

        $studentsById = $students->keyBy('admission_no');
        $channel = $data['channel'];

        // Defer delivery until after the response so a slow/dead SMTP host or a large
        // batch never blocks the admin's request. Chunked to keep memory flat.
        $payloads = $sendable->map(function ($r) {
            $creds = [];
            if (($r['student']['password'] ?? null)) {
                $creds['student'] = ['username' => $r['student']['username'], 'password' => $r['student']['password']];
            }
            if (($r['parent']['password'] ?? null)) {
                $creds['parent'] = ['username' => $r['parent']['username'], 'password' => $r['parent']['password']];
            }
            return ['admission_no' => $r['admission_no'], 'creds' => $creds];
        })->values()->all();

        app()->terminating(function () use ($payloads, $studentsById, $channel) {
            foreach ($payloads as $p) {
                $student = $studentsById->get($p['admission_no']);
                if (! $student || empty($p['creds'])) {
                    continue;
                }
                try {
                    $student->notify(new LoginCredentialNotification($student, $p['creds'], $channel));
                } catch (\Throwable $e) {
                    Log::error('Bulk credential send failed for admission ' . $p['admission_no'] . ': ' . $e->getMessage());
                }
            }
        });

        return back()->with('success', "Queued credentials for {$sendable->count()} student(s) via {$channel}. Delivery runs in the background.");
    }

    /**
     * Shared validation + selection + row building for export and send.
     *
     * @return array{0: \App\Models\School, 1: array, 2: array, 3?: \Illuminate\Support\Collection}
     */
    protected function collect(array $data, bool $withModels = false): array
    {
        $school = Auth::user()->school;
        $sessionId = optional($school->currentSession())->id;

        $students = $this->service->resolveStudents($school, $sessionId, [
            'scope'    => $data['scope'],
            'ids'      => $data['ids'] ?? [],
            'class_id' => $data['class_id'] ?? null,
        ]);

        $built = $this->service->buildRows($school, $students, [
            'who'         => $data['who'],
            'only_new'    => (bool) ($data['only_new'] ?? true),
            'force_reset' => (bool) ($data['force_reset'] ?? false),
        ]);

        return $withModels
            ? [$school, $built['rows'], $built['stats'], $students]
            : [$school, $built['rows'], $built['stats']];
    }

    /**
     * Common request validation for both endpoints.
     */
    protected function validated(Request $request, array $extra): array
    {
        return $request->validate(array_merge([
            'scope'       => 'required|in:selected,class,all',
            'ids'         => 'nullable|array',
            'ids.*'       => 'integer',
            'class_id'    => 'nullable|integer',
            'who'         => 'required|in:student,parent,both',
            'only_new'    => 'nullable|boolean',
            'force_reset' => 'nullable|boolean',
        ], $extra));
    }

    /**
     * Stream a CSV that opens cleanly in Excel (BOM for UTF-8).
     */
    protected function csv(array $rows, string $who, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
        ];

        $columns = ['Admission No', 'Name', 'Class'];
        if ($who !== 'parent') {
            $columns = array_merge($columns, ['Student Username', 'Student Password']);
        }
        if ($who !== 'student') {
            $columns = array_merge($columns, ['Parent Username', 'Parent Password']);
        }

        return response()->stream(function () use ($rows, $who, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel renders correctly
            fputcsv($out, $columns);

            foreach ($rows as $r) {
                $line = [$r['admission_no'], $r['name'], $r['class']];
                if ($who !== 'parent') {
                    $line[] = $r['student']['username'] ?? '';
                    $line[] = $r['student']['password'] ?? ($r['student']['note'] ?? '');
                }
                if ($who !== 'student') {
                    $line[] = $r['parent']['username'] ?? '';
                    $line[] = $r['parent']['password'] ?? ($r['parent']['note'] ?? '');
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, 200, $headers);
    }
}
