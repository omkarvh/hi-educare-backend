<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolDataEdit;
use App\Services\Tenancy\SchoolDataEditor;
use App\Services\Tenancy\SchoolDataMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Guard-railed editor for the per-school Data Explorer (P3).
 *
 * Read-only by default: writes are unlocked per session via {@see toggleEdit()} and every
 * mutating action runs preview → confirm → commit. Updates/inserts require a typed table
 * confirmation and a reason; deletes additionally require the operator's password. All
 * validation and the transactional commit + audit log live in {@see SchoolDataEditor}.
 */
class SchoolDataEditorController extends Controller
{
    public function __construct(private SchoolDataMap $map, private SchoolDataEditor $editor)
    {
    }

    /**
     * Tables the editor will never write to, even though they are school-scoped — editing
     * them would undermine the integrity of the audit trail itself.
     */
    public const UNEDITABLE_TABLES = ['school_data_edits'];

    /** Session flag name that unlocks editing for a given school. */
    public static function editKey(int $schoolId): string
    {
        return 'explorer_edit_' . $schoolId;
    }

    /** Toggle per-session edit mode on/off. */
    public function toggleEdit(School $school, Request $request)
    {
        $key = self::editKey($school->id);
        $on = !$request->session()->get($key, false);
        $request->session()->put($key, $on);

        return back()->with('status', $on
            ? 'Edit mode ENABLED — changes are logged. Disable it when finished.'
            : 'Edit mode disabled. Explorer is read-only again.');
    }

    // ── UPDATE ──────────────────────────────────────────────────────────────

    public function editForm(School $school, string $table, $id, Request $request)
    {
        $this->guard($school, $table, $request);

        $row = $this->editor->findRow($table, $id, $school->id);
        if (!$row) {
            abort(404);
        }
        $columns = $this->map->columnsDetailed($table);

        return view('superadmin.schools.explorer.edit.form', [
            'school' => $school, 'table' => $table, 'row' => $row,
            'columns' => $columns, 'mode' => 'update', 'id' => $id,
            'protected' => SchoolDataEditor::PROTECTED_COLUMNS,
        ]);
    }

    public function previewUpdate(School $school, string $table, $id, Request $request)
    {
        $this->guard($school, $table, $request);
        $input = $this->fields($request, $table);
        $plan = $this->editor->planUpdate($table, $id, $school->id, $input);

        return view('superadmin.schools.explorer.edit.confirm', [
            'school' => $school, 'table' => $table, 'mode' => 'update', 'id' => $id,
            'before' => $plan['before'], 'changed' => $plan['changed'],
            'errors_list' => $plan['errors'], 'input' => $input,
            'needsPassword' => false,
        ]);
    }

    public function commitUpdate(School $school, string $table, $id, Request $request)
    {
        $this->guard($school, $table, $request);
        $this->assertConfirmation($request, $table);

        try {
            $edit = $this->editor->commitUpdate($table, $id, $school->id, $this->fields($request, $table), $request->input('reason'));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Update failed: ' . $e->getMessage());
        }

        return redirect()
            ->route('superadmin.schools.explorer.record', [$school->id, $table, $id])
            ->with('status', "Updated {$table} #{$id} (" . count($edit->changed_columns) . ' field(s) changed). Logged #' . $edit->id . '.');
    }

    // ── INSERT ──────────────────────────────────────────────────────────────

    public function createForm(School $school, string $table, Request $request)
    {
        $this->guard($school, $table, $request);
        $columns = $this->map->columnsDetailed($table);

        return view('superadmin.schools.explorer.edit.form', [
            'school' => $school, 'table' => $table, 'row' => [],
            'columns' => $columns, 'mode' => 'insert', 'id' => null,
            'protected' => SchoolDataEditor::PROTECTED_COLUMNS,
        ]);
    }

    public function previewInsert(School $school, string $table, Request $request)
    {
        $this->guard($school, $table, $request);
        $input = $this->fields($request, $table);
        $plan = $this->editor->planInsert($table, $school->id, $input);

        return view('superadmin.schools.explorer.edit.confirm', [
            'school' => $school, 'table' => $table, 'mode' => 'insert', 'id' => null,
            'before' => null, 'after' => $plan['after'],
            'errors_list' => $plan['errors'], 'input' => $input,
            'needsPassword' => false,
        ]);
    }

