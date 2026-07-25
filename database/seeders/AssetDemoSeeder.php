<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetAudit;
use App\Models\AssetAuditLine;
use App\Models\AssetCategory;
use App\Models\AssetDepreciationEntry;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenance;
use App\Models\AssetMaintenanceSchedule;
use App\Models\AssetMovement;
use App\Models\Department;
use App\Models\InventorySupplier;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\User;
use App\Services\Asset\AssetAssignmentService;
use App\Services\Asset\AssetDisposalService;
use App\Services\Asset\AssetTagService;
use App\Services\Asset\AuditService;
use App\Services\Asset\DepreciationService;
use App\Services\Asset\MaintenanceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Realistic demo data for the Asset Management module, seeded into the FIRST
 * school. It drives the real services (allocation, depreciation, maintenance,
 * disposal, audit) so every book value, gain/loss, movement and reconciliation
 * is internally consistent — not hand-faked.
 *
 * Re-running clears the prior asset demo rows for that school first, so it is
 * safe to repeat.
 *
 *   php artisan db:seed --class=AssetDemoSeeder
 */
class AssetDemoSeeder extends Seeder
{
    private int $sid;
    private AssetTagService $tags;

    public function run(): void
    {
        $school = School::query()->orderBy('id')->first();
        if (! $school) {
            $this->command?->error('No school found — create a school first.');

            return;
        }

        $this->sid = $school->id;
        $user = User::where('school_id', $this->sid)->orderBy('id')->first();

        // Log in so BelongsToSchool stamps school_id and the services' actor
        // fields (Auth::id()) resolve to a real user.
        if ($user) {
            Auth::login($user);
        }

        $this->tags = app(AssetTagService::class);
        $this->command?->info("Seeding asset demo data for school #{$this->sid} ({$school->name})…");

        DB::transaction(function () use ($school) {
            $this->clear();

            $categories = $this->seedCategories();
            $supplier   = InventorySupplier::where('school_id', $this->sid)->first();
            $assets     = $this->seedAssets($categories, $supplier?->id);

            $this->seedAllocations($assets);
            $this->seedDepreciation($assets);
            $this->seedMaintenance($assets);
            $this->seedDisposals($assets);
            $this->seedAudits();
        });

        Auth::logout();

        $this->command?->info('Asset demo data seeded ✅  ('
            . Asset::where('school_id', $this->sid)->count() . ' assets, '
            . AssetDepreciationEntry::where('school_id', $this->sid)->count() . ' depreciation entries)');
    }

    // --- Clear ---------------------------------------------------------------

    private function clear(): void
    {
        $sid = $this->sid;
        AssetAuditLine::where('school_id', $sid)->delete();
        AssetAudit::where('school_id', $sid)->delete();
        AssetDisposal::where('school_id', $sid)->delete();
        AssetMaintenance::where('school_id', $sid)->delete();
        AssetMaintenanceSchedule::where('school_id', $sid)->delete();
        AssetDepreciationEntry::where('school_id', $sid)->delete();
        AssetMovement::where('school_id', $sid)->delete();
        DB::table('asset_assignments')->where('school_id', $sid)->delete();
        Asset::withTrashed()->where('school_id', $sid)->forceDelete();
        AssetCategory::where('school_id', $sid)->delete();
    }

    // --- Categories ----------------------------------------------------------

    /** @return array<string,AssetCategory> keyed by short code */
    private function seedCategories(): array
    {
        // [code, name, method, life_months, salvage_pct, rate]
        $defs = [
            ['IT',    'IT Equipment',       'wdv',           null, 5,  40],
            ['FURN',  'Furniture & Fixtures', 'straight_line', 120, 10, null],
            ['LAB',   'Lab Apparatus',      'straight_line',  96,  5,  null],
            ['AV',    'AV Equipment',       'declining_balance', null, 5, 20],
            ['SPORT', 'Sports Equipment',   'straight_line',  36,  0,  null],
            ['VEH',   'Vehicles',           'wdv',            null, 10, 15],
            ['KIT',   'Kitchen Equipment',  'straight_line',  60,  5,  null],
            ['MUS',   'Musical Instruments', 'straight_line', 84,  5,  null],
        ];

        $out = [];
        foreach ($defs as [$code, $name, $method, $life, $salvage, $rate]) {
            $out[$code] = AssetCategory::create([
                'school_id'                   => $this->sid,
                'name'                        => $name,
                'code'                        => $code,
                'default_depreciation_method' => $method,
                'default_useful_life_months'  => $life,
                'default_salvage_value_pct'   => $salvage,
                'default_depreciation_rate'   => $rate,
                'is_active'                   => true,
            ]);
        }

        return $out;
    }

