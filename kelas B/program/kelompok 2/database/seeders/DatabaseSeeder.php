<?php



namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi database dengan data demo fiktif. Urutan mengikuti foreign key.
     */
    public function run(): void
    {
        $this->call([
            DivisiSeeder::class,
            UserSeeder::class,
            OprecSeeder::class,
            RapatSeeder::class,
            KontenSeeder::class,
            StrukturSeeder::class,
            DanusSeeder::class,
            KasSeeder::class,
        ]);
    }
}
