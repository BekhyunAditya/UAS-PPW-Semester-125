<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\AutentikasiService;

class AutentikasiController
{
    protected $autentikasiService;

    public function __construct(AutentikasiService $autentikasiService)
    {
        $this->autentikasiService = $autentikasiService;
    }

    public function login(Request $request)
    {
        $data = $request->validate([ 'email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $loginBerhasil = $this->autentikasiService->login($request, $data);

        if (!$loginBerhasil) {
            return back()->withInput()->with('error', 'Email atau password tidak sesuai.');
        }

        return redirect()->route('dashboard')->with('success', 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $this->autentikasiService->logout($request);

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }
}