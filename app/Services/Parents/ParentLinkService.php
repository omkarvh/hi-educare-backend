<?php

namespace App\Services\Parents;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The single home for parent<->child linkage mutations.
 *
 * A parent is a User (user_type='parent'); the link to a child is the string
 * match students.guardian_email == users.email. Because that link is a plain
 * string (not a FK) and parent contact details are denormalized onto every
 * child row, any change to a parent's email or contact details must be
 * cascaded by hand — this service is that hand, always inside a transaction.
 *
 * Phase 2 uses renameEmail() + propagateContactToChildren(). Attach/detach
 * (Phase 3) land here too so all linkage logic stays in one place.
 */
class ParentLinkService
{
    /**
     * Student columns that describe the guardian/parent and are propagated from
     * the parent record down to every linked child.
     */
    public const CONTACT_FIELDS = [
        'father_name',
        'father_phone',
        'father_occupation',
        'mother_name',
        'mother_phone',
        'mother_occupation',
        'guardian_address',
    ];

    /**
     * Safely rename a parent account's email/username and cascade it to every
     * child that referenced the old address. No-op when unchanged.
     *
     * @throws RuntimeException when the new email already belongs to another account.
     */
    public function renameEmail(User $parent, string $newEmail): void
    {
        $newEmail = trim($newEmail);

        if ($newEmail === '' || $newEmail === $parent->email) {
            return;
        }

        $taken = User::where('school_id', $parent->school_id)
            ->where('email', $newEmail)
            ->where('id', '!=', $parent->id)
            ->exists();

        if ($taken) {
            throw new RuntimeException('That username/email is already used by another account in this school.');
        }

        DB::transaction(function () use ($parent, $newEmail) {
            $old = $parent->email;

            Student::where('school_id', $parent->school_id)
                ->where('guardian_email', $old)
                ->update(['guardian_email' => $newEmail]);

            // Keep the secondary parent_email column in sync where it mirrored the login.
            Student::where('school_id', $parent->school_id)
                ->where('parent_email', $old)
                ->update(['parent_email' => $newEmail]);

            $parent->update(['email' => $newEmail]);
        });
    }

    /**
     * Write the given guardian/parent contact details onto every child linked
     * to this parent, in one transaction. Only whitelisted, present keys are
     * applied. Returns the number of children updated.
     */
    public function propagateContactToChildren(User $parent, array $contact): int
    {
        $payload = array_intersect_key($contact, array_flip(self::CONTACT_FIELDS));

        if (empty($payload)) {
            return 0;
        }

        return DB::transaction(function () use ($parent, $payload) {
            return Student::where('school_id', $parent->school_id)
                ->where('guardian_email', $parent->email)
                ->update($payload);
        });
    }

    /**
     * The children currently linked to a parent (school-scoped).
     */
    public function childrenOf(User $parent)
    {
        return Student::where('school_id', $parent->school_id)
            ->where('guardian_email', $parent->email);
    }

    /**
     * Reassign a single student so that it belongs to $toParent.
     *
     * This is the ONE mutation behind attach / move / change-parent. It writes
     * the canonical link (guardian_email) and, when the secondary OR-match
     * (parent_email) still pointed at the old parent or was blank, repoints that
     * too — so the child moves cleanly for the web panel, all mobile API
     * controllers, OTP login and notification routing at once. A genuinely
     * different contact email in parent_email is left untouched.
     *
     * The student keeps every record it owns (fees, marks, attendance, wallet —
     * all keyed by student_id); only which parent sees it changes.
     *
     * When $syncContacts is true (the default), the moved child's displayed
     * father/mother/contact details are brought in line with the destination
     * family — copied from an existing child of the destination, or, when the
     * destination has none yet, seeded from the destination account name plus
     * any explicit $seed overrides (e.g. a phone typed for a new parent). This
     * mirrors the student-edit "Link to Existing Parent (Sibling)" behaviour so
     * a consolidated family reads consistently.
     *
     * @param  array<string,mixed>  $seed  contact overrides used only when the
     *                                     destination has no other children.
     * @return string the previous guardian_email (the old link), for reporting.
     */
    public function reassignStudent(Student $student, User $toParent, bool $syncContacts = true, array $seed = []): string
    {
        $old = (string) $student->guardian_email;

        DB::transaction(function () use ($student, $toParent, $old, $syncContacts, $seed) {
            $update = ['guardian_email' => $toParent->email];

            if ($student->parent_email === null
                || $student->parent_email === ''
                || $student->parent_email === $old) {
                $update['parent_email'] = $toParent->email;
            }

            if ($syncContacts) {
                // Representative = an existing child of the destination (never this
                // student). Computed before the save, so the DB still holds the old
                // link and this query returns the destination's prior family only.
                $representative = $this->childrenOf($toParent)
                    ->where('id', '!=', $student->id)
                    ->orderBy('id')
                    ->first();

                if ($representative) {
                    foreach (self::CONTACT_FIELDS as $field) {
                        $update[$field] = $representative->{$field};
                    }
                } else {
                    // No existing family to copy: align at least the parent's name,
                    // then apply any explicit seed (e.g. a phone for a new parent).
                    $update['father_name'] = $toParent->name;
                    $update = array_merge($update, array_intersect_key($seed, array_flip(self::CONTACT_FIELDS)));
                }
            }

            $student->update($update);
        });

        return $old;
    }
}
