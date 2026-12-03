<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk Web Auth Blade (diimplementasikan penuh pada Fase 4).
 */
class AuthWebController extends Controller
{
    public function showLogin()
    {
        abort(501, 'Halaman Login belum diimplementasikan (Fase 4).');
    }

    public function login(LoginRequest $request)
    {
        abort(501, 'Proses Login belum diimplementasikan (Fase 4).');
    }

    public function showRegister()
    {
        abort(501, 'Halaman Register belum diimplementasikan (Fase 4).');
    }

    public function register(RegisterRequest $request)
    {
        abort(501, 'Proses Register belum diimplementasikan (Fase 4).');
    }

    public function logout(Request $request)
    {
        abort(501, 'Proses Logout belum diimplementasikan (Fase 4).');
    }
}
