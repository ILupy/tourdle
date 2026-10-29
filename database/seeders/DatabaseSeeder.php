<?php

namespace Database\Seeders;

use App\Enums\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'student_no' => '123456789',
            'name_surname' => 'Test User',
            'department' => Department::TourismAndHotelManagementFirstYear,
        ]);

        $this->call([WordSeeder::class, SentenceSeeder::class]);
    }
}