    // --- Assets --------------------------------------------------------------

    /** @return array<int,Asset> */
    private function seedAssets(array $cat, ?int $supplierId): array
    {
        // [name, catCode, brand, model, cost, purchasedMonthsAgo, warrantyDaysFromNow, location, condition]
        $defs = [
            ['Dell OptiPlex Desktop',     'IT',    'Dell',      'OptiPlex 7090', 52000, 30, -120, 'Computer Lab', 'good'],
            ['HP ProBook Laptop',         'IT',    'HP',        'ProBook 450',   61000, 14,  20,  'Staff Room', 'good'],
            ['Lenovo ThinkCentre Desktop','IT',    'Lenovo',    'M70q',          47000, 8,   200, 'Office', 'new'],
            ['Epson Projector',           'AV',    'Epson',     'EB-X06',        38000, 22,  10,  'Auditorium', 'good'],
            ['BenQ Smart Board',          'AV',    'BenQ',      'RP6502',       125000, 18,  90,  'Block A · Room 101', 'good'],
            ['JBL PA Speaker System',     'AV',    'JBL',       'EON615',        42000, 40,  -30, 'Auditorium', 'fair'],
            ['Teacher Desk (Oak)',        'FURN',  'Durian',    'TD-200',         8500, 36,  null, 'Block A · Room 101', 'good'],
            ['Student Bench Set',         'FURN',  'Nilkamal',  'BN-12',          4200, 48,  null, 'Block B · Room 204', 'fair'],
            ['Steel Almirah',             'FURN',  'Godrej',    'Storewel',      12000, 60,  null, 'Records Room', 'good'],
            ['Library Reading Table',     'FURN',  'Featherlite','LRT-8',        15500, 24,  null, 'Library', 'good'],
            ['Principal Office Chair',    'FURN',  'Featherlite','Optima HB',     9800, 16,  null, 'Principal Office', 'new'],
            ['Compound Microscope',       'LAB',   'Olympus',   'CX23',          28000, 20,  60,  'Science Lab', 'good'],
            ['Digital Balance',           'LAB',   'Citizon',   'CY-220',        14500, 10,  150, 'Science Lab', 'new'],
            ['Bunsen Burner Set',         'LAB',   'Borosil',   'BB-Set',         3200, 28,  null, 'Science Lab', 'good'],
            ['Physics Lab Kit',           'LAB',   'Vinex',     'PLK-Sr',        18000, 34,  -10, 'Science Lab', 'fair'],
            ['Football Set',              'SPORT', 'Nivia',     'Storm',          3500, 14,  null, 'Sports Room', 'fair'],
            ['Cricket Kit (Full)',        'SPORT', 'SG',        'Club Kit',       9500, 8,   40,  'Sports Room', 'good'],
            ['Table Tennis Table',        'SPORT', 'Stag',      'Tournament',    22000, 20,  null, 'Indoor Hall', 'good'],
            ['Carrom Board',              'SPORT', 'Surco',     'Champion',       2400, 18,  null, 'Common Room', 'fair'],
            ['School Bus (40-seater)',    'VEH',   'Tata',      'Starbus',      1850000, 30, 120, 'Transport Bay', 'good'],
            ['Maruti Eeco Van',           'VEH',   'Maruti',    'Eeco',         620000, 44,  -60, 'Transport Bay', 'fair'],
            ['Commercial Refrigerator',   'KIT',   'Blue Star', 'CHFR-300',      34000, 26,  30,  'Canteen', 'good'],
            ['Industrial Mixer Grinder',  'KIT',   'Sumeet',    'Asia Kitchen',  18500, 22,  null, 'Canteen', 'good'],
            ['Water Purifier (RO)',       'KIT',   'Kent',      'Grand Plus',    16000, 12,  80,  'Canteen', 'new'],
            ['Yamaha Keyboard',           'MUS',   'Yamaha',    'PSR-E373',      19000, 16,  100, 'Music Room', 'good'],
            ['Acoustic Guitar',           'MUS',   'Fender',    'CD-60S',        14500, 28,  null, 'Music Room', 'good'],
            ['Tabla Set',                 'MUS',   'Maharaja',  'Pro',            8500, 40,  null, 'Music Room', 'fair'],
            // a few extra desktops to make the IT register fuller
            ['Dell OptiPlex Desktop',     'IT',    'Dell',      'OptiPlex 7090', 52000, 30, -120, 'Computer Lab', 'good'],
            ['Dell OptiPlex Desktop',     'IT',    'Dell',      'OptiPlex 7090', 52000, 30, -120, 'Computer Lab', 'fair'],
            ['HP LaserJet Printer',       'IT',    'HP',        'M404dn',        21000, 18,  15,  'Office', 'good'],
            ['CCTV Camera Set (8ch)',     'IT',    'Hikvision', 'DS-8CH',        46000, 24,  -40, 'Reception', 'good'],
            ['Wireless Microphone',       'AV',    'Shure',     'BLX24',         16500, 12,  70,  'Auditorium', 'new'],
        ];

        $assets = [];
        foreach ($defs as $i => $d) {
            [$name, $code, $brand, $model, $cost, $boughtMonths, $warrantyDays, $location, $condition] = $d;
            $category     = $cat[$code];
            $purchaseDate = Carbon::today()->subMonthsNoOverflow($boughtMonths);
            $method       = $category->default_depreciation_method;
            $salvage      = $category->default_salvage_value_pct
                ? round($cost * $category->default_salvage_value_pct / 100, 2)
                : 0;

            $asset = Asset::create([
                'school_id'               => $this->sid,
                'asset_category_id'       => $category->id,
                'asset_tag'               => null,
                'name'                    => $name,
                'brand'                   => $brand,
                'model_number'            => $model,
                'serial_number'           => strtoupper(substr($code, 0, 2)) . '-' . $purchaseDate->format('y') . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'quantity'                => 1,
                'status'                  => 'in_store',
                'condition'               => $condition,
                'location'                => $location,
                'supplier_id'             => $supplierId,
                'purchase_date'           => $purchaseDate,
                'purchase_cost'           => $cost,
                'invoice_number'          => 'INV/' . $purchaseDate->format('Y') . '/' . rand(1000, 9999),
                'funding_source'          => ['school_fund', 'govt_grant', 'donation'][$i % 3],
                'depreciation_method'     => $method,
                'depreciation_start_date' => $method === 'none' ? null : $purchaseDate,
                'useful_life_months'      => $category->default_useful_life_months,
                'depreciation_rate'       => $category->default_depreciation_rate,
                'salvage_value'           => $salvage,
                'current_book_value'      => $cost,
                'warranty_provider'       => $brand . ' Care',
                'warranty_expiry_date'    => $warrantyDays === null ? null : Carbon::today()->addDays($warrantyDays),
                'is_insured'              => in_array($code, ['VEH', 'IT'], true),
                'created_by'              => Auth::id(),
            ]);

            $asset->asset_tag = $this->tags->generate($asset);
            // Backdate registration to roughly the purchase date for a realistic timeline.
            $asset->forceFill(['created_at' => $purchaseDate, 'updated_at' => $purchaseDate])->saveQuietly();

            // Seed the 'registered' movement on the same date.
            AssetMovement::create([
                'school_id'     => $this->sid,
                'asset_id'      => $asset->id,
                'movement_type' => 'registered',
                'to_location'   => $location,
                'moved_by'      => Auth::id(),
                'moved_at'      => $purchaseDate,
                'remarks'       => 'Asset registered.',
            ]);

            $assets[] = $asset;
        }

        return $assets;
    }

