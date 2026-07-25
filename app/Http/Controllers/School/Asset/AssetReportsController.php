<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDepreciationEntry;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenance;
use App\Models\AssetMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Spec-driven asset reports. Each report is a single definition (title +
 * headings + a row generator); one set of show/pdf/excel actions renders them
 * all, so adding a report is just one array entry.
 */
class AssetReportsController extends Controller
{
    public function index()
    {
        $reports = collect($this->definitions())->map(fn ($d, $key) => [
            'key'   => $key,
            'title' => $d['title'],
            'icon'  => $d['icon'],
            'desc'  => $d['desc'],
        ])->values();

        return view('school.asset.reports.index', compact('reports'));
    }

    public function show(string $report)
    {
        $def = $this->resolve($report);
        $rows = ($def['rows'])();

        return view('school.asset.reports.table', [
            'key'      => $report,
            'title'    => $def['title'],
            'headings' => $def['headings'],
            'rows'     => $rows,
        ]);
    }

    public function pdf(string $report)
    {
        $def  = $this->resolve($report);
        $rows = ($def['rows'])();

        return Pdf::loadView('school.asset.reports.pdf', [
            'title'    => $def['title'],
            'headings' => $def['headings'],
            'rows'     => $rows,
            'school'   => auth()->user()->school,
        ])->download($report . '_' . now()->format('Y_m_d_His') . '.pdf');
    }

    public function excel(string $report): StreamedResponse
    {
        $def  = $this->resolve($report);
        $rows = ($def['rows'])();

        return response()->streamDownload(function () use ($def, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, $def['headings']);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $report . '_' . now()->format('Y_m_d_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // --- Definitions ---------------------------------------------------------

    private function resolve(string $report): array
    {
        $defs = $this->definitions();
        abort_unless(isset($defs[$report]), 404);

        return $defs[$report];
    }

    private function definitions(): array
    {
        $money = fn ($v) => number_format((float) $v, 2);
        $date  = fn ($d) => $d ? Carbon::parse($d)->format('d M Y') : '';

        return [
            'register' => [
                'title' => 'Asset Register', 'icon' => 'fas fa-cubes',
                'desc'  => 'Full list of every fixed asset with status and value.',
                'headings' => ['Tag', 'Name', 'Category', 'Status', 'Condition', 'Location', 'Purchase Date', 'Purchase Cost', 'Book Value'],
                'rows' => fn () => Asset::with('category')->orderBy('name')->get()->map(fn ($a) => [
                    $a->asset_tag, $a->name, $a->category->name ?? '—', $a->status_label, $a->condition_label,
                    $a->location ?? '—', $date($a->purchase_date), $money($a->purchase_cost), $money($a->book_value),
                ]),
            ],
            'depreciation' => [
                'title' => 'Depreciation Register', 'icon' => 'fas fa-chart-line',
                'desc'  => 'Every posted depreciation period, newest first.',
                'headings' => ['Tag', 'Asset', 'Period', 'FY', 'Method', 'Opening', 'Depreciation', 'Accumulated', 'Closing'],
                'rows' => fn () => AssetDepreciationEntry::with('asset')->orderByDesc('period_end')->get()->map(fn ($e) => [
                    $e->asset->asset_tag ?? '—', $e->asset->name ?? '—', $e->period_end->format('M Y'), $e->financial_year,
                    config('asset.depreciation_methods.' . $e->method), $money($e->opening_book_value),
                    $money($e->depreciation_amount), $money($e->accumulated_depreciation), $money($e->closing_book_value),
                ]),
            ],
            'custody' => [
                'title' => 'Custody / Allocation Register', 'icon' => 'fas fa-people-carry',
                'desc'  => 'Who holds (or held) each asset.',
                'headings' => ['Tag', 'Asset', 'Holder', 'Type', 'Assigned', 'Expected Return', 'Returned', 'Status'],
                'rows' => fn () => AssetAssignment::with('asset')->latest('assigned_date')->get()->map(fn ($a) => [
                    $a->asset->asset_tag ?? '—', $a->asset->name ?? '—', $a->assignee_name, $a->assignable_type_label,
                    $date($a->assigned_date), $date($a->expected_return_date), $date($a->returned_date), ucfirst($a->status),
                ]),
            ],
            'maintenance' => [
                'title' => 'Maintenance History', 'icon' => 'fas fa-tools',
                'desc'  => 'All maintenance work logs and their cost.',
                'headings' => ['Tag', 'Asset', 'Type', 'Status', 'Reported', 'Completed', 'Cost', 'By / Vendor'],
                'rows' => fn () => AssetMaintenance::with(['asset', 'performedBy', 'vendor'])->latest('reported_date')->get()->map(fn ($m) => [
                    $m->asset->asset_tag ?? '—', $m->asset->name ?? '—', ucfirst($m->maintenance_type), $m->status_label,
                    $date($m->reported_date), $date($m->completed_date), $money($m->cost),
                    $m->performedBy->name ?? ($m->vendor->name ?? $m->external_provider ?? '—'),
                ]),
            ],
            'warranty' => [
                'title' => 'Warranty Expiry', 'icon' => 'fas fa-shield-alt',
                'desc'  => 'Assets with a warranty, soonest expiry first.',
                'headings' => ['Tag', 'Asset', 'Provider', 'Expiry', 'Days Left', 'Insured'],
                'rows' => fn () => Asset::whereNotNull('warranty_expiry_date')->orderBy('warranty_expiry_date')->get()->map(fn ($a) => [
                    $a->asset_tag, $a->name, $a->warranty_provider ?? '—', $date($a->warranty_expiry_date),
                    (string) Carbon::today()->diffInDays($a->warranty_expiry_date, false), $a->is_insured ? 'Yes' : 'No',
                ]),
            ],
            'disposals' => [
                'title' => 'Disposal Register', 'icon' => 'fas fa-recycle',
                'desc'  => 'Disposed / retired assets and gain/loss.',
                'headings' => ['Tag', 'Asset', 'Method', 'Date', 'Realised', 'Book Value', 'Gain/Loss', 'Status'],
                'rows' => fn () => AssetDisposal::with('asset')->latest('disposal_date')->get()->map(fn ($d) => [
                    $d->asset->asset_tag ?? '—', $d->asset->name ?? '—', $d->method_label, $date($d->disposal_date),
                    $money($d->realised_value), $money($d->book_value_at_disposal), $money($d->gain_loss), ucfirst(str_replace('_', ' ', $d->status)),
                ]),
            ],
            'movements' => [
                'title' => 'Movement Ledger', 'icon' => 'fas fa-exchange-alt',
                'desc'  => 'The full lifecycle event timeline across all assets.',
                'headings' => ['Date', 'Tag', 'Asset', 'Event', 'From', 'To', 'By', 'Remarks'],
                'rows' => fn () => AssetMovement::with(['asset', 'mover'])->latest('moved_at')->limit(5000)->get()->map(fn ($m) => [
                    optional($m->moved_at)->format('d M Y H:i'), $m->asset->asset_tag ?? '—', $m->asset->name ?? '—',
                    $m->type_label, $m->from_location ?? $m->from_label ?? '', $m->to_location ?? $m->to_label ?? '',
                    $m->mover->name ?? '—', $m->remarks ?? '',
                ]),
            ],
        ];
    }
}
