<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_login_and_assets_but_cannot_open_private_pages(): void
    {
        $this->get('/')->assertOk()->assertViewIs('frontend.pages.index')
            ->assertSee('/assets/js/index.js', false)->assertSee('/assets/css/style.css', false);
        $this->get('/loginPJ.html')->assertOk()->assertViewIs('frontend.pages.login-pj')
            ->assertSee('/assets/js/auth.js', false);
        $this->get('/jadwalRuangan.html')->assertOk()->assertViewIs('frontend.pages.jadwal-ruangan')
            ->assertSee('/assets/js/rooms.js', false);
        $this->assertFileExists(public_path('assets/js/auth.js'));
        $this->assertFileExists(public_path('assets/css/style.css'));
        $this->assertFileExists(public_path('assets/images/matra-logo.svg'));
        $this->get('/auth.js')->assertNotFound();
        $this->get('/resources/views/frontend/dashboard-admin.blade.php')->assertNotFound();
        $this->get('/dashboardPJ.html')->assertRedirect('/loginPJ.html');
        $this->get('/dashboardAdmin.html')->assertRedirect('/loginAdmin.html');
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_restores_identity_on_a_later_request_and_logout_revokes_access(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertExactJson(['data' => [
            'id' => $user->id, 'name' => $user->name, 'role' => 'PJ',
        ]]);
        $this->getJson('/api/me')->assertOk()->assertExactJson(['data' => [
            'id' => $user->id, 'name' => $user->name, 'role' => 'PJ',
        ]])->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/dashboardPJ.html')->assertOk()->assertViewIs('frontend.pages.dashboard-pj')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/dashboardAdmin.html')->assertForbidden();
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/me')->assertUnauthorized();
        $this->get('/dashboardPJ.html')->assertRedirect('/loginPJ.html');
    }

    public function test_cross_role_login_is_rejected_and_role_matching_login_succeeds(): void
    {
        $admin = User::factory()->admin()->create();
        $pj = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $admin->email, 'password' => 'password', 'role' => 'PJ',
        ])->assertUnauthorized();
        $this->getJson('/api/me')->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => $pj->email, 'password' => 'password', 'role' => 'ADMIN',
        ])->assertUnauthorized();
        $this->getJson('/api/me')->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => $admin->email, 'password' => 'password', 'role' => 'ADMIN',
        ])->assertOk()->assertJsonPath('data.role', 'ADMIN');
        $this->get('/dashboardAdmin.html')->assertOk()->assertViewIs('frontend.pages.dashboard-admin');
        $this->get('/dashboardPJ.html')->assertForbidden();
    }

    public function test_invalid_credentials_do_not_create_an_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email, 'password' => 'wrong-password',
        ])->assertUnauthorized();
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'invalid'])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
