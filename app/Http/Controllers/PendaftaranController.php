<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PendaftaranService;

class PendaftaranController
{
    protected $pendaftaranService;

    public function __construct(PendaftaranService $pendaftaranService)
    {
        $this->pendaftaranService = $pendaftaranService;
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            [ 'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'confirmed',
            'password' => ['required','string','min:8','confirmed','regex:/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}$/'] ],
            ['password.confirmed' => 'Konfirmasi password tidak sesuai dengan password.',
             'password.regex' => 'Password harus memiliki minimal 8 karakter, huruf besar, huruf kecil, angka, dan simbol.']);

        $penggunaBaru = $this->pendaftaranService->daftar($data);

        if ($penggunaBaru === false) {
            return back()->withInput()->with('error', 'Email sudah terdaftar.');
        }

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Silakan login.');
    }
}