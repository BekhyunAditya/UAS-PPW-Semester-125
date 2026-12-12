<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\TransientToken;

class AuthController extends Controller
{
    public function login(LoginRequest $request): UserResource|JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('nim', $credentials['nim'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'NIM atau password salah',
            ], 422);
        }

        if ($user->status !== 'AKTIF') {
            return response()->json([
                'message' => 'Akun tidak aktif.',
            ], 403);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return UserResource::make($user)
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
