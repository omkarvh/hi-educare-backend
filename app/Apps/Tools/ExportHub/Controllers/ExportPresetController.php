<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Controllers;

use App\Apps\Tools\ExportHub\Models\AppsExportPreset;
use App\Apps\Tools\ExportHub\Sources\SourceRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExportPresetController extends Controller
{
    /** Save the current column/filter selection as a reusable preset. */
    public function store(Request $request, string $sourceKey)
    {
        $source = SourceRegistry::get($sourceKey);

        $validated = $request->validate([
            'name'      => 'required|string|max:120',
            'columns'   => 'required|array|min:1',
            'columns.*' => 'string|max:80',
            'filters'   => 'nullable|array',
        ]);

        // Whitelist against the source's declared columns and filters.
        $validKeys = array_keys($source->allColumns());
        $columns   = array_values(array_intersect($validated['columns'], $validKeys));

        abort_if($columns === [], 422, 'No valid columns in selection.');

        $allowedFilterKeys = array_column($source->filterSchema(), 'key');
        $filters = array_filter(
            array_intersect_key((array) ($validated['filters'] ?? []), array_flip($allowedFilterKeys)),
            fn ($v) => $v !== null && $v !== ''
        );

        $user = Auth::user();

        $preset = AppsExportPreset::create([
            'school_id'    => $user->school_id,
            'user_id'      => $user->id,
            'source_key'   => $source->key(),
            'name'         => $validated['name'],
            'columns_json' => $columns,
            'filters_json' => $filters,
            'is_shared'    => true,
        ]);

        return response()->json([
            'id'      => $preset->id,
            'name'    => $preset->name,
            'columns' => $preset->columns_json,
            'filters' => $preset->filters_json ?? (object) [],
        ], 201);
    }

    /** Delete a saved preset (school-scoped via the global scope). */
    public function destroy(AppsExportPreset $preset)
    {
        $preset->delete();

        return response()->json(['ok' => true]);
    }
}
