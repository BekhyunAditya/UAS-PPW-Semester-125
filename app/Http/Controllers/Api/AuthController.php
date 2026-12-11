<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\TransientToken;

class AuthController extends Controller
{
    public function login(LoginRequest $request): UserResource|JsonResponse
    {
        $credentials = $request->validated();
        $credentials['status'] = 'AKTIF';

        if (! Auth::guard('web')->attempt($credentials)) {
            return response()->json([
                'message' => 'NIM atau password salah, atau akun tidak aktif.',
            ], 422);
        }

        $request->session()->regenerate();

        return UserResource::make(Auth::guard('web')->user())
            ->additional(['message' => 'Login berhasil.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $currentAccessToken = $request->user()?->currentAccessToken();

        if ($currentAccessToken !== null && ! $currentAccessToken instanceof TransientToken) {
            $currentAccessToken->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }
}
