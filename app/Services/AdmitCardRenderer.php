<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAdmitCardSetting;
use App\Models\Student;
use App\Traits\ParsesTemplateLoops;
use Illuminate\Support\Collection;

/**
 * Turns an admit card design (a `certificates` row, category = admit_card) into
 * one student's finished admit card.
 *
 * The same shape as the fee receipt: the model supplies placeholders, the
 * service injects the one variable-length region (the exam schedule table), and
 * the template decides everything about the look. Three surfaces render through
 * here — the office bulk print, the parent portal download and the parent app
 * PDF — so a school edits its admit card once.
 *
 * Templates can use three levels of control over the schedule:
 *   [exam_schedule_table]                     — the ready-made table
 *   <!-- LOOP:SCHEDULE --> <tr>…</tr> <!-- ENDLOOP -->  — own markup, our rows
 *   <!-- IF:show_photo --> … <!-- ENDIF -->   — honour the settings toggles
 */
class AdmitCardRenderer
{
    use ParsesTemplateLoops;

    /**
     * Render one admit card.
     *
     * @param  Collection<int, \App\Models\ExamSchedule>  $schedule
     * @param  array{class_name?: ?string, section_name?: ?string}  $context
     *         The enrolment actually being printed. Passed explicitly because
     *         Student::getPlaceholderData() reports the student's *current*
     *         class, which is the wrong answer for a past-session exam.
     */
    /**
     * Narrow a class-wide exam schedule to the papers a single student actually
     * sits, so an admit card never lists electives the student didn't choose.
     *
     * Compulsory papers (and any row whose subject can't be resolved) are always
     * kept; elective papers survive only if the student chose them for this
     * session. A student with NO elective choice recorded keeps the full
     * schedule — an un-assigned class prints exactly as it always did.
     *
     * @param  Collection<int, \App\Models\ExamSchedule>  $schedule
     * @return Collection<int, \App\Models\ExamSchedule>
     */
    public function scheduleForStudent(Student $student, Collection $schedule, int $sessionId): Collection
    {
        // One lookup per student instead of one per paper.
        $chosen = $student->enrolledElectiveSubjectIds($sessionId);
        if (empty($chosen)) {
            return $schedule;
        }

        return $schedule->filter(function ($row) use ($chosen) {
            $subject = $row->subject;
            if (!$subject || ($subject->type ?? null) !== 'elective') {
                return true; // compulsory / untyped / missing subject → always shown
            }
            return in_array((int) $subject->id, $chosen, true);
        })->values();
    }

    public function render(
        string $templateHtml,
        Student $student,
        Exam $exam,
        ?ExamAdmitCardSetting $setting,
        Collection $schedule,
        array $context = []
    ): string {
        // Summernote stores entity-encoded markup; the comment directives below
        // never match until it is decoded.
        $html = html_entity_decode($templateHtml, ENT_QUOTES, 'UTF-8');

        $html = $this->parseConditionals($html, $this->flags($setting, $student, $schedule));

        $html = $this->parseLoop($html, 'SCHEDULE', $schedule, function ($item, $rowTemplate) {
            $row = $this->scheduleRowPlaceholders($item);
            return str_replace(array_keys($row), array_values($row), $rowTemplate);
        });

        $placeholders = $this->placeholders($student, $exam, $setting, $schedule, $context);

        return str_replace(array_keys($placeholders), array_values($placeholders), $html);
    }

