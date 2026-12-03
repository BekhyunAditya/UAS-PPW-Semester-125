<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk REST API Autentikasi (diimplementasikan penuh pada Fase 3).
 */
class AuthApiController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function logout(Request $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }
}
