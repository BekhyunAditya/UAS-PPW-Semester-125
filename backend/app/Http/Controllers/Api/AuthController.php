<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $customerRole = Role::firstOrCreate(['role_name' => 'Customer']);

        $user = DB::transaction(function () use ($data, $customerRole) {
            $user = new User([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
            ]);
            $user->role_id = $customerRole->id;
            $user->status = 'active';
            $user->save();

            Customer::create([
                'user_id' => $user->id,
                'full_name' => trim($data['name']),
                'point_balance' => 0,
            ]);

            return $user;
        });

        $user->load(['role', 'customer']);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => $user,
                'role' => $user->role?->role_name,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::with(['role', 'customer', 'partner'])
            ->where('email', strtolower(trim($data['email'])))
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun dinonaktifkan.',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $user,
                'role' => $user->role?->role_name,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load(['role', 'customer', 'partner']);

        return response()->json([
            'success' => true,
            'message' => 'Profil pengguna.',
            'data' => [
                'user' => $user,
                'role' => $user->role?->role_name,
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'email' => 'sometimes|required|email|max:150|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        DB::transaction(function () use ($user, $data) {
            if (isset($data['email'])) {
                $data['email'] = strtolower(trim($data['email']));
            }
            if (isset($data['name'])) {
                $data['name'] = trim($data['name']);
            }
            $user->update($data);
            if ($user->customer && isset($data['name'])) {
                $user->customer->update(['full_name' => $data['name']]);
            }
        });

        $user->load(['role', 'customer', 'partner']);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