    /**
     * Every tag an admit card template may use: the full student/school set from
     * the shared card engine, plus the exam-specific ones.
     *
     * @param  Collection<int, \App\Models\ExamSchedule>  $schedule
     * @return array<string, string>
     */
    public function placeholders(
        Student $student,
        Exam $exam,
        ?ExamAdmitCardSetting $setting,
        Collection $schedule,
        array $context = []
    ): array {
        $placeholders = $student->getPlaceholderData();

        // The enrolment being printed wins over the student's current one.
        if (!empty($context['class_name'])) {
            $placeholders['[class]'] = $context['class_name'];
            $placeholders['[class_name]'] = $context['class_name'];
        }
        if (!empty($context['section_name'])) {
            $placeholders['[section]'] = $context['section_name'];
            $placeholders['[section_name]'] = $context['section_name'];
        }
        if (!empty($context['class_name'])) {
            $placeholders['[class_section]'] = trim(
                $context['class_name'] . (empty($context['section_name']) ? '' : ' (' . $context['section_name'] . ')')
            );
        }

        // Photo stays on [student_photo_url] from getPlaceholderData(), which is a
        // local Media::url or ''. Deliberately NOT $student->photo_url: that
        // accessor falls back to a remote ui-avatars.com SVG, and a remote image
        // stalls the headless-Chrome PDF render. The old hard-coded card used it
        // and inherited that hazard. Templates draw an empty frame via
        // <!-- IF:!has_photo --> instead.

        $first = $schedule->first();
        $last = $schedule->last();

        return $placeholders + [
            // ── Exam ───────────────────────────────────────────────────────
            '[exam_name]'        => (string) $exam->name,
            '[exam_name_upper]'  => mb_strtoupper((string) $exam->name),
            '[exam_description]' => (string) $exam->description,
            '[exam_session]'     => (string) optional($exam->academicSession)->name,
            '[exam_start_date]'  => $exam->start_date ? $exam->start_date->format('d M, Y') : $this->dateOf($first),
            '[exam_end_date]'    => $exam->end_date ? $exam->end_date->format('d M, Y') : $this->dateOf($last),
            '[exam_subject_count]' => (string) $schedule->count(),

            // ── Per-exam admit card settings ───────────────────────────────
            '[hall_ticket_no]'   => $this->hallTicketNo($student, $setting),
            '[reporting_time]'   => (string) optional($setting)->reporting_time,
            '[exam_centre]'      => (string) optional($setting)->exam_centre,
            '[principal_name]'   => (string) optional($setting)->principal_name,
            '[controller_name]'  => (string) optional($setting)->controller_name,
            // The name that signs the card: controller of exams if named, else
            // the principal, else a neutral label. Mirrors the old blade.
            '[signatory_name]'   => optional($setting)->controller_name
                ?: (optional($setting)->principal_name ?: 'Principal / Controller of Exam'),
            '[instructions]'     => $this->instructionsHtml($setting),
            '[instructions_raw]' => (string) optional($setting)->instructions,

            // ── The variable-length region ─────────────────────────────────
            '[exam_schedule_table]' => $this->buildScheduleTable($schedule),

            // ── Verification ───────────────────────────────────────────────
            '[admit_card_qr]'         => $this->verificationQr($student, $exam),
            '[admit_card_verify_url]' => $this->verificationUrl($student, $exam),

            // ── Per-school vocabulary, so a seeded design says "Year" for a
            //    school that calls its classes years. ────────────────────────
            '[term_class]'       => term('class'),
            '[term_section]'     => term('section'),
            '[term_subject]'     => term('subject'),
        ];
    }

    /**
     * Flags for `<!-- IF:key -->`. Legacy exams with no settings row behave as
     * they always did: photo and signature both shown.
     *
     * @param  Collection<int, \App\Models\ExamSchedule>  $schedule
     * @return array<string, bool>
     */
    private function flags(?ExamAdmitCardSetting $setting, Student $student, Collection $schedule): array
    {
        $showPhoto = $setting === null || (bool) $setting->show_photo;

        return [
            'show_photo'     => $showPhoto,
            'has_photo'      => $showPhoto && !empty($student->photo),
            'show_signature' => $setting === null || (bool) $setting->show_signature,
            'has_logo'       => !empty(optional($student->school)->logo),
            'exam_centre'    => !empty(optional($setting)->exam_centre),
            'reporting_time' => !empty(optional($setting)->reporting_time),
            'instructions'   => !empty(optional($setting)->instructions),
            'has_schedule'   => $schedule->isNotEmpty(),
        ];
    }

    /**
     * Tags available inside `<!-- LOOP:SCHEDULE -->`.
     *
     * @return array<string, string>
     */
    private function scheduleRowPlaceholders(\App\Models\ExamSchedule $item): array
    {
        return [
            '[schedule.date]'       => $this->dateOf($item),
            '[schedule.day]'        => $item->exam_date ? $item->exam_date->format('l') : '',
            '[schedule.subject]'    => (string) optional($item->subject)->name,
            '[schedule.code]'       => (string) (optional($item->subject)->subject_code ?: 'N/A'),
            '[schedule.start_time]' => $this->timeOf($item->start_time),
            '[schedule.end_time]'   => $this->timeOf($item->end_time),
            '[schedule.time]'       => trim($this->timeOf($item->start_time) . ' to ' . $this->timeOf($item->end_time), ' to '),
            '[schedule.room]'       => (string) ($item->room_number ?: 'N/A'),
        ];
    }

