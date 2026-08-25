<?php

declare(strict_types=1);

namespace App\Apps\Tools\FinancialAnalytics;

use App\Apps\Core\BaseTool;

class FinancialAnalyticsTool extends BaseTool
{
    public function key(): string
    {
        return 'financial_analytics';
    }

    public function name(): string
    {
        return 'Financial Analytics & Reports';
    }

    public function description(): string
    {
        return 'Advanced P&L, Cash Flow summaries, and Tally exports.';
    }

    public function icon(): string
    {
        return 'fas fa-chart-pie';
    }

    public function route(): string
    {
        return 'school.apps.fa.index';
    }

    public function roles(): array
    {
        return ['school_admin', 'accountant'];
    }

    /** Must be a key from config/apps.php — anything else falls out of every gallery filter. */
    public function category(): string
    {
        return 'analytics';
    }

    public function version(): string
    {
        return '1.0.0';
    }
}
