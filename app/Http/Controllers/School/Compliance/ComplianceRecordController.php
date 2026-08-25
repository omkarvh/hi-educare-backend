<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffServiceEvent;
use App\Models\Student;
use App\Services\Compliance\FieldLayerService;
use App\Services\Compliance\Packs\FieldDefinition;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Capture of pack compliance fields (APAAR, CWSN, TET …) on students and staff,
 * through the storage binding — column for hot fields, EAV for the rest.
 *
 * Three surfaces, because compliance data entry is spreadsheet-shaped work:
 *   - index() : per-record list with completeness, for spotting gaps
 *   - grid()  : the BULK editor — every in-scope record × every active field on
 *               one editable grid, saved in a single request
 *   - template()/import() : CSV round-trip for schools that would rather fix
 *               thousands of rows in Excel (or hand it to a data-entry vendor)
 *
 * A dedicated, self-contained surface so the large existing student/staff CRUD
 * stays untouched. Staff records also carry the service book.
 */
class ComplianceRecordController extends Controller
{
    /** Rows per page on the bulk grid. Capped — the grid posts one page at a time. */
    private const GRID_SIZES = [25, 50, 100, 200];

    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only(['index', 'edit', 'grid', 'template']);
        $this->middleware('permission:compliance.manage')
            ->only(['update', 'gridSave', 'import', 'storeEvent', 'destroyEvent']);
    }

    public function index(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->resolveOwnerType($request->query('owner_type'));
        $scope     = $this->scopedQuery($request, $school, $ownerType);

        $activeFields = $fields->activeFields($school, $ownerType); // visible only
        $fieldKeys = $activeFields->pluck('key')->all();

        $records = $scope['query']->paginate(25)->withQueryString();

        // Completeness per record (one bulk query for custom values).
        $custom = $fields->bulkCustomValues($school, $ownerType, $records->pluck('id')->all());
        $completeness = [];
        foreach ($records as $rec) {
            $filled = 0;
            foreach ($activeFields as $f) {
                $val = $f['storage'] === FieldDefinition::STORAGE_COLUMN
                    ? $rec->getAttribute($f['column'])
                    : ($custom[$rec->id][$f['key']] ?? null);
                if ($val !== null && $val !== '') {
                    $filled++;
                }
            }
            $completeness[$rec->id] = ['filled' => $filled, 'total' => count($fieldKeys)];
        }

        return view('school.compliance.records.index', [
            'records'      => $records,
            'ownerType'    => $ownerType,
            'search'       => $scope['search'],
            'activeCount'  => count($fieldKeys),
            'completeness' => $completeness,
            'classes'      => $scope['classes'],
            'sections'     => $scope['sections'],
            'classId'      => $scope['classId'],
            'sectionId'    => $scope['sectionId'],
            'classMap'     => $scope['classMap'],
            'sectionMap'   => $scope['sectionMap'],
            'scopeNote'    => $scope['scopeNote'],
        ]);
    }

    // ---------------------------------------------------------------------
    // Bulk grid
    // ---------------------------------------------------------------------

    /**
     * The bulk editor: one row per record, one column per active field. This is
     * the screen that makes filling APAAR for 1,200 students a morning's work
     * instead of 1,200 page loads.
     */
    public function grid(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->resolveOwnerType($request->query('owner_type'));
        $scope     = $this->scopedQuery($request, $school, $ownerType);

        $activeFields = $fields->activeFields($school, $ownerType); // visible only

        $perPage = (int) $request->query('per_page', 50);
        $perPage = in_array($perPage, self::GRID_SIZES, true) ? $perPage : 50;

        $records = $scope['query']->paginate($perPage)->withQueryString();
        $ids     = $records->pluck('id')->all();

        // One query for every EAV value on the page, then compose per record.
        $custom = $fields->bulkCustomValues($school, $ownerType, $ids);
        $values = [];
        foreach ($records as $rec) {
            foreach ($activeFields as $f) {
                $values[$rec->id][$f['key']] = $f['storage'] === FieldDefinition::STORAGE_COLUMN
                    ? $rec->getAttribute($f['column'])
                    : ($custom[$rec->id][$f['key']] ?? null);
            }
        }

        return view('school.compliance.records.grid', [
            'records'    => $records,
            'ownerType'  => $ownerType,
            'fields'     => $activeFields,
            'values'     => $values,
            'search'     => $scope['search'],
            'classes'    => $scope['classes'],
            'sections'   => $scope['sections'],
            'classId'    => $scope['classId'],
            'sectionId'  => $scope['sectionId'],
            'classMap'   => $scope['classMap'],
            'sectionMap' => $scope['sectionMap'],
            'scopeNote'  => $scope['scopeNote'],
            'perPage'    => $perPage,
            'gridSizes'  => self::GRID_SIZES,
        ]);
    }

    /** Save one page of the bulk grid. */
    public function gridSave(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->resolveOwnerType($request->input('owner_type'));

        $rows = (array) $request->input('rows', []);
        if (empty($rows)) {
            return back()->with('warning', 'Nothing to save.');
        }

        // Re-resolve the posted ids through the SAME scope the grid was built
        // from, so a tampered id cannot reach a record outside this school /
        // session roster.
        $records = $this->recordsByIds($school, $ownerType, array_map('intval', array_keys($rows)));

        $validator = Validator::make(
            ['rows' => $rows],
            $this->bulkRules($fields, $school, $ownerType, array_keys($rows)),
            [],
            $this->bulkAttributes($fields, $school, $ownerType, $records)
        );

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $result = $fields->saveRecordsBulk($school, $ownerType, $rows, $records);
        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        $msg = $result['fields'] === 0
            ? 'No changes to save.'
            : "Saved {$result['fields']} field(s) across {$result['records']} record(s).";

        return redirect()
            ->to($request->input('return_to') ?: route('school.compliance.records.grid', ['owner_type' => $ownerType]))
            ->with($result['fields'] === 0 ? 'warning' : 'success', $msg);
    }

    // ---------------------------------------------------------------------
    // CSV round-trip
    // ---------------------------------------------------------------------

    /**
     * Download the current in-scope records as CSV — the same columns the import
     * expects, pre-filled. Edit in Excel, upload back. The `id` column is the
     * match key and must survive the round trip.
     */
    public function template(Request $request, FieldLayerService $fields): StreamedResponse
    {
        $school    = Auth::user()->school;
        $ownerType = $this->resolveOwnerType($request->query('owner_type'));
        $scope     = $this->scopedQuery($request, $school, $ownerType);

        $activeFields = $fields->activeFields($school, $ownerType);
        $isStudent    = $ownerType === FieldDefinition::APPLIES_STUDENT;

        $header = array_merge(
            ['id', 'name', $isStudent ? 'admission_no' : 'employee_code'],
            $isStudent ? ['class', 'section'] : [],
            $activeFields->pluck('key')->all()
        );

        $filename = 'compliance_' . $ownerType . '_' . $school->id . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($scope, $activeFields, $fields, $school, $ownerType, $header, $isStudent) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 names correctly
            fputcsv($out, $header);

            $scope['query']->chunk(500, function ($chunk) use ($out, $activeFields, $fields, $school, $ownerType, $isStudent, $scope) {
                $custom = $fields->bulkCustomValues($school, $ownerType, $chunk->pluck('id')->all());

                foreach ($chunk as $rec) {
                    $row = [
                        $rec->id,
                        $isStudent
                            ? trim($rec->first_name . ' ' . $rec->last_name)
                            : (optional($rec->user)->name ?? ('Staff #' . $rec->id)),
                        $isStudent ? $rec->admission_no : $rec->employee_code,
                    ];

                    if ($isStudent) {
                        $row[] = $scope['classMap'][$rec->enrollment_class_id] ?? '';
                        $row[] = $scope['sectionMap'][$rec->enrollment_section_id] ?? '';
                    }

                    foreach ($activeFields as $f) {
                        $row[] = $f['storage'] === FieldDefinition::STORAGE_COLUMN
                            ? $rec->getAttribute($f['column'])
                            : ($custom[$rec->id][$f['key']] ?? null);
                    }

                    fputcsv($out, $row);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Import an edited CSV. Rows are matched on `id`; only columns matching an
     * active field key are read, so the identity columns (name/class) are
     * ignored — they exist to make the sheet human-readable, not to be applied.
     * Rows that fail validation are reported and SKIPPED; the valid ones still
     * save, so one bad Aadhaar does not block 900 good rows.
     */
    public function import(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->resolveOwnerType($request->input('owner_type'));

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $active = $fields->activeFields($school, $ownerType, includeHidden: true)->keyBy('key');

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (!$handle) {
            return back()->with('error', 'Could not read the uploaded file.');
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->with('error', 'The file is empty.');
        }

        // Strip a UTF-8 BOM off the first header cell, then normalise.
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $idIndex = array_search('id', $header, true);
        if ($idIndex === false) {
            fclose($handle);
            return back()->with('error', 'The file needs an "id" column — download the template to get the right shape.');
        }

        // Which CSV columns map to a real active field.
        $fieldCols = [];
        foreach ($header as $i => $name) {
            if ($active->has($name)) {
                $fieldCols[$i] = $name;
            }
        }
        if (empty($fieldCols)) {
            fclose($handle);
            return back()->with('error', 'No compliance field columns found in the file. Download the template to get the right column names.');
        }

        $rows = [];
        $lineNo = 1;
        $skipped = [];
        while (($line = fgetcsv($handle)) !== false) {
            $lineNo++;
            $id = (int) trim((string) ($line[$idIndex] ?? ''));
            if ($id <= 0) {
                continue; // blank trailing line or a row without an id
            }
            $values = [];
            foreach ($fieldCols as $i => $key) {
                $values[$key] = isset($line[$i]) ? trim((string) $line[$i]) : null;
            }
            $rows[$id] = $values;

            if (count($rows) > 5000) {
                $skipped[] = 'File truncated at 5,000 rows — split it and import again.';
                break;
            }
        }
        fclose($handle);

        if (empty($rows)) {
            return back()->with('warning', 'No usable rows found in the file.');
        }

        // Only records inside this school + current scope may be written.
        $records = $this->recordsByIds($school, $ownerType, array_keys($rows));
        $unknown = array_diff(array_keys($rows), $records->keys()->all());
        if ($unknown) {
            $rows = array_diff_key($rows, array_flip($unknown));
            $skipped[] = count($unknown) . ' row(s) skipped: id not found in the current ' . $ownerType . ' scope.';
        }

        // Validate per row, drop the failures, keep the rest.
        $invalid = 0;
        foreach ($rows as $id => $values) {
            $rules = [];
            foreach ($values as $key => $_) {
                $rules[$key] = $active->get($key)['validation'] ?: 'nullable';
            }
            $check = Validator::make($values, $rules);
            if ($check->fails()) {
                $invalid++;
                if (count($skipped) < 8) {
                    $skipped[] = 'Row ' . $this->shortLabel($records->get($id), $ownerType, $id)
                        . ': ' . $check->errors()->first();
                }
                unset($rows[$id]);
            }
        }

        if (empty($rows)) {
            return back()->with('error', 'Every row failed validation. ' . implode(' ', $skipped));
        }

        $result = $fields->saveRecordsBulk($school, $ownerType, $rows, $records);
        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        $msg = "Imported {$result['fields']} field(s) across {$result['records']} record(s).";
        if ($invalid) {
            $msg .= " {$invalid} row(s) skipped.";
        }

        return redirect()
            ->route('school.compliance.records.grid', ['owner_type' => $ownerType])
            ->with($invalid ? 'warning' : 'success', $msg)
            ->with('import_notes', $skipped);
    }

    // ---------------------------------------------------------------------
    // Single record
    // ---------------------------------------------------------------------

    public function edit(string $ownerType, int $id, FieldLayerService $fields)
    {
        $school = Auth::user()->school;
        [$record, $label] = $this->resolveRecord($ownerType, $id);

        $grouped = $fields->activeFieldsGrouped($school, $ownerType); // visible only
        $values  = $fields->valuesForRecord($school, $ownerType, $record);

        $events = $ownerType === FieldDefinition::APPLIES_STAFF
            ? StaffServiceEvent::where('school_id', $school->id)->where('staff_id', $record->id)
                ->orderByDesc('effective_date')->orderByDesc('id')->get()
            : collect();

        return view('school.compliance.records.edit', [
            'ownerType'   => $ownerType,
            'record'      => $record,
            'recordLabel' => $label,
            'grouped'     => $grouped,
            'values'      => $values,
            'events'      => $events,
            'eventTypes'  => StaffServiceEvent::TYPES,
        ]);
    }

    public function update(Request $request, string $ownerType, int $id, FieldLayerService $fields)
    {
        $school = Auth::user()->school;
        [$record] = $this->resolveRecord($ownerType, $id);

        $request->validate($fields->validationRules($school, $ownerType));

        $fields->saveRecordValues($school, $ownerType, $record, (array) $request->input('values', []));

        return redirect()
            ->route('school.compliance.records.edit', [$ownerType, $id])
            ->with('success', 'Compliance fields saved.');
    }

    public function storeEvent(Request $request, int $staff)
    {
        $school = Auth::user()->school;
        [$record] = $this->resolveRecord(FieldDefinition::APPLIES_STAFF, $staff);

        $data = $request->validate([
            'event_type'     => 'required|in:' . implode(',', array_keys(StaffServiceEvent::TYPES)),
            'effective_date' => 'nullable|date',
            'title'          => 'required|string|max:255',
            'details'        => 'nullable|string|max:2000',
        ]);
        $data['school_id']  = $school->id;
        $data['staff_id']   = $record->id;
        $data['created_by'] = Auth::id();

        StaffServiceEvent::create($data);

        return back()->with('success', 'Service event added.');
    }

    public function destroyEvent(int $staff, StaffServiceEvent $event)
    {
        abort_unless((int) $event->school_id === (int) Auth::user()->school_id, 404);
        $event->delete();

        return back()->with('success', 'Service event removed.');
    }

    // ---------------------------------------------------------------------
    // Scoping helpers — one definition of "who is in the compliance cohort",
    // shared by the list, the grid and both CSV directions.
    // ---------------------------------------------------------------------

    private function resolveOwnerType(?string $value): string
    {
        return in_array($value, [FieldDefinition::APPLIES_STUDENT, FieldDefinition::APPLIES_STAFF], true)
            ? $value
            : FieldDefinition::APPLIES_STUDENT;
    }

    /**
     * Build the filtered, scoped record query plus everything the views need to
     * render the filter bar.
     *
     * @return array{query: \Illuminate\Database\Eloquent\Builder, search: string,
     *               classes: \Illuminate\Support\Collection, sections: \Illuminate\Support\Collection,
     *               classId: ?int, sectionId: ?int, classMap: array, sectionMap: array, scopeNote: string}
     */
    private function scopedQuery(Request $request, $school, string $ownerType): array
    {
        $search    = trim((string) $request->query('q', ''));
        $classId   = $request->integer('class_id') ?: null;
        $sectionId = $request->integer('section_id') ?: null;
        $sessionId = AcademicContext::effectiveId();

        $classes = collect();
        $sections = collect();
        $classMap = [];
        $sectionMap = [];

        if ($ownerType === FieldDefinition::APPLIES_STUDENT) {
            // Compliance reports the CURRENT ROSTER: students enrolled AND active
            // in the selected academic session. Excludes left / passed-out /
            // disabled students and other years — the right cohort for UDISE /
            // APAAR. Respects the session pin (AcademicContext).
            $enr = Student::ENROLLMENT_ALIAS;
            $query = Student::onRoster($sessionId)
                ->when($search, fn ($q) => $q->where(fn ($w) => $w
                    ->where('students.first_name', 'like', "%{$search}%")
                    ->orWhere('students.last_name', 'like', "%{$search}%")
                    ->orWhere('students.admission_no', 'like', "%{$search}%")))
                ->when($classId, fn ($q) => $q->where("{$enr}.school_class_id", $classId))
                ->when($sectionId, fn ($q) => $q->where("{$enr}.section_id", $sectionId))
                ->orderBy('students.first_name');

            $classes = SchoolClass::where('school_id', $school->id)->orderedByLevel()->get(['id', 'name']);
            $sections = Section::where('school_id', $school->id)
                ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
                ->orderBy('name')->get(['id', 'name', 'school_class_id']);

            $classMap   = SchoolClass::where('school_id', $school->id)->pluck('name', 'id')->all();
            $sectionMap = Section::where('school_id', $school->id)->pluck('name', 'id')->all();

            $scopeNote = $sessionId
                ? 'Showing students on the current session roster (excludes left / passed-out / disabled students).'
                : 'No academic session is active — select a session to see enrolled students.';
        } else {
            // Staff: current, non-exited staff (UDISE teacher block reports serving staff).
            $query = Staff::where('school_id', $school->id)
                ->whereNotIn('status', Staff::BLOCKED_LOGIN_STATUSES)
                ->with('user')
                ->when($search, fn ($q) => $q->where(fn ($w) => $w
                    ->where('employee_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))))
                ->orderBy('employee_code');

            $scopeNote = 'Showing current staff (excludes resigned / terminated / suspended).';
        }

        return compact('query', 'search', 'classes', 'sections', 'classId', 'sectionId', 'classMap', 'sectionMap', 'scopeNote');
    }

    /**
     * Re-fetch posted ids through the tenant/roster scope. Anything not in scope
     * simply does not come back, so bulk writes cannot escape the cohort.
     *
     * @param int[] $ids
     * @return \Illuminate\Support\Collection<int, \Illuminate\Database\Eloquent\Model> keyed by id
     */
    private function recordsByIds($school, string $ownerType, array $ids)
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return collect();
        }

        if ($ownerType === FieldDefinition::APPLIES_STUDENT) {
            return Student::onRoster(AcademicContext::effectiveId())
                ->whereIn('students.id', $ids)
                ->get()
                ->keyBy('id');
        }

        return Staff::where('school_id', $school->id)
            ->whereNotIn('status', Staff::BLOCKED_LOGIN_STATUSES)
            ->whereIn('id', $ids)
            ->with('user')
            ->get()
            ->keyBy('id');
    }

    /** Validation rules for a bulk post, keyed rows.{id}.{field}. */
    private function bulkRules(FieldLayerService $fields, $school, string $ownerType, array $recordIds): array
    {
        $rules = [];
        $active = $fields->activeFields($school, $ownerType, includeHidden: true);
        foreach ($recordIds as $id) {
            $id = (int) $id;
            foreach ($active as $f) {
                $rules["rows.{$id}.{$f['key']}"] = $f['validation'] ?: 'nullable';
            }
        }
        return $rules;
    }

    /** Display name for a record in messages, falling back to the id. */
    private function shortLabel($record, string $ownerType, int $id): string
    {
        if (!$record) {
            return '#' . $id;
        }

        return $ownerType === FieldDefinition::APPLIES_STUDENT
            ? trim($record->first_name . ' ' . $record->last_name)
            : (optional($record->user)->name ?? ('Staff #' . $id));
    }

    /** Human attribute names so grid errors read "Ravi Kumar — APAAR ID", not "rows.412.apaar_id". */
    private function bulkAttributes(FieldLayerService $fields, $school, string $ownerType, $records): array
    {
        $attributes = [];
        $active = $fields->activeFields($school, $ownerType, includeHidden: true);
        foreach ($records as $id => $record) {
            $label = $this->shortLabel($record, $ownerType, (int) $id);
            foreach ($active as $f) {
                $attributes["rows.{$id}.{$f['key']}"] = $label . ' — ' . $f['label'];
            }
        }
        return $attributes;
    }

    /** @return array{0: \Illuminate\Database\Eloquent\Model, 1: string} */
    private function resolveRecord(string $ownerType, int $id): array
    {
        abort_unless(in_array($ownerType, [FieldDefinition::APPLIES_STUDENT, FieldDefinition::APPLIES_STAFF], true), 404);

        if ($ownerType === FieldDefinition::APPLIES_STUDENT) {
            $s = Student::findOrFail($id); // SchoolScope guards tenancy
            return [$s, trim($s->first_name . ' ' . $s->last_name) . ' (' . $s->admission_no . ')'];
        }

        $st = Staff::with('user')->findOrFail($id);
        return [$st, (optional($st->user)->name ?? ('Staff #' . $st->id)) . ($st->employee_code ? ' (' . $st->employee_code . ')' : '')];
    }
}
