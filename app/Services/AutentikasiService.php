<?php

namespace App\Http\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AutentikasiService
{
    private const DURASI_REMEMBER_ME = 30 * 24 * 60;

    public function login(Request $request, array $data): bool
    {
        $guard = Auth::guard('web');


        $remember = (bool) ($data['remember'] ?? false); //pastikan remember sama dengan di form FE

        if($remember) {
            $guard->setRememberDuration(self::DURASI_REMEMBER_ME);
        }

        $loginBerhasil = $guard->attempt( [ 'email' => $data['email'], 'password' => $data['password'], ], $remember );

        if (!$loginBerhasil) {
            return false;
        }

        $request->session()->regenerate();

        return true;
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}