    // --- Allocations ---------------------------------------------------------

    private function seedAllocations(array $assets): void
    {
        $service = app(AssetAssignmentService::class);

        $staff   = Staff::where('school_id', $this->sid)->take(5)->get();
        $classes = SchoolClass::where('school_id', $this->sid)->take(4)->get();
        $depts   = Department::where('school_id', $this->sid)->take(4)->get();
        if ($depts->isEmpty()) {
            $depts = collect(['Administration', 'Science Department', 'Sports Department'])
                ->map(fn ($n) => Department::create(['name' => $n]));
        }

        // Build a pool of [type, id] targets.
        $targets = [];
        foreach ($staff as $s) {
            $targets[] = ['staff', $s->id];
        }
        foreach ($depts as $d) {
            $targets[] = ['department', $d->id];
        }
        foreach ($classes as $c) {
            $targets[] = ['class', $c->id];
        }
        if (empty($targets)) {
            return;
        }

        // Allocate a spread of assets (skip the ones reserved for disposal: last 4).
        $allocatable = array_slice($assets, 0, count($assets) - 4);
        shuffle($allocatable);
        $t = 0;

        foreach (array_slice($allocatable, 0, 11) as $idx => $asset) {
            if ($asset->fresh()->status !== 'in_store') {
                continue;
            }
            [$type, $id] = $targets[$t % count($targets)];
            $t++;

            try {
                $a = $service->assign($asset, [
                    'assignable_type'      => $type,
                    'assignable_id'        => $id,
                    'assigned_date'        => Carbon::today()->subDays(rand(10, 120))->toDateString(),
                    'expected_return_date' => rand(0, 1) ? Carbon::today()->addDays(rand(20, 90))->toDateString() : null,
                    'condition_on_assign'  => $asset->condition,
                ]);

                // A couple come back; one gets transferred onward.
                if ($idx % 5 === 0) {
                    $service->returnAsset($a, ['condition_on_return' => 'good']);
                } elseif ($idx % 5 === 1 && count($targets) > 1) {
                    [$nt, $nid] = $targets[($t + 1) % count($targets)];
                    $service->transfer($a, ['assignable_type' => $nt, 'assignable_id' => $nid]);
                }
            } catch (\Throwable) {
                // skip any target that can't be resolved
            }
        }
    }

