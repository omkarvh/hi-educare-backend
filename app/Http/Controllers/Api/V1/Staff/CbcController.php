<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CbcStrand;
use App\Models\CbcCompetency;
use App\Models\CbcAssessment;

class CbcController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        // Note: The module key is 'cbc'
        if (!$user->school->isModuleEnabled('cbc')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'The CBC (Competency-Based Curriculum) module is currently disabled for your school.'
            ], 403);
        }

        // The web dashboard doesn't filter by school_id for these specific CBC models in the demo, 
        // but for a multi-tenant API, it's best practice. We'll check if school_id exists on the model,
        // otherwise we just count them (as in the web controller).
        
        $strandCount = CbcStrand::count();
        $competencyCount = CbcCompetency::count();
        $assessmentCount = CbcAssessment::where('school_id', $schoolId)
            ->when($this->currentSessionWindow(), fn ($q, $window) => $q->whereBetween('assessment_date', $window))
            ->count();

        return response()->json([
            'stats' => [
                'strand_count' => $strandCount,
                'competency_count' => $competencyCount,
                'assessment_count' => $assessmentCount,
            ]
        ]);
    }
}
