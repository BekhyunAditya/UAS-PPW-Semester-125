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
    });
});

it('logs in an active user by NIM and returns their role', function () {
    $user = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'AKTIF',
    ]);

    $response = $this->withHeader('Origin', 'http://localhost')
        ->postJson('/api/login', [
            'nim' => $user->nim,
            'password' => 'password',
        ]);

    $response->assertOk()
        ->assertJsonPath('data.nim', $user->nim)
        ->assertJsonPath('data.role', 'ADMIN')
        ->assertJsonMissingPath('data.password');

    $this->assertAuthenticatedAs($user, 'web');

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.nim', $user->nim)
        ->assertJsonPath('data.role', 'ADMIN');
});

it('rejects login for an inactive user without authenticating them', function () {
    $user = User::factory()->create([
        'status' => 'NONAKTIF',
    ]);

    $this->withHeader('Origin', 'http://localhost')
        ->postJson('/api/login', [
            'nim' => $user->nim,
            'password' => 'password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'NIM atau password salah, atau akun tidak aktif.');

    $this->assertGuest('web');
});

it('rejects invalid login credentials', function () {
    $user = User::factory()->create();

    $this->withHeader('Origin', 'http://localhost')
        ->postJson('/api/login', [
            'nim' => $user->nim,
            'password' => 'wrong-password',
        ])
        ->assertUnprocessable();

    $this->assertGuest('web');
});

it('validates required login fields', function () {
    $this->withHeader('Origin', 'http://localhost')
        ->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim', 'password']);
});

it('returns the authenticated user from the me endpoint', function () {
    $user = User::factory()->create([
        'role' => 'SEKRETARIS',
        'status' => 'AKTIF',
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.nim', $user->nim)
        ->assertJsonPath('data.role', 'SEKRETARIS');
});

it('rejects an unauthenticated me request', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('rejects an unauthenticated logout request', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});

it('blocks inactive users from the me endpoint', function () {
    $user = User::factory()->create([
        'status' => 'NONAKTIF',
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/me')
        ->assertForbidden();
});

it('logs out an authenticated user and clears the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logout berhasil.');

    $this->assertGuest('web');
});

it('serves the native HTML login page with Sanctum CSRF setup', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('name="nim"', false)
        ->assertSee("fetch('/sanctum/csrf-cookie'", false)
        ->assertSee("fetch('/api/login'", false)
        ->assertDontSee('{{ csrf_token() }}', false);
});

it('rate limits repeated login attempts', function () {
    $user = User::factory()->create();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->withHeader('Origin', 'http://localhost')
            ->postJson('/api/login', [
                'nim' => $user->nim,
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable();
    }

    $this->withHeader('Origin', 'http://localhost')
        ->postJson('/api/login', [
            'nim' => $user->nim,
            'password' => 'wrong-password',
        ])
        ->assertTooManyRequests();
});