    public function commitInsert(School $school, string $table, Request $request)
    {
        $this->guard($school, $table, $request);
        $this->assertConfirmation($request, $table);

        try {
            $edit = $this->editor->commitInsert($table, $school->id, $this->fields($request, $table), $request->input('reason'));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Insert failed: ' . $e->getMessage());
        }
        Cache::forget(SchoolDataExplorerController::countsCacheKey($school->id));

        return redirect()
            ->route('superadmin.schools.explorer.record', [$school->id, $table, $edit->target_pk])
            ->with('status', "Inserted {$table} #{$edit->target_pk}. Logged #{$edit->id}.");
    }

    // ── DELETE ──────────────────────────────────────────────────────────────

    public function confirmDelete(School $school, string $table, $id, Request $request)
    {
        $this->guard($school, $table, $request);
        $plan = $this->editor->planDelete($table, $id, $school->id);
        if (!$plan['before']) {
            abort(404);
        }

        return view('superadmin.schools.explorer.edit.confirm', [
            'school' => $school, 'table' => $table, 'mode' => 'delete', 'id' => $id,
            'before' => $plan['before'], 'changed' => [], 'errors_list' => [],
            'input' => [], 'needsPassword' => true,
        ]);
    }

    public function commitDelete(School $school, string $table, $id, Request $request)
    {
        $this->guard($school, $table, $request);
        $this->assertConfirmation($request, $table);
        $this->assertPassword($request);

        try {
            $edit = $this->editor->commitDelete($table, $id, $school->id, $request->input('reason'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
        Cache::forget(SchoolDataExplorerController::countsCacheKey($school->id));

        return redirect()
            ->route('superadmin.schools.explorer.table', [$school->id, $table])
            ->with('status', "Deleted {$table} #{$id}. Logged #{$edit->id}.");
    }

    // ── HISTORY ───────────────────────────────────────────────────────────────

    public function history(School $school)
    {
        $edits = SchoolDataEdit::where('school_id', $school->id)
            ->with('performer')
            ->orderByDesc('id')
            ->paginate(40);

        return view('superadmin.schools.explorer.edit.history', compact('school', 'edits'));
    }

    // ── Guards & helpers ───────────────────────────────────────────────────────

    /** Edit mode must be on, and the table must be a school-scopable (editable) table. */
    private function guard(School $school, string $table, Request $request): void
    {
        if (!$request->session()->get(self::editKey($school->id), false)) {
            abort(redirect()
                ->route('superadmin.schools.explorer.index', $school->id)
                ->with('error', 'Edit mode is off. Enable it before making changes.'));
        }
        if (in_array($table, self::UNEDITABLE_TABLES, true)) {
            abort(403, 'This table is protected and cannot be edited.');
        }
        $category = $this->map->categoryOf($table);
        if (!in_array($category, [SchoolDataMap::CATEGORY_TENANT, SchoolDataMap::CATEGORY_DEPENDENT], true)) {
            abort(404, 'Table is not editable for this school.');
        }
    }

    /** Pull only real column values from the request (ignores reason/confirm/password/_token). */
    private function fields(Request $request, string $table): array
    {
        $cols = array_keys($this->map->columnsDetailed($table));
        $out = [];
        $fields = $request->input('f', []);
        foreach ($cols as $col) {
            if (array_key_exists($col, $fields)) {
                $out[$col] = $fields[$col];
            }
        }
        return $out;
    }

    /** Require a matching typed table confirmation and a non-empty reason. */
    private function assertConfirmation(Request $request, string $table): void
    {
        $request->validate([
            'reason'        => 'required|string|min:3|max:1000',
            'confirm_table' => 'required|string',
        ]);
        if ($request->input('confirm_table') !== $table) {
            abort(back()->withInput()->with('error', 'Confirmation text did not match the table name.'));
        }
    }

    /** Require the operator's current password (destructive ops). */
    private function assertPassword(Request $request): void
    {
        $request->validate(['password' => 'required|string']);
        if (!Hash::check($request->input('password'), $request->user()->password)) {
            abort(back()->with('error', 'Password incorrect — deletion aborted.'));
        }
    }
}
