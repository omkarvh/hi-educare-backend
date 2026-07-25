<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Controllers;

use App\Apps\Tools\ExportHub\Models\AppsExportLog;
use App\Apps\Tools\ExportHub\Sources\SourceRegistry;
use App\Http\Controllers\Controller;

class ExportHubController extends Controller
{
    /** Dashboard — source cards + recent export activity. */
    public function index()
    {
        $sources = SourceRegistry::all();

        $recentLogs = AppsExportLog::with('user:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $sourceLabels = [];
        foreach ($sources as $source) {
            $sourceLabels[$source->key()] = $source->label();
        }

        return view('apps.tools.export-hub.index', [
            'sources'      => $sources,
            'recentLogs'   => $recentLogs,
            'sourceLabels' => $sourceLabels,
        ]);
    }
}
