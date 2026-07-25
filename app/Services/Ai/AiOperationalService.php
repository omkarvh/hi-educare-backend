<?php

namespace App\Services\Ai;

use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AiOperationalService
{
    /**
     * Get recent Front Office logs (Visitors, Calls).
     */
    public function getFrontOfficeLogs(School $school): array
    {
        // Assuming models exist, if not, returning placeholder structure based on likely schema
        // Core features usually have 'visitors_book' or similar table
        
        // Placeholder check - replace with actual model if varies
        $visitors = DB::table('visitors_book')
            ->where('school_id', $school->id)
            ->orderBy('date', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($v) => "{$v->name} ({$v->purpose}) - " . Carbon::parse($v->date)->format('d M'))
            ->toArray();

        $calls = DB::table('general_calls')
            ->where('school_id', $school->id)
            ->orderBy('date', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($c) => "{$c->name} ({$c->call_type}): {$c->note} - " . Carbon::parse($c->date)->format('d M'))
            ->toArray();

        return [
            'recent_visitors' => $visitors,
            'recent_calls' => $calls
        ];
    }

    /**
     * Get User Audit Logs (Critical actions).
     */
    public function getUserAudits(School $school): array
    {
        // Using OwenIt\Auditing or custom 'logs' table
        // Placeholder implementation
        return [
            'message' => 'Audit log analysis is ready to be connected.',
            'recent_critical_actions' => []
        ];
    }
}
