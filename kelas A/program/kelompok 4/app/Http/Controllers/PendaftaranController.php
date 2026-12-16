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
            'password' => ['required','string','min:8','confirmed','regex:/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}$/'] ],
            ['password.confirmed' => 'Konfirmasi password tidak sesuai dengan password.',
             'password.regex' => 'Password harus memiliki minimal 8 karakter, huruf besar, huruf kecil, angka, dan simbol.']);

        $penggunaBaru = $this->pendaftaranService->daftar($data);

        if ($penggunaBaru === false) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email sudah terdaftar.',
                    'errors' => ['email' => ['Email sudah terdaftar.']],
                ], 422);
            }

            return back()->withInput()->with('error', 'Email sudah terdaftar.');
        }

        if ($request->expectsJson()) {
            session()->flash('success', 'Pendaftaran berhasil. Silakan login.');

            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran berhasil. Silakan login.',
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Silakan login.');
    }
}