    // --- Depreciation --------------------------------------------------------

    private function seedDepreciation(array $assets): void
    {
        $service = app(DepreciationService::class);
        foreach ($assets as $asset) {
            try {
                $service->run($asset->fresh(), Carbon::today());
            } catch (\Throwable) {
                // not depreciable — skip
            }
        }
    }

    // --- Maintenance ---------------------------------------------------------

    private function seedMaintenance(array $assets): void
    {
        $service = app(MaintenanceService::class);
        $userId  = Auth::id();

        // Preventive schedules across a handful of assets, with a mix of overdue /
        // due-soon / future next-due dates.
        $scheduleDefs = [
            ['Epson Projector',         'servicing',   'quarterly',  -8],   // overdue
            ['BenQ Smart Board',        'inspection',  'half_yearly', 5],   // due soon
            ['School Bus (40-seater)',  'servicing',   'monthly',    -3],   // overdue
            ['Commercial Refrigerator', 'servicing',   'quarterly',   45],  // future
            ['Compound Microscope',     'calibration', 'yearly',      12],  // due soon
            ['JBL PA Speaker System',   'servicing',   'half_yearly', 60],  // future
        ];
        $byName = collect($assets)->keyBy('name');

        foreach ($scheduleDefs as [$name, $type, $freq, $dueOffset]) {
            $asset = $byName->get($name);
            if (! $asset) {
                continue;
            }
            $service->createSchedule($asset, [
                'title'                => ucfirst($type) . ' — ' . $asset->name,
                'maintenance_type'     => $type,
                'frequency'            => $freq,
                'next_due_date'        => Carbon::today()->addDays($dueOffset)->toDateString(),
                'reminder_days_before' => 7,
                'assigned_to'          => $userId,
                'estimated_cost'       => rand(500, 4000),
            ]);
        }

        // Completed historical work order (asset stays in service).
        if ($mic = $byName->get('Compound Microscope')) {
            $service->logMaintenance($mic->fresh(), [
                'status'              => 'completed',
                'maintenance_type'    => 'calibration',
                'problem_description' => 'Annual calibration of optics.',
                'action_taken'        => 'Cleaned and recalibrated; replaced eyepiece.',
                'reported_date'       => Carbon::today()->subDays(40)->toDateString(),
                'completed_date'      => Carbon::today()->subDays(38)->toDateString(),
                'cost'                => 1200,
                'external_provider'   => 'Olympus Service Centre',
            ]);
        }

        // Currently out for repair (asset → under_maintenance).
        if ($van = $byName->get('Maruti Eeco Van')) {
            try {
                $service->logMaintenance($van->fresh(), [
                    'status'              => 'in_progress',
                    'maintenance_type'    => 'repair',
                    'problem_description' => 'Brake pads worn; clutch servicing required.',
                    'reported_date'       => Carbon::today()->subDays(2)->toDateString(),
                    'vendor_id'           => null,
                    'external_provider'   => 'Maruti Authorised Workshop',
                    'cost'                => 8500,
                ]);
            } catch (\Throwable) {
            }
        }

        // A scheduled (planned) work order.
        if ($speaker = $byName->get('JBL PA Speaker System')) {
            $service->logMaintenance($speaker->fresh(), [
                'status'              => 'scheduled',
                'maintenance_type'    => 'servicing',
                'problem_description' => 'Crackling sound on right channel — to inspect.',
                'reported_date'       => Carbon::today()->toDateString(),
                'scheduled_date'      => Carbon::today()->addDays(6)->toDateString(),
            ]);
        }
    }

