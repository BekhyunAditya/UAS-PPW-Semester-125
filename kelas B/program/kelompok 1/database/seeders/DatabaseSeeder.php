<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun Admin selalu dibuat. Data contoh (ruang, jadwal, PJ, dll.) hanya dibuat
     * pada lingkungan local atau jika SEED_DEMO_DATA=true, sehingga produksi bersih.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        if (app()->environment('local', 'testing') && filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
