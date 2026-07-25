<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NotificationType;

class PunchOutNotificationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        NotificationType::updateOrCreate(
            ['name' => 'student_punch_out'],
            [
                'description' => "Sent to parents when a student punches out.",
                'icon' => 'fas fa-sign-out-alt',
                'is_active' => true,
            ]
        );
    }
}
