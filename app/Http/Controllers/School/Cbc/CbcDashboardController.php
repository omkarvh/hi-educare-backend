<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\CbcAssessment;
use App\Models\CbcCompetency;
use App\Models\CbcStrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CbcDashboardController extends Controller
{
    public function index(): View
    {
        $strandCount     = CbcStrand::count();
        $competencyCount = CbcCompetency::count();
        $assessmentCount = CbcAssessment::count();

        return view('school.cbc.dashboard', compact(
            'strandCount',
            'competencyCount',
            'assessmentCount',
        ));
    }

    public function seedDemo(): RedirectResponse
    {
        try {
            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\CbcDemoDataSeeder',
                '--force' => true,
            ]);

            $output = Artisan::output();
            Log::info('CBC Demo Data seeded successfully', ['output' => $output]);

            return redirect()->back()->with('success', 'CBC demo data seeded successfully! Competencies, Strands, Assessments, Scores, and Pathways have been created.');
        } catch (\Throwable $e) {
            Log::error('CBC Demo Data seed failed', ['error' => $e->getMessage()]);

            return redirect()->back()->with('error', 'Failed to seed demo data: ' . $e->getMessage());
        }
    }
}

