<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Sources;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Models\StudentHouse;
use App\Models\StudentSession;
use App\Support\AcademicContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Students — every column on the student record (identity, parents,
 * address, health, bank) plus per-school custom fields.
 *
 * Session membership follows the roster/register doctrine:
 * onRoster() = actionable today, onRegister() = everyone on that year's
 * roll. Never filters student_session.status directly.
 */
class StudentExportSource extends BaseExportSource
{
    public const KEY = 'students';

    /** id => name lookup maps, built once in prepare(). */
    private array $classNames = [];
    private array $sectionNames = [];
    private array $categoryNames = [];
    private array $houseNames = [];
    private string $sessionName = '';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Students';
    }

    public function icon(): string
    {
        return 'fas fa-user-graduate';
    }

    public function description(): string
    {
        return 'Full student master data — identity, parents, contact, health, bank, and custom fields.';
    }

    public function customFieldOwner(): ?string
    {
        return 'student';
    }

    public function defaultColumns(): array
    {
        return [
            'admission_no', 'roll_no', 'full_name', 'class_name', 'section_name',
            'gender', 'father_name', 'father_phone',
        ];
    }

    public function bundles(): array
    {
        return [
            [
                'key'     => 'student_contact_list',
                'name'    => 'Contact List',
                'columns' => ['admission_no', 'full_name', 'class_name', 'section_name', 'father_name', 'father_phone', 'mother_phone', 'guardian_phone', 'parent_email', 'current_address'],
            ],
            [
                'key'     => 'student_udise_govt',
                'name'    => 'UDISE / Govt Report',
                'columns' => ['admission_no', 'full_name', 'gender', 'date_of_birth', 'father_name', 'mother_name', 'category', 'religion', 'caste', 'is_bpl', 'is_rte', 'national_id_number', 'blood_group', 'current_address'],
            ],
            [
                'key'     => 'student_id_card',
                'name'    => 'ID Card Data',
                'columns' => ['admission_no', 'roll_no', 'full_name', 'class_name', 'section_name', 'date_of_birth', 'blood_group', 'father_name', 'father_phone', 'current_address'],
            ],
            [
                'key'     => 'student_bank_dbt',
                'name'    => 'Bank / DBT List',
                'columns' => ['admission_no', 'full_name', 'class_name', 'section_name', 'father_name', 'bank_name', 'bank_account_no', 'ifsc_code', 'national_id_number'],
            ],
        ];
    }

    public function prepare(array $filters): void
    {
        $this->classNames    = SchoolClass::pluck('name', 'id')->all();
        $this->sectionNames  = Section::pluck('name', 'id')->all();
        $this->categoryNames = StudentCategory::pluck('name', 'id')->all();
        $this->houseNames    = StudentHouse::pluck('name', 'id')->all();

        $sessionId = $this->sessionId($filters);
        $this->sessionName = $sessionId
            ? (string) AcademicSession::whereKey($sessionId)->value('name')
            : '';
    }

    public function columnGroups(): array
    {
        return [
            'Academic' => [
                $this->col('admission_no', 'Admission No'),
                $this->col('roll_no', 'Roll No'),
                $this->col('full_name', 'Full Name', fn (Student $s) => $s->full_name),
                $this->col('class_name', 'Class', fn (Student $s) => $this->classNames[$s->enrollment_class_id] ?? ''),
                $this->col('section_name', 'Section', fn (Student $s) => $this->sectionNames[$s->enrollment_section_id] ?? ''),
                $this->col('session_name', 'Academic Session', fn () => $this->sessionName),
                $this->col('category', 'Category', fn (Student $s) => $this->categoryNames[$s->student_category_id] ?? ''),
                $this->col('house', 'House', fn (Student $s) => $this->houseNames[$s->student_house_id] ?? ''),
                $this->col('admission_date', 'Admission Date'),
                $this->col('enrollment_outcome', 'Session Outcome', fn (Student $s) => StudentSession::OUTCOMES[$s->enrollment_status]['label'] ?? (string) $s->enrollment_status),
                $this->col('status', 'Student Status', fn (Student $s) => ucwords(str_replace('_', ' ', (string) $s->status))),
            ],
            'Identity' => [
                $this->col('first_name', 'First Name'),
                $this->col('middle_name', 'Middle Name'),
                $this->col('last_name', 'Last Name'),
                $this->col('gender', 'Gender', fn (Student $s) => ucfirst((string) $s->gender)),
                $this->col('date_of_birth', 'Date of Birth'),
                $this->col('place_of_birth', 'Place of Birth'),
                $this->col('nationality', 'Nationality'),
                $this->col('mother_tongue', 'Mother Tongue'),
                $this->col('religion', 'Religion'),
                $this->col('caste', 'Caste'),
                $this->col('sub_caste', 'Sub Caste'),
                $this->col('blood_group', 'Blood Group'),
                $this->col('is_bpl', 'BPL', fn (Student $s) => $s->is_bpl ? 'Yes' : 'No'),
                $this->col('is_rte', 'RTE', fn (Student $s) => $s->is_rte ? 'Yes' : 'No'),
                $this->col('national_id_number', 'National ID / Aadhaar', sensitive: true),
                $this->col('pen_number', 'PEN Number'),
                $this->col('apaar_id', 'APAAR ID'),
                $this->col('sr_number', 'SR Number'),
            ],
            'Contact & Address' => [
                $this->col('student_phone', 'Student Phone'),
                $this->col('student_email', 'Student Email'),
                $this->col('current_address', 'Current Address'),
                $this->col('permanent_address', 'Permanent Address'),
                $this->col('emergency_contact_name', 'Emergency Contact Name'),
                $this->col('emergency_contact_phone', 'Emergency Contact Phone'),
            ],
            'Father' => [
                $this->col('father_name', 'Father Name'),
                $this->col('father_middle_name', 'Father Middle Name'),
                $this->col('father_phone', 'Father Phone'),
                $this->col('father_occupation', 'Father Occupation'),
                $this->col('father_qualification', 'Father Qualification'),
                $this->col('father_annual_income', 'Father Annual Income', sensitive: true),
                $this->col('father_aadhaar', 'Father Aadhaar', sensitive: true),
            ],
            'Mother' => [
                $this->col('mother_name', 'Mother Name'),
                $this->col('mother_middle_name', 'Mother Middle Name'),
                $this->col('mother_phone', 'Mother Phone'),
                $this->col('mother_occupation', 'Mother Occupation'),
                $this->col('mother_qualification', 'Mother Qualification'),
                $this->col('mother_aadhaar', 'Mother Aadhaar', sensitive: true),
            ],
            'Guardian' => [
                $this->col('guardian_is', 'Guardian Is', fn (Student $s) => ucfirst((string) $s->guardian_is)),
                $this->col('guardian_name', 'Guardian Name'),
                $this->col('guardian_relation', 'Guardian Relation'),
                $this->col('guardian_phone', 'Guardian Phone'),
                $this->col('guardian_email', 'Guardian Email'),
                $this->col('guardian_occupation', 'Guardian Occupation'),
                $this->col('guardian_address', 'Guardian Address'),
                $this->col('parent_email', 'Parent Email'),
            ],
            'Health' => [
                $this->col('height', 'Height'),
                $this->col('weight', 'Weight'),
                $this->col('medical_history', 'Medical History', sensitive: true),
            ],
            'Bank' => [
                $this->col('bank_name', 'Bank Name'),
                $this->col('bank_account_no', 'Bank Account No', sensitive: true),
                $this->col('ifsc_code', 'IFSC Code', sensitive: true),
            ],
            'Other' => [
                $this->col('biometric_id', 'Biometric ID'),
                $this->col('previous_school_details', 'Previous School'),
                $this->col('reason_for_leaving', 'Reason for Leaving'),
                $this->col('opening_due_balance', 'Opening Due Balance'),
            ],
        ];
    }

    public function filterSchema(): array
    {
        $sessions = AcademicSession::orderByDesc('is_current')->orderByDesc('id')
            ->get(['id', 'name'])
            ->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name])
            ->all();

        $classes = SchoolClass::orderedByLevel()
            ->get(['id', 'name'])
            ->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])
            ->all();

        $sections = Section::orderBy('name')
            ->get(['id', 'name', 'school_class_id'])
            ->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name, 'parent' => (string) $s->school_class_id])
            ->all();

        $categories = StudentCategory::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])
            ->all();

        $genders = Student::query()
            ->whereNotNull('gender')->where('gender', '!=', '')
            ->distinct()->orderBy('gender')->pluck('gender')
            ->map(fn ($g) => ['value' => $g, 'label' => ucfirst($g)])
            ->all();

        return [
            [
                'key'     => 'session_id',
                'label'   => 'Academic Session',
                'type'    => 'select',
                'options' => $sessions,
                'default' => (string) (AcademicContext::effectiveId() ?? ''),
            ],
            [
                'key'     => 'membership',
                'label'   => 'Students to Include',
                'type'    => 'radio',
                'options' => [
                    ['value' => 'roster', 'label' => 'Current roster (studying now)'],
                    ['value' => 'register', 'label' => 'Full register (everyone enrolled that year)'],
                ],
                'default' => 'roster',
                'help'    => 'Register includes students who later left, were promoted, or passed out.',
            ],
            [
                'key'         => 'class_id',
                'label'       => 'Class',
                'type'        => 'select',
                'options'     => $classes,
                'placeholder' => 'All classes',
            ],
            [
                'key'         => 'section_id',
                'label'       => 'Section',
                'type'        => 'select',
                'options'     => $sections,
                'placeholder' => 'All sections',
                'depends_on'  => 'class_id',
            ],
            [
                'key'         => 'gender',
                'label'       => 'Gender',
                'type'        => 'select',
                'options'     => $genders,
                'placeholder' => 'All genders',
            ],
            [
                'key'         => 'category_id',
                'label'       => 'Category',
                'type'        => 'select',
                'options'     => $categories,
                'placeholder' => 'All categories',
            ],
        ];
    }

    public function baseQuery(array $filters): Builder
    {
        $sessionId = $this->sessionId($filters);
        $enr       = Student::ENROLLMENT_ALIAS;

        $query = Student::query();

        if (($filters['membership'] ?? 'roster') === 'register') {
            $query->onRegister($sessionId);
        } else {
            $query->onRoster($sessionId);
        }

        if (!empty($filters['class_id'])) {
            $query->where("{$enr}.school_class_id", (int) $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $query->where("{$enr}.section_id", (int) $filters['section_id']);
        }
        if (!empty($filters['gender'])) {
            $query->where('students.gender', $filters['gender']);
        }
        if (!empty($filters['category_id'])) {
            $query->where('students.student_category_id', (int) $filters['category_id']);
        }

        return $query
            ->orderBy("{$enr}.school_class_id")
            ->orderBy("{$enr}.section_id")
            ->orderBy('students.first_name')
            ->orderBy('students.id');
    }

    private function sessionId(array $filters): ?int
    {
        $id = (int) ($filters['session_id'] ?? 0);

        return $id > 0 ? $id : AcademicContext::effectiveId();
    }
}
