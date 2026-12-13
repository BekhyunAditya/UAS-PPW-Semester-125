<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['id_admin' => 'ADM01'],
            [
                'nama_admin' => 'Administrator MainYuk',
                'username' => 'Etmin',
                'email' => 'maininaku@mainyuk.me',
                'password' => Hash::make('EtminMainYuk'),
                'telp' => '081234567890',
            ]
        );
    }
}
