<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {

        $this->call([
            JenisOlahragaSeeder::class,
            UserSeeder::class,
            LapanganSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
