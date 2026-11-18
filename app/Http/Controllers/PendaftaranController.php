<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PendaftaranController
{
    public function store(Request $request)
    {
        $data = $request->validate(
            [ 'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required','string','min:8','confirmed','regex:/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}$/'] ], 
            ['password.regex' => 'Password harus memiliki minimal 8 karakter, huruf besar, huruf kecil, angka, dan simbol.']);

        $daftarPengguna = $request->session()->get('pengguna_uji', []);

        foreach ($daftarPengguna as $pengguna) {
            if (strtolower($pengguna['email']) === strtolower($data['email'])) {
                return back()->withInput()->with('error', 'Email sudah terdaftar.');
            }
        }

        $idBaru = 1;

        foreach ($daftarPengguna as $pengguna) {
            $idBaru = max($idBaru, $pengguna['id'] + 1);
        }

        $penggunaBaru = 
           ['id' => $idBaru,
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'])];

        $daftarPengguna[] = $penggunaBaru;

        $request->session()->put('pengguna_uji', $daftarPengguna);

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Silakan login.');
    }
}