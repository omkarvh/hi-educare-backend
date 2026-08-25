<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Backs the shared `#section_id` cascade used by ~18 screens.
 *
 * This used to be an unscoped closure returning every section of the class, so
 * a teacher who is in-charge of "Nursery A" still saw "Nursery B" in the
 * dropdown, picked it, and was thrown a bare 403 page. The permission check was
 * right; offering the choice at all was the bug.
 *
 * Scope is per-screen because the modules genuinely differ — taking attendance
 * needs a timetable period or a coordinator post, entering marks also accepts a
 * subject assignment. Callers declare what they need via `?scope=`; the default
 * is the widest "attached in any way" set.
 */
class SectionOptionsController extends Controller
{
    public function __invoke(Request $request, string $class_id): JsonResponse
    {
        $classIds = array_filter(array_map('intval', explode(',', $class_id)));

        $query = Section::with('schoolClass')->whereIn('school_class_id', $classIds);

        $user = $request->user();
        $staff = ($user && $user->user_type === 'teacher') ? $user->staff : null;

        if ($staff) {
            $query->whereIn('id', $this->allowedSectionIds($staff, $request->query('scope')));
        }

        return response()->json($query->get());
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function allowedSectionIds(\App\Models\Staff $staff, ?string $scope)
    {
        return match ($scope) {
            // Mirrors StudentAttendanceController's own guard exactly, so the
            // dropdown can never offer a section the save would reject.
            'attendance' => $staff->getAllottedSectionIds(),
            'marks'      => $staff->getGradableSectionIds(),
            default      => $staff->getRelatedSectionIds(),
        };
    }
}
