<?php

namespace App\Http\Services;

use App\Models\User;

class PendaftaranService
{
    public function daftar(array $data)
    {
        $penggunaDitemukan = User::where('email', $data['email'])->first();

        if ($penggunaDitemukan !== null) {
            return false;
        }

        $penggunaBaru = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password']
        ]);

        return $penggunaBaru;
    }
}