    // --- Disposals -----------------------------------------------------------

    private function seedDisposals(array $assets): void
    {
        $service = app(AssetDisposalService::class);

        // Reserve the last 4 assets (untouched by allocation) for disposal demos.
        $reserved = array_slice($assets, -4);

        $plans = [
            ['sold',        'End of useful life — sold to recycler.', 4000],
            ['scrapped',    'Beyond economical repair.',             null],
            ['donated',     'Donated to a partner village school.',  null],
            ['written_off', 'Damaged beyond use; written off.',      null], // left pending
        ];

        foreach ($reserved as $i => $asset) {
            $asset = $asset->fresh();
            if ($asset->is_locked || $asset->currentAssignment()->exists()) {
                continue;
            }
            [$method, $reason, $realised] = $plans[$i] ?? $plans[0];

            try {
                $disposal = $service->request($asset, [
                    'disposal_method' => $method,
                    'disposal_date'   => Carbon::today()->subDays(rand(1, 20))->toDateString(),
                    'reason'          => $reason,
                    'realised_value'  => $realised,
                    'recipient'       => $method === 'donated' ? 'Adarsh Village School' : ($method === 'sold' ? 'Green Recyclers' : null),
                ]);

                // Approve all but the last (leave one pending approval).
                if ($i < count($reserved) - 1) {
                    $service->approve($disposal->fresh());
                }
            } catch (\Throwable) {
            }
        }
    }

    // --- Audits --------------------------------------------------------------

    private function seedAudits(): void
    {
        $service = app(AuditService::class);

        // A completed, school-wide verification with a few exceptions.
        $audit = $service->create([
            'title' => 'Annual Stock Verification ' . Carbon::today()->year,
            'scope' => 'all',
            'notes' => 'Whole-school physical verification.',
        ]);

        $lines   = $audit->lines()->get();
        $results = [];
        foreach ($lines as $n => $line) {
            $result = match (true) {
                $n % 11 === 0 => 'missing',
                $n % 7 === 0  => 'misplaced',
                $n % 13 === 0 => 'damaged',
                default       => 'present',
            };
            $results[$line->id] = [
                'result'         => $result,
                'found_location' => $result === 'misplaced' ? 'Store Room (relocated)' : null,
                'remark'         => $result === 'missing' ? 'Not found during sweep — to investigate.' : null,
            ];
        }
        $service->recordResults($audit, $results);
        $service->complete($audit->fresh());

        // A second, still-open session scoped to the Computer Lab.
        $service->create([
            'title' => 'Computer Lab spot-check',
            'scope' => 'location',
            'location' => 'Computer Lab',
            'notes' => 'Term-start spot check.',
        ]);
    }
}
