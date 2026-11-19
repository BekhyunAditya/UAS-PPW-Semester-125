<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutentikasiService
{
    public function login(Request $request, array $data)
    {
        $penggunaDitemukan = User::where('email', $data['email'])->first();

        if ($penggunaDitemukan === null || !Hash::check($data['password'], $penggunaDitemukan->password)) {
            return false;
        }

        $request->session()->regenerate();

        $dataLogin = [
            'id' => $penggunaDitemukan->id,
            'nama' => $penggunaDitemukan->name,
            'email' => $penggunaDitemukan->email
        ];

        $request->session()->put('pengguna_login', $dataLogin);

        return true;
    }

    public function logout(Request $request)
    {
        $request->session()->forget('pengguna_login');

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }
}