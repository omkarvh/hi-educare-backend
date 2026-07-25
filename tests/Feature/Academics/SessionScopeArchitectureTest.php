<?php

namespace Tests\Feature\Academics;

use Tests\TestCase;

/**
 * The guardrail.
 *
 * One wrong line — treating `student_session.status` as a visibility filter —
 * was copy-pasted into dozens of screens over years, because nothing stopped it.
 * Reviewers cannot be expected to catch it: in the current session the wrong query
 * and the right one return the same rows. It only diverges once a year has been
 * promoted out of, which is exactly when nobody is looking.
 *
 * So the build stops it instead. Any NEW browse/report screen that hand-writes an
 * enrollment-status filter fails here and is pushed towards Student::onRoster() /
 * Student::onRegister().
 *
 * The allow-list below is deliberate: these are the ROSTER call sites, where "who
 * can I act on right now" genuinely is the question. Adding to it should feel like
 * a decision, not a formality — if the screen can ever be pointed at a past
 * session, it belongs on the register instead.
 *
 * See docs/session-history-design.md.
 */
class SessionScopeArchitectureTest extends TestCase
{
    /**
     * Files permitted to filter on enrollment status, and why.
     */
    private const ROSTER_ALLOW_LIST = [
        // Promotion works on who is still un-promoted — the definition of a roster.
        'app/Http/Controllers/School/Academics/PromoteStudentController.php',
        'app/Http/Controllers/School/Academics/AcademicRolloverController.php',
        // "How many still need promoting?" — a roster question by construction.
        'app/Http/Controllers/School/Academics/AcademicDashboardController.php',
        // Writes the statuses; must read them.
        'app/Services/Student/StudentLifecycleService.php',
        // The scopes themselves.
        'app/Models/Student.php',
        // Defines the statuses, and the roster relation (enrolledStudents) alongside
        // the register one (registeredStudents).
        'app/Models/StudentSession.php',
        'app/Models/AcademicSession.php',
        // Count cards that legitimately switch roster/register on isHistorical().
        'app/Http/Controllers/School/DashboardController.php',
        'app/Http/Controllers/School/Student/StudentDashboardController.php',
        'app/Http/Controllers/School/Student/StudentController.php',
        'app/Services/Dashboard/ExecutiveCardService.php',
        // Same count-card rule as DashboardController: the Command Warm theme's
        // class-strength widget shows the roster while live and the full register
        // once a closed year is pinned.
        'app/Http/Controllers/School/Dashboard/CommandWarmDashboardController.php',
    ];

    public function test_no_new_screen_hand_writes_an_enrollment_status_filter(): void
    {
        $root = base_path();

        // Matches the shapes the bug actually took: a `status` predicate written against
        // student_session, whether via the model constant, a table alias, or raw SQL.
        //
        // Must be qualified with StudentSession:: — `Student::STATUS_ACTIVE` and
        // `AcademicSession::STATUS_ACTIVE` are different constants on different models
        // and are none of this test's business.
        //
        // The constant must also appear inside a where-family call. Reading the
        // status to DISPLAY it — the outcome badges on the due-fees and
        // collect-fees lists — is the opposite of the bug: it hides nobody, it
        // explains why a promoted student is still on the list. Flagging those
        // trained people to add allow-list entries, which is how a guardrail dies.
        $pattern = '/\bwhere(?:Raw|In|NotIn|Not|Has|Column|Between)?\s*\('
            . '[^;]{0,200}?'
            . '(?:'
            . 'StudentSession::STATUS_ACTIVE'
            . '|(?:cur_session|enr|ss|student_session)\.status'
            . ')/s';

        $offenders = [];

        foreach ($this->phpFilesIn($root . '/app') as $file) {
            $relative = str_replace('\\', '/', substr($file, strlen($root) + 1));

            if (in_array($relative, self::ROSTER_ALLOW_LIST, true)) {
                continue;
            }

            // Comments describing the rule (including this file's own docblocks
            // elsewhere in the app) must not trip it.
            $contents = $this->stripComments(file_get_contents($file));

            // Only care about files that touch enrollments at all.
            if (! str_contains($contents, 'student_session') && ! str_contains($contents, 'StudentSession')) {
                continue;
            }

            if (preg_match($pattern, $contents)) {
                $offenders[] = $relative;
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "These files filter on `student_session.status`, which is an OUTCOME flag, not a visibility flag.\n"
            . "Filtering a past session on it hides everyone who was promoted out of that year — i.e. the whole year.\n"
            . "Use Student::onRegister() for browse/report screens, or Student::onRoster() for screens that act on\n"
            . "currently-enrolled students (and add the file to ROSTER_ALLOW_LIST with a reason).\n\n"
            . "Offending files:\n  - " . implode("\n  - ", $offenders) . "\n"
        );
    }

    /**
     * Drop comments and doc blocks so prose about the rule never counts as a
     * violation of it.
     */
    private function stripComments(string $code): string
    {
        $out = '';

        foreach (token_get_all($code) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            $out .= is_array($token) ? $token[1] : $token;
        }

        return $out;
    }

    /** @return iterable<string> */
    private function phpFilesIn(string $dir): iterable
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                yield $file->getPathname();
            }
        }
    }
}