    /**
     * The ready-made schedule table for `[exam_schedule_table]`.
     *
     * Inline styles rather than a stylesheet: this HTML is dropped into a
     * user-authored template and printed through Chrome, DomPDF and the browser
     * print dialog, none of which share a CSS context.
     *
     * @param  Collection<int, \App\Models\ExamSchedule>  $schedule
     */
    public function buildScheduleTable(Collection $schedule): string
    {
        if ($schedule->isEmpty()) {
            return '';
        }

        $cell = 'border: 1px solid #000; padding: 8px; text-align: left; font-size: 14px;';
        $head = $cell . ' background-color: #f8f9fa; font-weight: bold;';

        $html = '<table style="width: 100%; border-collapse: collapse; border: 2px solid #000;">';
        $html .= '<thead><tr>'
            . '<th style="' . $head . ' width: 15%;">Date</th>'
            . '<th style="' . $head . ' width: 15%;">' . e(term('subject')) . ' Code</th>'
            . '<th style="' . $head . ' width: 35%;">' . e(term('subject')) . ' Name</th>'
            . '<th style="' . $head . ' width: 25%;">Time</th>'
            . '<th style="' . $head . ' width: 10%;">Room</th>'
            . '</tr></thead><tbody>';

        foreach ($schedule as $item) {
            $row = $this->scheduleRowPlaceholders($item);
            $html .= '<tr>'
                . '<td style="' . $cell . '">' . e($row['[schedule.date]']) . '</td>'
                . '<td style="' . $cell . '">' . e($row['[schedule.code]']) . '</td>'
                . '<td style="' . $cell . '">' . e($row['[schedule.subject]']) . '</td>'
                . '<td style="' . $cell . '">' . e($row['[schedule.time]']) . '</td>'
                . '<td style="' . $cell . '">' . e($row['[schedule.room]']) . '</td>'
                . '</tr>';
        }

        return $html . '</tbody></table>';
    }

    /**
     * The candidate's hall ticket number: the school's prefix followed by the
     * roll number, falling back to the admission number when a student has no
     * roll number yet. Without a prefix configured this is just the roll number,
     * which is what schools that don't use hall tickets expect to see.
     */
    private function hallTicketNo(Student $student, ?ExamAdmitCardSetting $setting): string
    {
        $identifier = $student->roll_no ?: $student->admission_no;

        return trim((string) optional($setting)->hall_ticket_prefix) . (string) $identifier;
    }

    /**
     * The school's own instructions as an ordered list, or the standard five
     * when none are configured — the same text the hard-coded card carried, so
     * nothing disappears from the printed page on the day this ships.
     */
    private function instructionsHtml(?ExamAdmitCardSetting $setting): string
    {
        $custom = trim((string) optional($setting)->instructions);

        if ($custom !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $custom) ?: [];
            $lines = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));

            // A single paragraph stays a paragraph; a list stays a list.
            if (count($lines) <= 1) {
                return '<p style="margin:0;">' . e($custom) . '</p>';
            }

            return '<ol style="margin:0; padding-left:20px;">'
                . implode('', array_map(fn ($l) => '<li style="margin-bottom:4px;">' . e($l) . '</li>', $lines))
                . '</ol>';
        }

        $defaults = [
            'Candidates must carry this Admit Card to the examination center. Without it, entry will be strictly prohibited.',
            'Please arrive at the examination hall at least 30 minutes before the scheduled time.',
            'No electronic devices, calculators, or mobile phones are allowed inside the examination hall.',
            'Candidates must use only blue or black ballpoint pens for writing the exam.',
            'Any student found indulging in malpractice will be immediately disqualified from the examination.',
        ];

        return '<ol style="margin:0; padding-left:20px;">'
            . implode('', array_map(fn ($l) => '<li style="margin-bottom:4px;">' . e($l) . '</li>', $defaults))
            . '</ol>';
    }

    /**
     * The signed public verification URL this card's QR points at.
     *
     * Signed, not plain: the link must be unguessable and its student/exam pair
     * tamper-proof, or the "verified" page becomes a way to fabricate one.
     * No expiry — a card stays checkable for as long as the record exists, and a
     * QR that dies mid-exam-season is worse than useless.
     */
    private function verificationUrl(Student $student, Exam $exam): string
    {
        try {
            return \Illuminate\Support\Facades\URL::signedRoute('admit-card.verify', [
                'student' => $student->id,
                'exam'    => $exam->id,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admit card verification URL failed: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * That URL as a locally-rendered SVG data URI.
     *
     * Local, never a remote QR service: a remote image stalls the headless-Chrome
     * render and taints any client-side canvas export. Same rule the ID-card work
     * arrived at the hard way.
     */
    private function verificationQr(Student $student, Exam $exam): string
    {
        $url = $this->verificationUrl($student, $exam);

        if ($url === '') {
            return '';
        }

        try {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)->generate($url);
            return 'data:image/svg+xml;base64,' . base64_encode((string) $svg);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admit card QR failed: ' . $e->getMessage());
            return '';
        }
    }

    private function dateOf($item): string
    {
        return $item && $item->exam_date ? $item->exam_date->format('d.m.Y') : '';
    }

    /**
     * exam_schedules.start_time / end_time are plain TIME strings, not casts —
     * parse defensively so a null or malformed value prints blank instead of
     * throwing mid-render on a bulk print of 60 cards.
     */
    private function timeOf($value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('h:i A');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
