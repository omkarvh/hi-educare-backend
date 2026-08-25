<?php

namespace App\Services\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\Student;
use App\Services\Student\AdmissionFieldChecker;
use Illuminate\Support\Collection;

/**
 * Finds the other records that probably describe the same family.
 *
 * The same parent enquires at the front desk on Monday and fills the website
 * form on Friday; both become leads, both get worked, and one child risks being
 * admitted twice. This surfaces that on the lead itself rather than trying to
 * merge anything automatically — a wrong merge destroys two records' history,
 * while a wrong warning costs a counsellor two seconds.
 *
 * Phone comparison reuses AdmissionFieldChecker::normalizedPhoneSql so
 * "+91 98765-43210" and "9876543210" match here exactly as they do on the
 * admission form.
 */
class LeadDuplicateFinder
{
    /**
     * @return array{leads: Collection<int, AdmissionEnquiry>, students: Collection<int, Student>}
     */
    public function for(AdmissionEnquiry $lead): array
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $lead->phone);
        $email = trim((string) $lead->email);

        // Too short to be a real number: matching on it would flag half the list.
        $usablePhone = strlen($digits) >= 6;

        if (!$usablePhone && $email === '') {
            return ['leads' => collect(), 'students' => collect()];
        }

        $leads = AdmissionEnquiry::query()
            ->whereKeyNot($lead->getKey())
            ->where(function ($q) use ($usablePhone, $digits, $email) {
                if ($usablePhone) {
                    $this->matchesPhone($q, 'phone', $digits);
                }
                if ($email !== '') {
                    $q->orWhere('email', $email);
                }
            })
            ->with(['pipelineStage', 'schoolClass'])
            ->latest()
            ->limit(5)
            ->get();

        // An existing child in the school matters even more than a duplicate
        // lead: it means this is a sibling admission, and the parent already has
        // a login that should be reused rather than duplicated.
        $students = $usablePhone
            ? Student::query()
                ->where(function ($q) use ($digits) {
                    foreach (AdmissionFieldChecker::PHONE_COLUMNS as $column) {
                        $this->matchesPhone($q, $column, $digits);
                    }
                })
                ->with('currentSession.schoolClass', 'currentSession.section')
                ->limit(5)
                ->get()
            : collect();

        return ['leads' => $leads, 'students' => $students];
    }

    /**
     * OR-in a phone match on $column.
     *
     * Compares the last 10 digits when there are at least that many, so
     * "+91 98765-43210" and "9876543210" are recognised as the same family.
     * AdmissionFieldChecker deliberately does NOT do this — it BLOCKS an
     * admission, so it has to be conservative. This only raises a warning a
     * human reads, where a near-miss is far more costly than a false alarm.
     */
    private function matchesPhone($query, string $column, string $digits): void
    {
        $normalized = AdmissionFieldChecker::normalizedPhoneSql($column);

        if (strlen($digits) >= 10) {
            $query->orWhereRaw("RIGHT({$normalized}, 10) = ?", [substr($digits, -10)]);

            return;
        }

        $query->orWhereRaw("{$normalized} = ?", [$digits]);
    }
}
