<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Services\Compliance\FieldLayerService;
use App\Services\Compliance\Packs\FieldDefinition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Field Settings — the "let schools show/hide/require/relabel fields" surface.
 * Covers BOTH pack fields and the existing India-centric core columns, so any
 * school can trim what it does not want. Overrides are stored per school
 * (school_field_overrides); nothing here changes the shared schema.
 */
class ComplianceFieldController extends Controller
{
    /** Toggleable existing core columns, by owner type => (column => label). */
    private const CORE_COLUMNS = [
        FieldDefinition::APPLIES_STUDENT => [
            'caste'          => 'Caste',
            'sub_caste'      => 'Sub Caste',
            'is_bpl'         => 'BPL',
            'is_rte'         => 'RTE',
            'father_aadhaar' => 'Father Aadhaar',
            'mother_aadhaar' => 'Mother Aadhaar',
            'blood_group'    => 'Blood Group',
            'religion'       => 'Religion',
        ],
        FieldDefinition::APPLIES_STAFF => [
            'aadhaar_number' => 'Aadhaar Number',
            'pan_number'     => 'PAN Number',
            'pf_number'      => 'PF Number',
            'esi_number'     => 'ESI Number',
            'uan_number'     => 'UAN Number',
        ],
        FieldDefinition::APPLIES_SCHOOL => [],
    ];

    private const OWNER_TABS = [
        FieldDefinition::APPLIES_STUDENT => 'Student',
        FieldDefinition::APPLIES_STAFF   => 'Staff',
        FieldDefinition::APPLIES_SCHOOL  => 'School',
    ];

    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only('index');
        $this->middleware('permission:compliance.manage')->only('update');
    }

    public function index(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $appliesTo = $this->resolveOwner($request->query('applies_to'));

        $packFields  = $fields->activeFieldsGrouped($school, $appliesTo, includeHidden: true);
        $coreVis     = $fields->coreColumnVisibility($school, $appliesTo);

        $coreColumns = [];
        foreach (self::CORE_COLUMNS[$appliesTo] as $col => $label) {
            $coreColumns[$col] = [
                'label'   => $label,
                'visible' => $coreVis[$col] ?? true,
            ];
        }

        return view('school.compliance.fields.index', [
            'appliesTo'   => $appliesTo,
            'ownerTabs'   => self::OWNER_TABS,
            'packFields'  => $packFields,
            'coreColumns' => $coreColumns,
            'hasPacks'    => count($fields->installedPacks($school)) > 0,
        ]);
    }

    public function update(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $appliesTo = $this->resolveOwner($request->input('applies_to'));

        $data = $request->validate([
            'fields'          => 'nullable|array',
            'fields.*.visible'  => 'nullable|boolean',
            'fields.*.required' => 'nullable|boolean',
            'fields.*.label'    => 'nullable|string|max:120',
            'core'            => 'nullable|array',
            'core.*.visible'    => 'nullable|boolean',
        ]);

        foreach (($data['fields'] ?? []) as $key => $row) {
            $fields->setOverride(
                $school,
                $appliesTo,
                $key,
                array_key_exists('visible', $row) ? (bool) $row['visible'] : null,
                array_key_exists('required', $row) ? (bool) $row['required'] : null,
                $row['label'] ?? null
            );
        }

        // Core columns: only the visibility flag is overridable.
        foreach (($data['core'] ?? []) as $col => $row) {
            $fields->setOverride(
                $school,
                $appliesTo,
                $col,
                array_key_exists('visible', $row) ? (bool) $row['visible'] : null,
                null,
                null
            );
        }

        return redirect()
            ->route('school.compliance.fields.index', ['applies_to' => $appliesTo])
            ->with('success', 'Field settings saved.');
    }

    private function resolveOwner(?string $value): string
    {
        return in_array($value, array_keys(self::OWNER_TABS), true)
            ? $value
            : FieldDefinition::APPLIES_STUDENT;
    }
}
