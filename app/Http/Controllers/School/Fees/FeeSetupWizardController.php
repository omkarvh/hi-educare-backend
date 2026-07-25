<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Services\Academic\AcademicYearService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * FeeSetupWizardController — the friendly front door onto fee setup.
 *
 * A school opening the fee module for the first time meets three empty layers
 * (fee types → fee groups → a per-installment dated grid) and has to hand-type
 * up to twelve dated rows correctly before collecting a single rupee. That blank
 * canvas is the single biggest onboarding-support cost.
 *
 * This wizard removes it. The school PICKS a frequency (monthly / quarterly /…),
 * types one total amount and one start date, and the schedule — installment
 * labels, split amounts, due dates — is generated for them. Under the hood it
 * produces exactly what the manual Fee Group screen produces: distinct fee types
 * (one per installment, because the fee_group_fee_type pivot is keyed on
 * fee_type_id) synced onto a fee group with per-row amount + due_date. No new
 * data model, no migration — just a guided path onto existing machinery.
 *
 * v1 scope: tuition only (the 80% case). Transport/exam/etc. remain the manual
 * screen for now.
 */
class FeeSetupWizardController extends Controller
{
    /**
     * Supported frequencies: installment count + the month-step between due dates.
     * Keyed by the value the form posts.
     */
    private const FREQUENCIES = [
        'monthly'     => ['count' => 12, 'step' => 1,  'label' => 'Monthly',     'noun' => 'Month'],
        'quarterly'   => ['count' => 4,  'step' => 3,  'label' => 'Quarterly',   'noun' => 'Quarter'],
        'termly'      => ['count' => 3,  'step' => 4,  'label' => 'Termly',      'noun' => 'Term'],
        'half_yearly' => ['count' => 2,  'step' => 6,  'label' => 'Half-Yearly', 'noun' => 'Half'],
        'annual'      => ['count' => 1,  'step' => 12, 'label' => 'One-Time Annual', 'noun' => 'Year'],
    ];

    public function index(Request $request, AcademicYearService $years): View
    {
        $session = $years->currentOrNull();

        // Prefill the start date with the session's own start, so the generated
        // due dates line up with the academic year out of the box.
        $defaultStart = $session?->start_date
            ? Carbon::parse($session->start_date)->toDateString()
            : now()->toDateString();

        $data = [
            'activeTab'    => 'setup-wizard',
            'frequencies'  => self::FREQUENCIES,
            'defaultStart' => $defaultStart,
            'sessionName'  => $session?->name,
        ];

        // The slide-in drawer fetches just the form body; a direct visit or a
        // no-JS fallback gets the full page. Same body partial feeds both, so the
        // two entry points can never drift apart.
        return $request->ajax()
            ? view('school.fees.setup-wizard._wizard_body', $data)
            : view('school.fees.setup-wizard.index', $data);
    }

