<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\TransportRoute;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;

class TransportRouteHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'general.transport_route';
    }

    public function description(): string
    {
        return 'View school transport routes, bus timings, and driver details';
    }

    public function domain(): string
    {
        return 'transport';
    }

    public function keywords(): array
    {
        return ['transport', 'bus', 'van', 'route', 'routes', 'driver'];
    }

    public function priority(): int
    {
        return 35;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $school = $this->getSchool($schoolId);

        $query = TransportRoute::where('school_id', $schoolId)->with(['vehicle', 'stops' => function($q) {
            $q->orderBy('stop_order');
        }]);

        if ($this->isParentPortal($portal)) {
            // For parents, try to show only routes assigned to their children
            $studentIds = $this->resolveParentStudentIds($user, $schoolId);
            
            if (!empty($studentIds)) {
                // Find routes where the student is assigned
                $routeIds = \App\Models\StudentTransport::whereIn('student_id', $studentIds)
                    ->where('status', 'active')
                    ->pluck('transport_route_id')
                    ->unique()
                    ->toArray();
                
                if (!empty($routeIds)) {
                    $query->whereIn('id', $routeIds);
                } else {
                    return ['error' => 'No transport routes are assigned to your child.'];
                }
            }
        }

        $routes = $query->limit(5)->get();

        if ($routes->isEmpty()) {
            return ['error' => 'No transport routes found.'];
        }

        return [
            'currency_symbol' => $school->currency_symbol ?? '₹',
            'is_parent'       => $this->isParentPortal($portal),
            'data'            => $routes->map(function ($r) {
                return [
                    'name'         => $r->name,
                    'fare'         => (float) $r->fare,
                    'start_time'   => $r->start_time ? Carbon::parse($r->start_time)->format('h:i A') : 'N/A',
                    'vehicle'      => $r->vehicle ? "{$r->vehicle->vehicle_number} ({$r->vehicle->vehicle_model})" : 'N/A',
                    'driver'       => $r->vehicle && $r->vehicle->driver_name ? $r->vehicle->driver_name : 'N/A',
                    'driver_phone' => $r->vehicle && $r->vehicle->driver_phone ? $r->vehicle->driver_phone : 'N/A',
                    'stops'        => $r->stops->pluck('stop_name')->toArray(),
                ];
            })->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "🚌 {$data['error']}";
        }

        $title = $data['is_parent'] ? "🚌 **Your Child's Transport Route**\n" : "🚌 **School Transport Routes**\n";
        $lines = [$title];

        $cs = $data['currency_symbol'];

        foreach ($data['data'] as $route) {
            $lines[] = "### 📍 {$route['name']}";
            
            $lines[] = $this->buildSummaryBlock([
                'timing'  => "⏰ Start Time: {$route['start_time']}",
                'vehicle' => "🚍 Vehicle: {$route['vehicle']}",
                'driver'  => "👨‍✈️ Driver: {$route['driver']} ({$route['driver_phone']})",
                'fare'    => "💰 Fare: {$cs}" . number_format($route['fare'], 2),
            ]);
            
            if (!empty($route['stops'])) {
                $lines[] = "**Stops:** " . implode(' ➡️ ', $route['stops']);
            }
            
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
