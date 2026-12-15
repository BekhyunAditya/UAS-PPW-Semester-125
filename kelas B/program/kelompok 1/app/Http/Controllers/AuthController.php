<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckPasswordSession;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function csrfToken(Request $request): JsonResponse
    {
        return response()
            ->json(['token' => $request->session()->token()])
            ->header('Cache-Control', 'no-store');
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'role' => ['sometimes', 'string', Rule::in([User::ROLE_ADMIN, User::ROLE_PJ])],
        ]);

        $credentials['role'] = $credentials['role'] ?? [User::ROLE_ADMIN, User::ROLE_PJ];

        if (! Auth::guard('web')->attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak valid.',
            ], 401);
        }

        $request->session()->regenerate();
        $request->session()->put('matra_password_user', $request->user()->id);
        $request->session()->put('matra_password', CheckPasswordSession::fingerprint($request->user()));
        Audit::record('LOGIN', 'User', $request->user()->id);

        return response()->json([
            'data' => $request->user()->only(['id', 'name', 'role']),
        ])->header('Cache-Control', 'no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->only(['id', 'name', 'role']),
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): Response
    {
        Audit::record('LOGOUT', 'User', $request->user()->id);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
