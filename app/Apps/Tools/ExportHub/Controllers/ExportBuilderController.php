<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Controllers;

use App\Apps\Tools\ExportHub\Models\AppsExportLog;
use App\Apps\Tools\ExportHub\Services\ExportRunner;
use App\Apps\Tools\ExportHub\Services\SpreadsheetWriter;
use App\Apps\Tools\ExportHub\Sources\SourceRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ExportBuilderController extends Controller
{
    public function __construct(
        private ExportRunner $runner,
        private SpreadsheetWriter $writer,
    ) {
    }

    /** Builder page: filters + grouped column picker + presets + preview. */
    public function builder(string $sourceKey)
    {
        $source = SourceRegistry::get($sourceKey);

        $presets = \App\Apps\Tools\ExportHub\Models\AppsExportPreset::where('source_key', $source->key())
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id'      => $p->id,
                'name'    => $p->name,
                'columns' => $p->columns_json,
                'filters' => $p->filters_json ?? (object) [],
            ])
            ->values();

        return view('apps.tools.export-hub.builder', [
            'source'         => $source,
            'columnGroups'   => $source->allColumnGroups(),
            'filterSchema'   => $source->filterSchema(),
            'defaultColumns' => $source->defaultColumns(),
            'bundles'        => $source->bundles(),
            'presets'        => $presets,
        ]);
    }

    /** AJAX: total matching rows + first 10 resolved rows for the selection. */
    public function preview(Request $request, string $sourceKey)
    {
        $source = SourceRegistry::get($sourceKey);
        [$filters, $columns] = $this->parseSelection($request, $sourceKey);

        if ($columns === []) {
            return response()->json(['message' => 'Select at least one column.'], 422);
        }

        $rows = iterator_to_array($this->runner->rows($source, $filters, $columns, 10), false);

        return response()->json([
            'headers'   => $this->runner->headers($columns),
            'rows'      => $rows,
            'total'     => $this->runner->count($source, $filters),
            'sensitive' => $this->runner->containsSensitive($columns),
        ]);
    }

    /** Full export download (CSV or XLSX) + audit log row. */
    public function download(Request $request, string $sourceKey)
    {
        $source = SourceRegistry::get($sourceKey);
        [$filters, $columns] = $this->parseSelection($request, $sourceKey);

        abort_if($columns === [], 422, 'Select at least one column.');

        $format = $request->input('format') === 'xlsx' ? 'xlsx' : 'csv';

        $filename = Str::slug($source->label()) . '-export-' . now()->format('Y-m-d-Hi') . '.' . $format;

        $headers = $this->runner->headers($columns);
        $rows    = $this->runner->rows($source, $filters, $columns);

        $user     = Auth::user();
        $logAfter = function (int $rowCount) use ($user, $source, $format, $columns, $filters) {
            AppsExportLog::create([
                'school_id'          => $user->school_id,
                'user_id'            => $user->id,
                'source_key'         => $source->key(),
                'format'             => $format,
                'row_count'          => $rowCount,
                'column_count'       => count($columns),
                'columns_json'       => array_keys($columns),
                'filters_json'       => $filters,
                'contains_sensitive' => $this->runner->containsSensitive($columns),
            ]);
        };

        if ($format === 'xlsx') {
            return $this->writer->streamXlsx($filename, $source->label(), $headers, $rows, $logAfter);
        }

        return $this->writer->streamCsv($filename, $headers, $rows, $logAfter);
    }

    /**
     * Pull filters + validated/ordered columns out of the request.
     * Filters are whitelisted against the source's declared schema keys.
     *
     * @return array{0: array<string, string>, 1: array<string, array<string, mixed>>}
     */
    private function parseSelection(Request $request, string $sourceKey): array
    {
        $source = SourceRegistry::get($sourceKey);

        $allowedFilterKeys = array_column($source->filterSchema(), 'key');
        $rawFilters        = (array) $request->input('filters', []);

        $filters = [];
        foreach ($allowedFilterKeys as $key) {
            $value = $rawFilters[$key] ?? null;
            if ($value !== null && $value !== '') {
                $filters[$key] = (string) $value;
            }
        }

        $columns = $this->runner->selectColumns($source, (array) $request->input('columns', []));

        return [$filters, $columns];
    }
}
