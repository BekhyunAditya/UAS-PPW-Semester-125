<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\ListAccountsRequest;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Requests\Accounts\StoreAnggotaRequest;
use App\Http\Requests\Accounts\UpdateAccountRequest;
use App\Http\Resources\AnggotaResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountController extends Controller
{
    public function index(ListAccountsRequest $request): AnonymousResourceCollection
    {
        $query = User::query();
        $validated = $request->validated();

        if (isset($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return UserResource::collection($query->orderBy('id')->get());
    }

    public function show(string $id): UserResource
    {
        return UserResource::make(User::query()->findOrFail($id));
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $user = User::query()->create($request->validated())->refresh();

        return UserResource::make($user)->response()->setStatusCode(201);
    }

    public function anggota(): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('division')
            ->orderBy('name')
            ->get();

        return AnggotaResource::collection($users);
    }

    public function storeAnggota(StoreAnggotaRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['password'] = config('bemp.staff_temp_password', 'bemp-staf-2026');
        $attributes['role'] = 'STAFF';
        $attributes['status'] = 'AKTIF';
        $attributes['must_change_password'] = true;

        $user = User::query()->create($attributes)->refresh();

        return UserResource::make($user)
            ->additional(['message' => "Akun staf {$user->nim} berhasil dibuat. Password awal seragam wajib diganti saat login pertama."])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAccountRequest $request, string $id): UserResource|JsonResponse
    {
        $account = User::query()->findOrFail($id);
        $attributes = $request->validated();
        $currentUser = $request->user();
        $isUpdatingOwnAccount = (string) $currentUser->getAuthIdentifier() === (string) $account->getAuthIdentifier();

        if ($isUpdatingOwnAccount
            && ((array_key_exists('role', $attributes) && $attributes['role'] !== 'ADMIN')
                || (array_key_exists('status', $attributes) && $attributes['status'] !== 'AKTIF'))) {            return response()->json([
                'message' => 'Admin tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.',
            ], 403);
        }

        $account->update($attributes);

        return UserResource::make($account->refresh());
    }
}
