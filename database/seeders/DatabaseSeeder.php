<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Task;
use App\Models\AvailabilityWeekly;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
