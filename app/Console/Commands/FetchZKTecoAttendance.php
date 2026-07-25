<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\Student;
use App\Models\Staff;
use App\Models\StudentAttendance;
use App\Models\StaffAttendance;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use ZKLibrary\ZKTeco; // The correct, modern library

class FetchZKTecoAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:fetch-zkteco {--simulate : Run in simulation mode without a real device}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch attendance data from ZKTeco devices and update the database, with an optional simulation mode.';

    /**
     * The current academic session.
     *
     * @var AcademicSession|null
     */
    private $currentSession;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting attendance fetching process...');

        $this->currentSession = AcademicSession::where('is_current', 1)->first();
        if (!$this->currentSession) {
            $this->error('FATAL: No current academic session is set in the system. Aborting.');
            return 1;
        }

        // Fetch all schools that have a device IP configured for biometric attendance.
        $schools = School::whereNotNull('zk_device_ip')
            ->where('zk_device_ip', '!=', '')
            ->where('attendance_method', 'biometric')
            ->get();

        if ($schools->isEmpty()) {
            $this->info('No schools are configured for biometric attendance fetching.');
            return 0;
        }

        foreach ($schools as $school) {
            $this->line("------------------------------------------------------------");
            $this->line("Processing School: {$school->name}");

            // The command's logic is split based on the --simulate flag.
            if ($this->option('simulate')) {
                $this->runSimulationForSchool($school);
            } else {
                $this->runRealDeviceSyncForSchool($school);
            }
        }

        $this->info('Attendance fetching process completed.');
        return 0;
    }

    /**
     * Connects to a real ZKTeco device and processes its attendance logs.
     *
     * @param School $school
     * @return void
     */
    private function runRealDeviceSyncForSchool(School $school)
    {
        $this->info("Mode: REAL DEVICE. Attempting connection to {$school->zk_device_ip}:{$school->zk_device_port}");

        $zk = null; // Define zk outside try to access it in finally
        try {
            $zk = new ZKTeco($school->zk_device_ip, $school->zk_device_port);
            if ($school->zk_device_password) {
                $zk->setCommkey($school->zk_device_password);
            }

            if (!$zk->connect()) {
                $this->error("Connection FAILED for school '{$school->name}'. Please check IP and network.");
                Log::error("ZKTeco connection failed for school ID {$school->id} at IP {$school->zk_device_ip}");
                return;
            }

            $this->info("Connection SUCCESSFUL. Fetching data...");
            $zk->disableDevice(); // Best practice: disable device during data transfer

            $attendanceRecords = $zk->getAttendance();

            if (empty($attendanceRecords)) {
                $this->info("No new attendance records found on the device.");
            } else {
                $this->info("Found " . count($attendanceRecords) . " records. Processing...");
                foreach ($attendanceRecords as $record) {
                    $this->processRecord($record, $school);
                }

                // CRITICAL: Uncomment the line below ONLY if you want to wipe the device's logs after a successful fetch.
                // It is safer to keep this commented out during testing.
                // $zk->clearAttendance();
                // $this->warn('Attendance logs have been cleared from the device.');
            }
        } catch (\Exception $e) {
            $this->error("An exception occurred for school '{$school->name}': " . $e->getMessage());
            Log::error("ZKTeco exception for school ID {$school->id}: " . $e->getMessage());
        } finally {
            // This block ensures the device is always re-enabled and disconnected, even if an error occurred.
            if ($zk && $zk->isConnected()) {
                $zk->enableDevice();
                $zk->disconnect();
                $this->info("Device has been re-enabled and disconnected.");
            }
        }
    }

    /**
     * Generates fake attendance data and processes it for testing purposes.
     *
     * @param School $school
     * @return void
     */
    private function runSimulationForSchool(School $school)
    {
        $this->warn("Mode: SIMULATION for school: {$school->name}");

        $fakeAttendanceRecords = [];

        // Find one random, active student to simulate a punch
        $student = Student::where('school_id', $school->id)->where('status', 'active')->inRandomOrder()->first();
        if ($student) {
            $this->info("Simulating punch for Student: '{$student->first_name}' (Admission No: {$student->admission_no})");
            $fakeAttendanceRecords[] = ['uid' => $student->admission_no, 'timestamp' => now()->subMinutes(rand(5, 60))->toDateTimeString()];
        } else {
            $this->comment("No active students found in this school to simulate.");
        }

        // Find one random staff member to simulate a punch
        $staff = Staff::where('school_id', $school->id)->inRandomOrder()->first();
        if ($staff) {
            $this->info("Simulating punch for Staff: '{$staff->user->name}' (Staff ID: {$staff->staff_id_card})");
            $fakeAttendanceRecords[] = ['uid' => $staff->staff_id_card, 'timestamp' => now()->subMinutes(rand(5, 60))->toDateTimeString()];
        } else {
            $this->comment("No staff found in this school to simulate.");
        }

        // Simulate a punch from a user ID that doesn't exist to test error handling
        $this->info("Simulating punch for an unknown user (ID: 99999)");
        $fakeAttendanceRecords[] = ['uid' => '99999', 'timestamp' => now()->toDateTimeString()];

        if (empty($fakeAttendanceRecords)) {
            $this->warn("Simulation ended. No users were available to create fake data.");
            return;
        }

        foreach ($fakeAttendanceRecords as $record) {
            $this->processRecord($record, $school);
        }
    }

    /**
     * Takes a single attendance record (real or fake) and updates the database.
     *
     * @param array $record The attendance record from the device/simulation.
     * @param School $school The school this record belongs to.
     * @return void
     */
    private function processRecord(array $record, School $school)
    {
        $deviceUserId = $record['uid'];
        $punchTime = Carbon::parse($record['timestamp']);
        $attendanceDate = $punchTime->format('Y-m-d');

        // --- Match Student ---
        $student = Student::where('school_id', $school->id)
            ->where('admission_no', $deviceUserId)
            ->first();

        if ($student) {
            $this->handleStudentAttendance($student, $attendanceDate);
            return;
        }

        // --- Match Staff ---
        $staff = Staff::where('school_id', $school->id)
            ->where('staff_id_card', $deviceUserId)
            ->first();

        if ($staff) {
            $this->handleStaffAttendance($staff, $attendanceDate);
            return;
        }

        // --- No Match Found ---
        Log::warning("ZKTeco user ID '{$deviceUserId}' from school '{$school->name}' (ID: {$school->id}) did not match any student or staff.");
    }

    /**
     * Creates or updates a student attendance record.
     *
     * @param Student $student
     * @param string $date
     * @return void
     */
    private function handleStudentAttendance(Student $student, string $date)
    {
        $studentSession = $student->sessions()->where('academic_session_id', $this->currentSession->id)->first();

        if (!$studentSession) {
            Log::warning("Student '{$student->admission_no}' (ID: {$student->id}) has no active session for the current academic year. Attendance not recorded.");
            return;
        }

        StudentAttendance::updateOrCreate(
            ['student_id' => $student->id, 'attendance_date' => $date],
            [
                'school_class_id' => $studentSession->school_class_id,
                'section_id' => $studentSession->section_id,
                'status' => 'Present', // Default to 'Present'. Can be enhanced later.
                'method' => 'biometric',
                'remarks' => 'Auto-detected from Biometric Device',
            ]
        );
        $this->line(" -> Marked student '{$student->first_name}' (Adm No: {$student->admission_no}) as Present for {$date}");
    }

    /**
     * Creates or updates a staff attendance record.
     *
     * @param Staff $staff
     * @param string $date
     * @return void
     */
    private function handleStaffAttendance(Staff $staff, string $date)
    {
        StaffAttendance::updateOrCreate(
            ['staff_id' => $staff->id, 'attendance_date' => $date],
            [
                'school_id' => $staff->school_id,
                'status' => 'Present',
                'method' => 'biometric', // <-- Add this line
                'remarks' => 'Auto-detected from Biometric Device', // <-- Change from 'note'
            ]
        );
        $this->line(" -> Marked staff '{$staff->user->name}' (Staff ID: {$staff->staff_id_card}) as Present for {$date}");
    }
}
