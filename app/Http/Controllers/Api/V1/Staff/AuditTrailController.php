<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;
use Illuminate\Http\JsonResponse;

class AuditTrailController extends Controller
{
    /**
     * Get the audit trail logs formatted for mobile.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            $perPage = $request->input('per_page', 20);
            $eventFilter = $request->input('event');
            $sortOrder = $request->input('sort', 'desc');

            $query = Audit::with('user:id,name')
                ->where('school_id', $user->school_id);

            if (!empty($eventFilter)) {
                $query->whereIn('event', explode(',', $eventFilter));
            }

            $audits = $query->orderBy('created_at', $sortOrder === 'asc' ? 'asc' : 'desc')
                ->paginate($perPage);

            $formattedAudits = $audits->getCollection()->map(function ($audit) {
                $model = Str::afterLast($audit->auditable_type, '\\');
                $modelFormatted = Str::title(str_replace('_', ' ', $model));

                $changes = [];

                if ($audit->event === 'updated') {
                    foreach ($audit->new_values as $attribute => $newValue) {
                        $oldValue = $audit->old_values[$attribute] ?? 'null';
                        if ($oldValue != $newValue) {
                            $attributeFormatted = Str::title(str_replace('_', ' ', $attribute));
                            $changes[] = "Changed {$attributeFormatted} from '{$oldValue}' to '{$newValue}'";
                        }
                    }
                } elseif ($audit->event === 'deleted') {
                    foreach ($audit->old_values as $attribute => $value) {
                        $attributeFormatted = Str::title(str_replace('_', ' ', $attribute));
                        $changes[] = "{$attributeFormatted} was '{$value}'";
                    }
                }

                return [
                    'id' => $audit->id,
                    'user_name' => $audit->user->name ?? 'System',
                    'event' => $audit->event,
                    'model' => $modelFormatted,
                    'record_id' => $audit->auditable_id,
                    'changes' => $changes,
                    'created_at' => $audit->created_at->format('d M, Y h:i A'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'audits' => $formattedAudits,
                    'pagination' => [
                        'current_page' => $audits->currentPage(),
                        'last_page' => $audits->lastPage(),
                        'total' => $audits->total(),
                        'has_more' => $audits->hasMorePages(),
                    ],
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Staff App Audit Trail Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Unable to load audit trail data.'
            ], 500);
        }
    }
}
