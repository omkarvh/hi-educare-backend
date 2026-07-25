<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Sources;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Staff — HR master data: employment, personal, statutory IDs, bank,
 * and staff custom fields. Name/email live on the linked User account,
 * so prepare() builds id => name/email maps (no per-row queries).
 */
class StaffExportSource extends BaseExportSource
{
    public const KEY = 'staff';

    private array $userNames = [];
    private array $userEmails = [];
    /** staff_id => user_id, for resolving reporting manager names. */
    private array $staffUserIds = [];

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Staff';
    }

    public function icon(): string
    {
        return 'fas fa-user-tie';
    }

    public function description(): string
    {
        return 'Full staff HR data — employment, personal, statutory IDs, bank, and custom fields.';
    }

    public function customFieldOwner(): ?string
    {
        return 'staff';
    }

    public function defaultColumns(): array
    {
        return [
            'employee_code', 'name', 'designation', 'department', 'phone', 'email', 'status',
        ];
    }

    public function bundles(): array
    {
        return [
            [
                'key'     => 'staff_contact_list',
                'name'    => 'Contact List',
                'columns' => ['employee_code', 'name', 'designation', 'department', 'phone', 'email', 'emergency_contact_name', 'emergency_contact_phone'],
            ],
            [
                'key'     => 'staff_payroll_bank',
                'name'    => 'Payroll / Bank List',
                'columns' => ['employee_code', 'name', 'designation', 'department', 'pan_number', 'bank_account_title', 'bank_name', 'bank_branch_name', 'bank_account_number', 'bank_ifsc_code', 'pf_number', 'esi_number', 'uan_number'],
            ],
            [
                'key'     => 'staff_id_card',
                'name'    => 'ID Card Data',
                'columns' => ['employee_code', 'staff_id_card', 'name', 'designation', 'department', 'blood_group', 'phone', 'date_of_joining'],
            ],
        ];
    }

    public function prepare(array $filters): void
    {
        $this->userNames    = User::pluck('name', 'id')->all();
        $this->userEmails   = User::pluck('email', 'id')->all();
        $this->staffUserIds = Staff::pluck('user_id', 'id')->all();
    }

    public function columnGroups(): array
    {
        return [
            'Employment' => [
                $this->col('employee_code', 'Employee Code'),
                $this->col('staff_id_card', 'Staff ID Card'),
                $this->col('name', 'Name', fn (Staff $s) => $this->userNames[$s->user_id] ?? ''),
                $this->col('email', 'Email', fn (Staff $s) => $this->userEmails[$s->user_id] ?? ''),
                $this->col('designation', 'Designation'),
                $this->col('department', 'Department'),
                $this->col('employment_type', 'Employment Type', fn (Staff $s) => ucwords(str_replace('_', ' ', (string) $s->employment_type))),
                $this->col('date_of_joining', 'Date of Joining'),
                $this->col('confirmation_date', 'Confirmation Date'),
                $this->col('status', 'Status', fn (Staff $s) => ucwords(str_replace('_', ' ', (string) $s->status))),
                $this->col('reporting_manager', 'Reporting Manager', fn (Staff $s) => $this->userNames[$this->staffUserIds[$s->reporting_manager_id] ?? 0] ?? ''),
                $this->col('exit_date', 'Exit Date'),
                $this->col('exit_reason', 'Exit Reason'),
            ],
            'Personal' => [
                $this->col('gender', 'Gender', fn (Staff $s) => ucfirst((string) $s->gender)),
                $this->col('date_of_birth', 'Date of Birth'),
                $this->col('marital_status', 'Marital Status', fn (Staff $s) => ucfirst((string) $s->marital_status)),
                $this->col('blood_group', 'Blood Group'),
                $this->col('father_name', 'Father Name'),
                $this->col('mother_name', 'Mother Name'),
                $this->col('qualification', 'Qualification'),
                $this->col('work_experience', 'Work Experience'),
                $this->col('phone', 'Phone'),
                $this->col('address', 'Address'),
                $this->col('emergency_contact_name', 'Emergency Contact Name'),
                $this->col('emergency_contact_phone', 'Emergency Contact Phone'),
            ],
            'Statutory' => [
                $this->col('pan_number', 'PAN Number', sensitive: true),
                $this->col('aadhaar_number', 'Aadhaar Number', sensitive: true),
                $this->col('pf_number', 'PF Number', sensitive: true),
                $this->col('esi_number', 'ESI Number', sensitive: true),
                $this->col('uan_number', 'UAN Number', sensitive: true),
                $this->col('tax_regime', 'Tax Regime', fn (Staff $s) => ucfirst((string) $s->tax_regime)),
            ],
            'Bank' => [
                $this->col('bank_account_title', 'Bank Account Title'),
                $this->col('bank_name', 'Bank Name'),
                $this->col('bank_branch_name', 'Bank Branch'),
                $this->col('bank_account_number', 'Bank Account No', sensitive: true),
                $this->col('bank_ifsc_code', 'IFSC Code', sensitive: true),
            ],
            'Other' => [
                $this->col('biometric_id', 'Biometric ID'),
                $this->col('note', 'Note'),
                $this->col('facebook_url', 'Facebook'),
                $this->col('twitter_url', 'Twitter / X'),
                $this->col('linkedin_url', 'LinkedIn'),
                $this->col('instagram_url', 'Instagram'),
            ],
        ];
    }

    public function filterSchema(): array
    {
        $departments = Staff::whereNotNull('department')->where('department', '!=', '')
            ->distinct()->orderBy('department')->pluck('department')
            ->map(fn ($d) => ['value' => $d, 'label' => $d])
            ->all();

        $designations = Staff::whereNotNull('designation')->where('designation', '!=', '')
            ->distinct()->orderBy('designation')->pluck('designation')
            ->map(fn ($d) => ['value' => $d, 'label' => $d])
            ->all();

        $types = Staff::whereNotNull('employment_type')->where('employment_type', '!=', '')
            ->distinct()->orderBy('employment_type')->pluck('employment_type')
            ->map(fn ($t) => ['value' => $t, 'label' => ucwords(str_replace('_', ' ', $t))])
            ->all();

        $genders = Staff::whereNotNull('gender')->where('gender', '!=', '')
            ->distinct()->orderBy('gender')->pluck('gender')
            ->map(fn ($g) => ['value' => $g, 'label' => ucfirst($g)])
            ->all();

        $statuses = ['active', 'on_leave', 'suspended', 'resigned', 'terminated'];

        return [
            [
                'key'         => 'status',
                'label'       => 'Employment Status',
                'type'        => 'select',
                'options'     => array_map(fn ($s) => ['value' => $s, 'label' => ucwords(str_replace('_', ' ', $s))], $statuses),
                'placeholder' => 'All statuses',
                'default'     => 'active',
            ],
            [
                'key'         => 'department',
                'label'       => 'Department',
                'type'        => 'select',
                'options'     => $departments,
                'placeholder' => 'All departments',
            ],
            [
                'key'         => 'designation',
                'label'       => 'Designation',
                'type'        => 'select',
                'options'     => $designations,
                'placeholder' => 'All designations',
            ],
            [
                'key'         => 'employment_type',
                'label'       => 'Employment Type',
                'type'        => 'select',
                'options'     => $types,
                'placeholder' => 'All types',
            ],
            [
                'key'         => 'gender',
                'label'       => 'Gender',
                'type'        => 'select',
                'options'     => $genders,
                'placeholder' => 'All genders',
            ],
        ];
    }

    public function baseQuery(array $filters): Builder
    {
        $query = Staff::query();

        foreach (['status', 'department', 'designation', 'employment_type', 'gender'] as $key) {
            if (!empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        return $query
            ->orderBy('department')
            ->orderBy('designation')
            ->orderBy('id');
    }
}
