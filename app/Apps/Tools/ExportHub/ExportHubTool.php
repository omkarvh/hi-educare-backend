<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub;

use App\Apps\Core\BaseTool;

/**
 * Data Export Hub — column-intelligent data exports for any module.
 *
 * Pick an entity, pick exactly the columns you want (including custom
 * fields), filter, preview, download XLSX/CSV. Adding a new exportable
 * entity = one Source class + one SourceRegistry line.
 */
class ExportHubTool extends BaseTool
{
    public function key(): string
    {
        return 'data_import_export';
    }

    public function name(): string
    {
        return 'Data Export Hub';
    }

    public function description(): string
    {
        return 'Export any module\'s data with column-level selection, custom fields, filters, and Excel/CSV downloads.';
    }

    public function icon(): string
    {
        return 'fas fa-exchange-alt';
    }

    public function route(): string
    {
        return 'school.apps.export.index';
    }

    public function roles(): array
    {
        return ['school_admin'];
    }

    public function category(): string
    {
        return 'utility';
    }
}
