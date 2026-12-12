<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
        $table->string('nim', 20)->unique();
        $table->string('role')->default('STAFF');
        $table->string('status')->default('AKTIF');
        $table->integer('must_change_password')->default(1);
        $table->unsignedInteger('id_divisi')->nullable();
        $table->string('jabatan', 100)->nullable();
    });
});

it('lists accounts for admins and filters by role without returning passwords', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/akun?role=STAFF')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', $staff->nim)
        ->assertJsonPath('data.0.role', 'STAFF')
        ->assertJsonMissingPath('data.0.password');
});

it('requires an authenticated admin for every account management action', function () {
    $this->getJson('/api/akun')->assertUnauthorized();
    $this->postJson('/api/akun', [])->assertUnauthorized();
    $this->patchJson('/api/akun/1', [])->assertUnauthorized();
});

it('forbids a non-admin from managing accounts', function () {
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/akun')
        ->assertForbidden();
});

it('creates an account for an admin with a hashed password', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/akun', [
            'name' => 'Anggota Baru',
            'nim' => '1313624999',
            'email' => 'anggota.baru@example.test',
            'password' => 'password-baru',
            'role' => 'STAFF',
        ])
        ->assertCreated()
        ->assertJsonPath('data.nim', '1313624999')
        ->assertJsonPath('data.role', 'STAFF')
        ->assertJsonPath('data.status', 'AKTIF')
        ->assertJsonMissingPath('data.password');

    $this->assertDatabaseHas('users', [
        'nim' => '1313624999',
        'email' => 'anggota.baru@example.test',
        'role' => 'STAFF',
        'status' => 'AKTIF',
    ]);

    $createdUser = User::query()->where('nim', '1313624999')->firstOrFail();

    expect(Hash::check('password-baru', $createdUser->password))->toBeTrue();
});

it('updates another account role and status for an admin', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$staff->id}", [
            'role' => 'SEKRETARIS',
            'status' => 'NONAKTIF',
        ])
        ->assertOk()
        ->assertJsonPath('data.role', 'SEKRETARIS')
        ->assertJsonPath('data.status', 'NONAKTIF')
        ->assertJsonMissingPath('data.password');

    $this->assertDatabaseHas('users', [
        'id' => $staff->id,
        'role' => 'SEKRETARIS',
        'status' => 'NONAKTIF',
    ]);
});

it('prevents an admin from lowering their own role', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$admin->id}", ['role' => 'STAFF'])
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'Admin tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.',
        );

    $this->assertDatabaseHas('users', [
        'id' => $admin->id,
        'role' => 'ADMIN',
        'status' => 'AKTIF',
    ]);
});

it('prevents an admin from disabling their own account', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$admin->id}", ['status' => 'NONAKTIF'])
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'Admin tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.',
        );

    $this->assertDatabaseHas('users', [
        'id' => $admin->id,
        'role' => 'ADMIN',
        'status' => 'AKTIF',
    ]);
});

it('validates unique identifiers password length and allowed roles when creating accounts', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $existingAccount = User::factory()->create();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/akun', [
            'name' => 'Akun Tidak Valid',
            'nim' => $existingAccount->nim,
            'email' => $existingAccount->email,
            'password' => 'short',
            'role' => 'CALON',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim', 'email', 'password', 'role']);
});

it('validates account role filters against the roles in the users schema', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/akun?role=CALON')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['role']);
});
