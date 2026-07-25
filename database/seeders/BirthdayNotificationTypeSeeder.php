<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NotificationType;

class BirthdayNotificationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        NotificationType::updateOrCreate(
            ['name' => 'student_birthday'],
            [
                'description' => "Sent to parents on student's birthday.",
                'icon' => 'fas fa-birthday-cake',
                'is_active' => true,
            ]
        );

        NotificationType::updateOrCreate(
            ['name' => 'staff_birthday'],
            [
                'description' => "Sent to staff members on their birthday.",
                'icon' => 'fas fa-birthday-cake',
                'is_active' => true,
            ]
        );
    }
}
