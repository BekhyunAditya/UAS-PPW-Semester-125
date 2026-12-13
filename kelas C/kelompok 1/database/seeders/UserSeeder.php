<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {

        DB::table('user')->insert([
            [
                'id_user' => 'U0001',
                'nama_user' => 'Andi Pratama',
                'username' => 'andi123',
                'email' => 'andi@mail.com',
                'password' => Hash::make('123456'),
                'telp' => '081234567890',
            ],
            [
                'id_user' => 'U0002',
                'nama_user' => 'Budi Santoso',
                'username' => 'budi123',
                'email' => 'budi@mail.com',
                'password' => Hash::make('123456'),
                'telp' => '081987654321',
            ],
        ]);
    }
}
