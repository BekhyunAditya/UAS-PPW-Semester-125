<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Users;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        Users::create([
            'id_user'   => 'USR001',
            'name'      => 'Admin Florist',
            'email'     => 'admin@tokobunga.com',
            'password'  => Hash::make('admin123'),
            'role'      => 'florist',
            'no_phone'  => '081200000001',
            'address'   => 'Jl. Melati No. 1, Jakarta',
        ]);

        Users::create([
            'id_user'   => 'USR002',
            'name'      => 'Zhafirah Naswa',
            'email'     => 'zhafirah@gmail.com',
            'password'  => Hash::make('zhafirah123'),
            'role'      => 'customer',
            'no_phone'  => '081200000002',
            'address'   => 'Jl. Anggrek No. 5, Depok',
        ]);
    }
}