    /**
     * AJAX preview — same schedule the store() will persist, so what the school
     * confirms is exactly what gets created. No writes.
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'frequency'    => ['required', 'string', 'in:' . implode(',', array_keys(self::FREQUENCIES))],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'start_date'   => ['required', 'date'],
            'lead_days'    => ['nullable', 'integer', 'min:0', 'max:90'],
        ]);

        $schedule = $this->buildSchedule(
            $data['frequency'], (float) $data['total_amount'], $data['start_date'], (int) ($data['lead_days'] ?? 0)
        );

        return response()->json([
            'schedule' => array_map(fn ($r) => [
                'label'       => $r['label'],
                'amount'      => number_format($r['amount'], 2, '.', ''),
                'demand_date' => Carbon::parse($r['demand_date'])->format('d M, Y'),
                'due_date'    => Carbon::parse($r['due_date'])->format('d M, Y'),
            ], $schedule),
            'total' => number_format(array_sum(array_column($schedule, 'amount')), 2, '.', ''),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_name'   => ['required', 'string', 'max:255'],
            'frequency'    => ['required', 'string', 'in:' . implode(',', array_keys(self::FREQUENCIES))],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'start_date'   => ['required', 'date'],
            'lead_days'    => ['nullable', 'integer', 'min:0', 'max:90'],
            'fine_type'    => ['required', 'in:none,fixed,percentage'],
            'fine_amount'  => ['nullable', 'numeric', 'min:0'],
        ]);

        $schedule = $this->buildSchedule(
            $data['frequency'], (float) $data['total_amount'], $data['start_date'], (int) ($data['lead_days'] ?? 0)
        );

        try {
            DB::transaction(function () use ($data, $schedule) {
                // updateOrCreate by name so re-running the wizard for the same group
                // adjusts it in place rather than spawning duplicates.
                $group = FeeGroup::updateOrCreate(
                    ['name' => $data['group_name']],
                    ['description' => 'Created by Fee Setup Wizard (' . self::FREQUENCIES[$data['frequency']]['label'] . ').']
                );

                $sync = [];
                foreach ($schedule as $row) {
                    // One distinct fee type per installment — the pivot is keyed on
                    // fee_type_id, so the same type cannot appear twice in a group.
                    // firstOrCreate keeps the type list stable across re-runs and lets
                    // it be reused (with a different pivot amount) by other class groups.
                    $feeType = FeeType::firstOrCreate(
                        ['name' => $row['label']],
                        ['fee_code' => $row['code'], 'description' => 'Auto-generated tuition installment.']
                    );

                    $sync[$feeType->id] = [
                        'amount'      => $row['amount'],
                        'due_date'    => $row['due_date'],
                        'demand_date' => $row['demand_date'],
                        'fine_type'   => $data['fine_type'],
                        'fine_amount' => $data['fine_type'] === 'none' ? 0 : ($data['fine_amount'] ?? 0),
                    ];
                }

                $group->feeTypes()->sync($sync);
            });
        } catch (\Throwable $e) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Could not create the fee structure: ' . $e->getMessage()], 500);
            }

            return redirect()->back()->withInput()
                ->with('error', 'Could not create the fee structure: ' . $e->getMessage());
        }

        $message = 'Fee structure "' . $data['group_name'] . '" created with ' . count($schedule)
            . ' installment(s). Assign it to a class from Assign Fees to start collecting.';

        // Drawer submit expects JSON (it toasts and redirects client-side); a full
        // page submit gets the usual flash-and-redirect.
        if ($request->ajax()) {
            return response()->json([
                'message'  => $message,
                'redirect' => route('school.fee-groups.index'),
            ]);
        }

        return redirect()->route('school.fee-groups.index')->with('success', $message);
    }

    /**
     * Build the installment schedule: label, code, amount, demand date and due
     * date per row.
     *
     * Amounts are split evenly, with the rounding remainder pushed onto the LAST
     * installment so the installments always sum to EXACTLY the total the school
     * typed — never a rupee off from a division that didn't come out clean.
     *
     * demand_date is the visibility gate: a parent sees an installment only once
     * its demand date has arrived (see Parent\FeeController). Defaulting it to the
     * due date makes a 12-month structure reveal itself one month at a time,
     * instead of dumping the whole year on the parent up front. $leadDays pulls it
     * earlier, so each installment can appear a few days before it is due.
     *
     * @return array<int, array{label: string, code: string, amount: float, demand_date: string, due_date: string}>
     */
    private function buildSchedule(string $frequency, float $total, string $startDate, int $leadDays = 0): array
    {
        $meta  = self::FREQUENCIES[$frequency];
        $count = $meta['count'];
        $start = Carbon::parse($startDate)->startOfDay();

        $per       = round($total / $count, 2);
        $allButLast = $per * ($count - 1);
        $lastAmount = round($total - $allButLast, 2);

        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            // addMonthsNoOverflow: a start on the 31st must not skip a short month.
            $due    = $start->copy()->addMonthsNoOverflow($i * $meta['step']);
            $demand = $due->copy()->subDays($leadDays);

            [$label, $code] = $this->periodLabel($frequency, $meta, $i, $due);

            $rows[] = [
                'label'       => $label,
                'code'        => $code,
                'amount'      => $i === $count - 1 ? $lastAmount : $per,
                'demand_date' => $demand->toDateString(),
                'due_date'    => $due->toDateString(),
            ];
        }

        return $rows;
    }

    /**
     * Human label + a short unique-ish fee code for installment $i.
     * Monthly reads as month names ("April Fee"); the rest as numbered periods
     * ("Quarter 1 Fee", "Term 2 Fee").
     *
     * @return array{0: string, 1: string}
     */
    private function periodLabel(string $frequency, array $meta, int $i, Carbon $due): array
    {
        if ($frequency === 'monthly') {
            return [$due->format('F') . ' Fee', 'TF-' . strtoupper($due->format('M'))];
        }

        if ($frequency === 'annual') {
            return ['Annual Fee', 'TF-ANNUAL'];
        }

        $n = $i + 1;

        return [$meta['noun'] . ' ' . $n . ' Fee', 'TF-' . strtoupper(substr($meta['noun'], 0, 1)) . $n];
    }
}
