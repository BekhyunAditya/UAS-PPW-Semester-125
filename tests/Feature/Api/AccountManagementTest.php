<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('users');
    Schema::dropIfExists('divisi');

    Schema::create('divisi', function (Blueprint $table) {
        $table->id('id_divisi');
        $table->string('nama_divisi');
        $table->string('deskripsi')->nullable();
        $table->boolean('aktif')->default(true);
        $table->timestamps();
    });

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
        $table->string('no_whatsapp', 20)->nullable();
        $table->unsignedSmallInteger('angkatan')->nullable();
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
    $this->getJson('/api/akun/1')->assertUnauthorized();
    $this->postJson('/api/akun', [])->assertUnauthorized();
    $this->patchJson('/api/akun/1', [])->assertUnauthorized();
    $this->postJson('/api/anggota', [])->assertUnauthorized();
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
            'password_confirmation' => 'password-baru',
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
            'password_confirmation' => 'short',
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

it('shows a single account to admins including editable profile fields', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'IT', 'aktif' => true]);
    $staff = User::factory()->create([
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'id_divisi' => $division->id_divisi,
        'jabatan' => 'Staf',
        'no_whatsapp' => '081234567890',
        'angkatan' => 2024,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/akun/{$staff->id}")
        ->assertOk()
        ->assertJsonPath('data.email', $staff->email)
        ->assertJsonPath('data.no_whatsapp', '081234567890')
        ->assertJsonPath('data.angkatan', 2024)
        ->assertJsonPath('data.id_divisi', $division->id_divisi)
        ->assertJsonMissingPath('data.password');
});

it('filters accounts by status', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    User::factory()->create(['role' => 'STAFF', 'status' => 'NONAKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/akun?status=NONAKTIF')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'NONAKTIF');
});

it('updates profile fields of another account for an admin', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $other = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'Medinfo', 'aktif' => true]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$staff->id}", [
            'name' => 'Nama Baru',
            'email' => $staff->email,
            'jabatan' => 'Bendahara Divisi',
            'id_divisi' => $division->id_divisi,
            'no_whatsapp' => '089876543210',
            'angkatan' => 2023,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nama Baru')
        ->assertJsonPath('data.jabatan', 'Bendahara Divisi')
        ->assertJsonPath('data.id_divisi', $division->id_divisi)
        ->assertJsonPath('data.no_whatsapp', '089876543210')
        ->assertJsonPath('data.angkatan', 2023);

    $this->assertDatabaseHas('users', [
        'id' => $staff->id,
        'name' => 'Nama Baru',
        'email' => $staff->email,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$staff->id}", ['email' => $other->email])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('creates an account with optional profile fields and rejects mismatched passwords', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'PSDM', 'aktif' => true]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/akun', [
            'name' => 'Anggota Lengkap',
            'nim' => '1313625001',
            'email' => 'lengkap@example.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'role' => 'STAFF',
            'jabatan' => 'Staf',
            'id_divisi' => $division->id_divisi,
            'no_whatsapp' => '081200011122',
            'angkatan' => 2025,
        ])
        ->assertCreated()
        ->assertJsonPath('data.jabatan', 'Staf')
        ->assertJsonPath('data.id_divisi', $division->id_divisi)
        ->assertJsonPath('data.angkatan', 2025);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/akun', [
            'name' => 'Anggota Gagal',
            'nim' => '1313625002',
            'email' => 'gagal@example.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-lain',
            'role' => 'STAFF',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('lets an admin edit their own profile fields without changing role or status', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/akun/{$admin->id}", ['name' => 'Admin Baru', 'jabatan' => 'Administrator Sistem'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Admin Baru')
        ->assertJsonPath('data.role', 'ADMIN')
        ->assertJsonPath('data.status', 'AKTIF');
});

it('lists members for staff without exposing emails', function () {
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/anggota')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', $staff->nim)
        ->assertJsonMissingPath('data.0.email')
        ->assertJsonMissingPath('data.0.no_whatsapp');
});

it('creates a staff member account for a secretary following the recruitment flow', function () {
    $sekretaris = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'Akademik', 'aktif' => true]);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/anggota', [
            'name' => 'Anggota Oprec',
            'nim' => '1313625999',
            'email' => 'anggota.oprec@example.test',
            'no_whatsapp' => '081200033344',
            'angkatan' => 2025,
            'id_divisi' => $division->id_divisi,
            'jabatan' => 'Ketua Divisi',
            'role' => 'ADMIN',
        ])
        ->assertCreated()
        ->assertJsonPath('data.role', 'STAFF')
        ->assertJsonPath('data.jabatan', 'Ketua Divisi')
        ->assertJsonPath('data.status', 'AKTIF')
        ->assertJsonPath('data.must_change_password', true)
        ->assertJsonPath(
            'message',
            'Akun staf 1313625999 berhasil dibuat. Password awal seragam wajib diganti saat login pertama.',
        );

    $created = User::query()->where('nim', '1313625999')->firstOrFail();

    expect(Hash::check(config('bemp.staff_temp_password', 'bemp-staf-2026'), $created->password))->toBeTrue();
});

it('rejects a jabatan outside the allowed list when a secretary creates a member', function () {
    $sekretaris = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'Akademik', 'aktif' => true]);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/anggota', [
            'name' => 'Jabatan Ngawur',
            'nim' => '1313625997',
            'email' => 'jabatan.ngawur@example.test',
            'no_whatsapp' => '081200077788',
            'angkatan' => 2025,
            'id_divisi' => $division->id_divisi,
            'jabatan' => 'Presiden',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['jabatan']);

    $this->assertDatabaseMissing('users', ['nim' => '1313625997']);
});

it('validates required recruitment-flow fields when a secretary creates a member', function () {
    $sekretaris = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $existing = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/anggota', [
            'name' => 'Tidak Lengkap',
            'nim' => $existing->nim,
            'email' => $existing->email,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim', 'email', 'no_whatsapp', 'angkatan', 'id_divisi']);
});

it('forbids staff from creating member accounts', function () {
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $division = \App\Models\Divisi::query()->create(['nama_divisi' => 'Sosial', 'aktif' => true]);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/anggota', [
            'name' => 'Tidak Boleh',
            'nim' => '1313625998',
            'email' => 'tidak.boleh@example.test',
            'no_whatsapp' => '081200055566',
            'angkatan' => 2025,
            'id_divisi' => $division->id_divisi,
        ])
        ->assertForbidden();
});
