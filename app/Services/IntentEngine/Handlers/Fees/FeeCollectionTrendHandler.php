<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Fees;

use App\Models\FeeDeposit;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FeeCollectionTrendHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'fees.collection_trend';
    }

    public function description(): string
    {
        return 'View monthly fee collection trends over the academic session';
    }

    public function domain(): string
    {
        return 'fees';
    }

    public function keywords(): array
    {
        return ['fee', 'fees', 'collection'];
    }

    public function requiredContext(): array
    {
        return ['trend', 'trends', 'history', 'over time', 'monthly', 'graph', 'chart'];
    }

    public function priority(): int
    {
        return 60;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Fee collection trends are only available for school staff.'];
        }

        $session = $this->getCurrentSession($schoolId);
        if (!$session) {
            return ['error' => 'No active academic session found.'];
        }
        
        $school = $this->getSchool($schoolId);

        $query = FeeDeposit::where('school_id', $schoolId)
            ->whereBetween('payment_date', [$session->start_date, $session->end_date]);

        // Group by month
        $trends = $query->select(
            DB::raw('YEAR(payment_date) as year'),
            DB::raw('MONTH(payment_date) as month'),
            DB::raw('SUM(amount) as total')
        )
        ->groupBy('year', 'month')
        ->orderBy('year')
        ->orderBy('month')
        ->get();

        if ($trends->isEmpty()) {
            return ['error' => 'No fee collection data found for the current session.'];
        }

        $data = [];
        $maxAmount = $trends->max('total');
        
        foreach ($trends as $t) {
            $date = Carbon::create($t->year, $t->month, 1);
            
            $data[] = [
                'month'  => $date->format('M Y'),
                'amount' => (float) $t->total,
                'ratio'  => $maxAmount > 0 ? ($t->total / $maxAmount) : 0,
            ];
        }

        return [
            'session'         => $session->name,
            'currency_symbol' => $school->currency_symbol ?? '₹',
            'data'            => $data,
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        $cs = $data['currency_symbol'];
        $lines = [
            "📈 **Monthly Fee Collection Trend**",
            "📅 **Session:** {$data['session']}",
            '',
        ];

        // Draw a simple markdown bar chart relative to the max amount
        foreach ($data['data'] as $point) {
            $barLength = (int) round($point['ratio'] * 20); // max 20 blocks
            $bar = str_repeat('█', $barLength);
            
            $formattedAmount = "{$cs}" . number_format($point['amount']);
            $lines[] = "`" . str_pad($point['month'], 8) . "` | {$bar} **{$formattedAmount}**";
        }

        return implode("\n", $lines);
    }
}
