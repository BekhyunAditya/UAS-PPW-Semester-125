<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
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
        $table->string('no_whatsapp', 20)->nullable();
        $table->unsignedSmallInteger('angkatan')->nullable();
    });
});

it('lets a signed-in user update their own profile', function () {
    $user = User::factory()->create([
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'no_whatsapp' => '081111111111',
        'angkatan' => 2024,
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/me', [
            'name' => 'Nama Terkini',
            'email' => $user->email,
            'no_whatsapp' => '089999999999',
            'angkatan' => 2025,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nama Terkini')
        ->assertJsonPath('data.no_whatsapp', '089999999999')
        ->assertJsonPath('data.angkatan', 2025);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nama Terkini',
        'no_whatsapp' => '089999999999',
        'angkatan' => 2025,
    ]);
});

it('rejects an email that belongs to another user when updating a profile', function () {
    $user = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $other = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/me', ['email' => $other->email])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('ignores attempts to change nim role jabatan and division from the own-profile endpoint', function () {
    $user = User::factory()->create([
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'jabatan' => 'Staf',
        'id_divisi' => null,
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/me', [
            'nim' => '9999999999',
            'role' => 'ADMIN',
            'jabatan' => 'Ketua BEMP',
            'id_divisi' => 999,
            'status' => 'NONAKTIF',
        ])
        ->assertOk();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'nim' => $user->nim,
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'jabatan' => 'Staf',
    ]);
});

it('requires authentication to update a profile', function () {
    $this->patchJson('/api/me', ['name' => 'Anonim'])->assertUnauthorized();
});
