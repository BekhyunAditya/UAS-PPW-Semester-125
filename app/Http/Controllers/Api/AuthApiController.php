<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuthApiController (Layer Controller - REST API Autentikasi).
 *
 * Menangani registrasi pembeli demo, login pembeli/admin dengan Laravel Sanctum
 * Bearer Token, pengecekan profil aktif (/api/me), dan logout (/api/logout).
 */
class AuthApiController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/register (Publik)
     * Mendaftarkan akun pembeli baru dan langsung mengembalikan Bearer Token Sanctum.
     * Keamanan: role selalu dipaksa menjadi `pembeli` (admin tidak punya registrasi publik).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'nomor_induk' => $validated['nomor_induk'],
            'password' => $validated['password'], // Auto-hash oleh cast model User
            'role' => User::ROLE_PEMBELI,
        ]);

        $token = $user->createToken('kantinkuy-api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Registrasi pembeli berhasil.', Response::HTTP_CREATED);
    }

    /**
     * POST /api/login (Publik)
     * Memverifikasi kredensial pembeli atau admin lalu menerbitkan Bearer Token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->errorResponse(
                'Email atau password salah.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        $token = $user->createToken('kantinkuy-api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil.', Response::HTTP_OK);
    }

    /**
     * GET /api/me (Terproteksi auth:sanctum)
     * Mengembalikan informasi pengguna yang sedang terautentikasi via Bearer Token.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse([
            'user' => $this->formatUser($request->user()),
        ], 'Profil pengguna berhasil diambil.', Response::HTTP_OK);
    }

    /**
     * POST /api/logout (Terproteksi auth:sanctum)
     * Mencabut (revoke) Bearer Token yang sedang dipakai saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(
            null,
            'Logout berhasil. Token telah dinonaktifkan.',
            Response::HTTP_OK
        );
    }

    /**
     * Memformat atribut user agar seragam dan bebas field sensitif.
     *
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'nama' => $user->nama,
            'email' => $user->email,
            'nomor_induk' => $user->nomor_induk,
            'role' => $user->role,
        ];
    }
}
