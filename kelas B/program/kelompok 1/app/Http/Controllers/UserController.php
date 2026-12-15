<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'role'])
            ->orderBy('id')
            ->paginate(25);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/'],
            'phone' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_PJ])],
        ]);

        $user = DB::transaction(fn () => User::create($data));

        return response()->json([
            'data' => $user->only(['id', 'name', 'email', 'phone', 'role']),
        ], 201);
    }

    public function show(string $userId): JsonResponse
    {
        $user = User::query()->findOrFail($userId);

        return response()->json([
            'data' => $user->only(['id', 'name', 'email', 'phone', 'role']),
        ]);
    }

    public function update(Request $request, string $userId): JsonResponse
    {
        $user = User::query()->findOrFail($userId);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'phone' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['missing'],
            'password' => ['missing'],
        ]);

        DB::transaction(fn () => $user->update($data));

        return response()->json([
            'data' => $user->only(['id', 'name', 'email', 'phone', 'role']),
        ]);
    }

    public function destroy(string $userId): Response
    {
        DB::transaction(function () use ($userId): void {
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            abort_if($user->isAdmin(), 409, 'Akun Admin tidak bisa dihapus dari endpoint ini.');

            $isReferenced = $user->pjs()->exists()
                || $user->confirmedOccurrences()->exists()
                || $user->bookingRequests()->exists()
                || $user->reviewedBookings()->exists();

            abort_if($isReferenced, 409, 'Akun masih dipakai dan tidak bisa dihapus.');

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
