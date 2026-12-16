<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsersSeeder::class,
            ProductsSeeder::class,
            CustomOptionSeeder::class,
            OrdersSeeder::class,
            OrderDetailsSeeder::class,
        ]);
    }
}