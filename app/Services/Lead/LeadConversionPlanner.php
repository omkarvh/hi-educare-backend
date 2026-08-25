<?php

namespace App\Services\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadDocument;
use App\Models\School;
use App\Models\Section;
use App\Models\User;
use App\Services\Student\AdmissionFieldChecker;
use App\Services\StudentNumberService;

/**
 * Works out everything that can be decided FOR the registrar before a lead is
 * converted into a student: the admission/roll numbers, the section, whether the
 * parent already has a login (the sibling case), and what will be carried over.
 *
 * It exists so the answer is computed in exactly one place. Today it feeds the
 * pre-filled review form; the Quick Admit confirmation drawer (Phase B of
 * docs/lead-to-admission-capture-plan.md) is meant to read the same plan, and a
 * second copy of "which section should this child land in?" would drift.
 *
 * Nothing here writes. It is pure suggestion — every value lands in the review
 * form as old-input, where the registrar can see and override it.
 *
 * @see \App\Http\Controllers\School\Lead\LeadConversionController
 * @see backend-web/docs/lead-to-admission-capture-plan.md §5.4
 */
class LeadConversionPlanner
{
    public function __construct(
        private readonly StudentNumberService $numbers,
        private readonly AdmissionFieldChecker $checker,
    ) {
    }

    /**
     * @return array{
     *   prefill: array<string, mixed>,
     *   sibling: array{parent: User, children: array<int, string>, message: string}|null,
     *   parent_warning: string|null,
     *   sections: \Illuminate\Support\Collection,
     *   section_id: int|null,
     *   documents: array{verified: int, pending: int},
     *   carries_photo: bool
     * }
     */
    public function for(School $school, AdmissionEnquiry $lead): array
    {
        $classId = $lead->school_class_id ? (int) $lead->school_class_id : null;

        // A class with exactly one section has only one possible answer, so fill
        // it. With several, deliberately leave it blank: a silently chosen
        // section is the kind of default nobody notices until the child is in
        // the wrong register.
        $sections = $classId
            ? Section::where('school_class_id', $classId)->orderBy('name')->get()
            : collect();
        $sectionId = $sections->count() === 1 ? (int) $sections->first()->id : null;

        [$sibling, $parentWarning] = $this->detectParent($school, $lead);

        // Only decisions about THIS ADMISSION live here. The applicant's own
        // details (name, parent, phone, email…) come from ApplicationMapper,
        // which already falls back to the lead's columns — duplicating them here
        // would let a stale lead value overwrite a corrected application answer.
        $prefill = array_filter([
            'admission_no'    => $this->suggestAdmissionNo($school),
            'admission_date'  => now()->toDateString(),
            'roll_no'         => $this->suggestRollNo($school, $classId, $sectionId),
            'school_class_id' => $classId,
            'section_id'      => $sectionId,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);

        // A detected sibling is deliberately NOT pre-selected. The match is a
        // heuristic (a phone number recorded on another child), and silently
        // defaulting to "link" would attach this child to another family's
        // account — wrong fees, wrong portal, another family's data. The review
        // form surfaces the match and links it in one click instead.
        $prefill['parent_type'] = 'new';

        return [
            'prefill'        => $prefill,
            'sibling'        => $sibling,
            'parent_warning' => $parentWarning,
            'sections'       => $sections,
            'section_id'     => $sectionId,
            'documents'      => [
                'verified' => $lead->documents()->where('status', LeadDocument::STATUS_VERIFIED)->count(),
                'pending'  => $lead->documents()->where('status', LeadDocument::STATUS_PENDING)->count(),
            ],
            'carries_photo'  => !empty($lead->photo),
        ];
    }

    /**
     * Does this family already have a parent login? Reuses AdmissionFieldChecker
     * — the same authority the admission form's live check and its validator use
     * — so the lead screen can never claim something the form would contradict.
     *
     * @return array{0: array{parent: User, children: array<int, string>, message: string}|null, 1: string|null}
     */
    private function detectParent(School $school, AdmissionEnquiry $lead): array
    {
        // Phone first: it carries the children's names, and it is the field that
        // actually derives the default parent login (P{digits}).
        $byPhone = $this->checker->parentPhone($school, $lead->phone, $lead->email);

        if ($byPhone->status === 'info' && ($byPhone->action['parent_id'] ?? null)) {
            $parent = $this->parent($school, (int) $byPhone->action['parent_id']);
            if ($parent) {
                return [[
                    'parent'   => $parent,
                    'children' => (array) ($byPhone->meta['children'] ?? []),
                    'message'  => (string) $byPhone->message,
                ], null];
            }
        }

        // A blocking phone verdict is NOT a sibling — it is another school's
        // login owning the derived username. Surface it so the registrar fixes
        // it here rather than meeting a validation error after filling 60 fields.
        $warning = $byPhone->blocks() ? $byPhone->message : null;

        $byEmail = $this->checker->parentEmail($school, $lead->email, 'new');

        if ($byEmail->blocks() && ($byEmail->action['parent_id'] ?? null)) {
            $parent = $this->parent($school, (int) $byEmail->action['parent_id']);
            if ($parent) {
                return [[
                    'parent'   => $parent,
                    'children' => [],
                    'message'  => (string) $byEmail->message,
                ], null];
            }
        }

        return [null, $warning ?? ($byEmail->blocks() ? $byEmail->message : null)];
    }

    /** School-scoped parent lookup (the checker hands back ids, not models). */
    private function parent(School $school, int $id): ?User
    {
        return User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('user_type', 'parent')
            ->find($id);
    }

    /** Preview-only — the counter is consumed when the student is saved. */
    private function suggestAdmissionNo(School $school): ?string
    {
        try {
            return $this->numbers->generateAdmissionNo($school);
        } catch (\Throwable) {
            return null;
        }
    }

    private function suggestRollNo(School $school, ?int $classId, ?int $sectionId): ?string
    {
        if (!$classId) {
            return null;
        }

        try {
            return $this->numbers->generateRollNo($school, $classId, $sectionId);
        } catch (\Throwable) {
            return null;
        }
    }

}
