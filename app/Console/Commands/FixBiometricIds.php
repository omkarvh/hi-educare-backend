<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Student;
use App\Models\Staff;
use App\Models\School\BiometricDeviceUser;
use Illuminate\Support\Facades\DB;

class FixBiometricIds extends Command
{
    protected $signature = 'biometric:fix-ids';
    protected $description = 'Normalize and trim all biometric IDs in students, staff, and device users.';

    public function handle()
    {
        $this->info('Starting Biometric ID normalization...');

        // 1. Trim Students
        $students = Student::whereNotNull('biometric_id')->get();
        foreach ($students as $student) {
            $trimmed = trim($student->biometric_id);
            if ($trimmed !== $student->biometric_id) {
                $student->biometric_id = $trimmed;
                $student->save();
                $this->line("Trimmed Student ID {$student->id}: '{$trimmed}'");
            }
        }

        // 2. Trim Staff
        $staffs = Staff::whereNotNull('biometric_id')->get();
        foreach ($staffs as $staff) {
            $trimmed = trim($staff->biometric_id);
            if ($trimmed !== $staff->biometric_id) {
                $staff->biometric_id = $trimmed;
                $staff->save();
                $this->line("Trimmed Staff ID {$staff->id}: '{$trimmed}'");
            }
        }

        // 3. Trim Device Users and Handle Duplicates
        $deviceUsers = BiometricDeviceUser::all();
        foreach ($deviceUsers as $du) {
            $trimmed = trim($du->biometric_id);

            // Check for duplicates after trimming
            $duplicate = BiometricDeviceUser::where('biometric_device_id', $du->biometric_device_id)
                ->where('biometric_id', $trimmed)
                ->where('id', '!=', $du->id)
                ->first();

            if ($duplicate) {
                $this->warn("Duplicate found for Device {$du->biometric_device_id}, ID '{$trimmed}'. Merging...");
                // Keep the one with mapping
                $master = (!is_null($du->student_id) || !is_null($du->staff_id)) ? $du : $duplicate;
                $toBeDeleted = ($master->id === $du->id) ? $duplicate : $du;

                $toBeDeleted->delete();
                $master->biometric_id = $trimmed;
                $master->save();
            } else if ($trimmed !== $du->biometric_id) {
                $du->biometric_id = $trimmed;
                $du->save();
                $this->line("Trimmed Device User {$du->id}: '{$trimmed}'");
            }
        }

        $this->info('Biometric IDs normalized successfully.');
    }
}
