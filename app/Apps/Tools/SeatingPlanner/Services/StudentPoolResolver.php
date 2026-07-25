<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Services;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\Student;
use App\Support\AcademicContext;
use Illuminate\Support\Collection;

/**
 * StudentPoolResolver — turns a plan's exam + scope into the set of candidate
 * students, scoped to the exam's academic session.
 *
 * Reads core tables only. Scope entries are {class_id, section_id?}; a null
 * section_id means "the whole class" (all sections).
 */
class StudentPoolResolver
{
    /**
     * The session the seating pool is drawn from: the exam's own session,
     * falling back to the working/current session.
     */
    public function sessionId(Exam $exam): ?int
    {
        return $exam->academic_session_id
            ?? AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }

    /**
     * Active students matching the scope, each carrying their session row for
     * the relevant year (so class/section/roll are reachable).
     *
     * @param array<int, array{class_id: int|string, section_id?: int|string|null}> $scope
     * @return Collection<int, Student>
     */
    public function resolve(Exam $exam, array $scope): Collection
    {
        $sessionId = $this->sessionId($exam);

        if (! $sessionId || empty($scope)) {
            return collect();
        }

        return Student::query()
            ->where('status', 'active')
            ->whereHas('sessions', fn ($q) => $this->applyScope($q, $sessionId, $scope))
            ->with(['sessions' => fn ($q) => $q->where('academic_session_id', $sessionId)])
            ->orderByRaw('CAST(roll_no AS UNSIGNED) ASC')
            ->orderBy('roll_no')
            ->get();
    }

    /**
     * Pool size totals for the live capacity meter.
     *
     * @param array<int, array{class_id: int|string, section_id?: int|string|null}> $scope
     * @return array{total: int, by_class: array<int, int>}
     */
    public function summary(Exam $exam, array $scope): array
    {
        $sessionId = $this->sessionId($exam);
        $students  = $this->resolve($exam, $scope);

        $byClass = [];
        foreach ($students as $student) {
            $session = $student->sessions->first();
            $classId = $session ? (int) $session->school_class_id : 0;
            $byClass[$classId] = ($byClass[$classId] ?? 0) + 1;
        }

        return [
            'total'    => $students->count(),
            'by_class' => $byClass,
        ];
    }

    /**
     * Students grouped by their class id, each group preserving roll order.
     * This is the input the interleaving generator consumes.
     *
     * @return Collection<int, Collection<int, Student>>
     */
    public function groupedByClass(Exam $exam, array $scope): Collection
    {
        $sessionId = $this->sessionId($exam);

        return $this->resolve($exam, $scope)
            ->groupBy(fn (Student $s) => (int) optional($s->sessions->first())->school_class_id);
    }

    /**
     * @param array<int, array{class_id: int|string, section_id?: int|string|null}> $scope
     */
    private function applyScope($query, int $sessionId, array $scope): void
    {
        $query->where('academic_session_id', $sessionId)
            ->where(function ($w) use ($scope) {
                foreach ($scope as $entry) {
                    if (empty($entry['class_id'])) {
                        continue;
                    }
                    $w->orWhere(function ($s) use ($entry) {
                        $s->where('school_class_id', $entry['class_id']);
                        if (! empty($entry['section_id'])) {
                            $s->where('section_id', $entry['section_id']);
                        }
                    });
                }
            });
    }
}
