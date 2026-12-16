<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AutentikasiService;

class AutentikasiController
{
    protected $autentikasiService;

    public function __construct(AutentikasiService $autentikasiService)
    {
        $this->autentikasiService = $autentikasiService;
    }

    public function login(Request $request)
    {
        $data = $request->validate([ 'email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['sometimes', 'boolean'],]);

        $loginBerhasil = $this->autentikasiService->login($request, $data);

        if (!$loginBerhasil) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email atau password tidak sesuai.',
                ], 422);
            }

            return back()->withInput($request->only('email', 'remember'))->with('error', 'Email atau password tidak sesuai.');
        }

        if ($request->expectsJson()) {
            session()->flash('success', 'Login berhasil.');

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'redirect' => redirect()->intended(route('dashboard'))->getTargetUrl(),
            ]);
        }

        return redirect()->intended(route('dashboard'))->with('success', 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $this->autentikasiService->logout($request);

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }
}