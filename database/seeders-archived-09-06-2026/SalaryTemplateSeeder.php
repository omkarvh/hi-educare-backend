<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SalaryTemplate;
use App\Models\School;

class SalaryTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Fetch all schools to seed templates for each school context
        $schools = School::all();

        foreach ($schools as $school) {
            // 1. Senior Faculty / Grade 1
            SalaryTemplate::firstOrCreate([
                'school_id' => $school->id,
                'name' => 'Senior Faculty (Grade 1)',
            ], [
                'basic_salary' => 35000.00,
                'earnings' => [
                    'HRA' => 7000.00,
                    'DA' => 4200.00,
                    'TA' => 2000.00,
                ],
                'deductions' => [
                    'Welfare Fund' => 150.00,
                ],
                'enable_pf' => true,
                'pf_rate_percentage' => 12.00,
                'enable_esi' => true,
                'esi_rate_percentage' => 0.75,
                'enable_pt' => true,
                'pt_state' => 'Maharashtra',
                'enable_tds' => false,
                'tds_deduction_amount' => 0.00,
            ]);

            // 2. Admin Officer
            SalaryTemplate::firstOrCreate([
                'school_id' => $school->id,
                'name' => 'Administrative Officer',
            ], [
                'basic_salary' => 25000.00,
                'earnings' => [
                    'HRA' => 5000.00,
                    'DA' => 3000.00,
                    'Conveyance' => 1500.00,
                ],
                'deductions' => [
                    'Staff Association' => 100.00,
                ],
                'enable_pf' => true,
                'pf_rate_percentage' => 12.00,
                'enable_esi' => true,
                'esi_rate_percentage' => 0.75,
                'enable_pt' => true,
                'pt_state' => 'Karnataka',
                'enable_tds' => false,
                'tds_deduction_amount' => 0.00,
            ]);

            // 3. Lab Assistant / Junior Clerk
            SalaryTemplate::firstOrCreate([
                'school_id' => $school->id,
                'name' => 'Junior Assistant / Lab Staff',
            ], [
                'basic_salary' => 18000.00,
                'earnings' => [
                    'HRA' => 3600.00,
                    'DA' => 2160.00,
                ],
                'deductions' => [
                    'Welfare Fund' => 100.00,
                ],
                'enable_pf' => true,
                'pf_rate_percentage' => 12.00,
                'enable_esi' => true,
                'esi_rate_percentage' => 0.75,
                'enable_pt' => true,
                'pt_state' => 'Telangana',
                'enable_tds' => false,
                'tds_deduction_amount' => 0.00,
            ]);
        }
    }
}
