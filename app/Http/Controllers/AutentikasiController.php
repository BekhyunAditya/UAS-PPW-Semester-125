<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutentikasiController
{
    public function login(Request $request)
    {
        $data = $request->validate([ 'email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $daftarPengguna = $request->session()->get( 'pengguna_uji', [] );

        $penggunaDitemukan = null;

        foreach ($daftarPengguna as $pengguna) {
            if ( strtolower($pengguna['email']) === strtolower($data['email']) && Hash::check($data['password'], $pengguna['password'])) {
                $penggunaDitemukan = $pengguna;
                break;
            }
        }

        if ($penggunaDitemukan === null) {
            return back()->withInput()->with('error', 'Email atau password tidak sesuai.');
        }

        $request->session()->regenerate();

        $dataLogin = ['id' => $penggunaDitemukan['id'], 'nama' => $penggunaDitemukan['nama'], 'email' => $penggunaDitemukan['email']];

        $request->session()->put('pengguna_login', $dataLogin);

        return redirect()->route('dashboard')->with('success', 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('pengguna_login');

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }
}