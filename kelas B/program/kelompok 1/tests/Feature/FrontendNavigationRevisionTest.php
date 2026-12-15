<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendNavigationRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navbar_includes_kalender_and_forgot_password_matches_login_layout(): void
    {
        foreach (['/', '/cariRuang&Lab.html', '/FAQ.html', '/loginPJ.html', '/loginAdmin.html', '/forgotPassword.html'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('href="jadwalRuangan.html">Kalender</a>', false);
        }

        $this->get('/loginPJ.html')->assertOk()->assertSee('/forgotPassword.html?asal=pj', false);
        $this->get('/loginAdmin.html')->assertOk()->assertSee('/forgotPassword.html?asal=admin', false);

        $this->get('/forgotPassword.html')
            ->assertOk()
            ->assertSee('auth-forgot-card', false)
            ->assertDontSee('auth-role-tabs', false)
            ->assertSee('data-password-page="forgot"', false)
            ->assertSee('assets/images/main.webp', false);

        $this->get('/resetPassword.html')
            ->assertOk()
            ->assertSee('name="referrer" content="no-referrer"', false)
            ->assertSee('data-password-page="reset"', false);
    }

    public function test_dashboard_headers_have_kalender_shortcut_and_no_search_icon(): void
    {
        $admin = User::factory()->admin()->create();
        $pj = User::factory()->create();

        $this->actingAs($admin)->get('/dashboardAdmin.html')
            ->assertOk()
            ->assertSee('dash-tombol-kalender', false)
            ->assertSee('href="#kalender"', false)
            ->assertDontSee('dash-tombol-cari', false)
            ->assertSee('aria-label="Jadwal &amp; Alokasi"', false);

        $this->actingAs($pj)->get('/dashboardPJ.html')
            ->assertOk()
            ->assertSee('dash-tombol-kalender', false)
            ->assertSee('href="#kalender"', false)
            ->assertDontSee('dash-tombol-cari', false)
            ->assertSee('Kalender Ruangan', false)
            ->assertSee('aria-label="Cari &amp; Pinjam"', false);
    }

    public function test_custom_date_time_pickers_and_home_search_are_wired_across_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('assets/js/pickers.js', false)
            ->assertSee('id="homeSearch"', false)
            ->assertSee('data-home-search', false)
            ->assertSee('Cari ketersediaan', false);

        foreach (['/cariRuang&Lab.html', '/jadwalRuangan.html', '/detailRuang.html'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('assets/js/pickers.js', false);
        }

        $admin = User::factory()->admin()->create();
        $pj = User::factory()->create();

        $this->actingAs($admin)->get('/dashboardAdmin.html')
            ->assertOk()
            ->assertSee('assets/js/pickers.js', false);

        $this->actingAs($pj)->get('/dashboardPJ.html')
            ->assertOk()
            ->assertSee('assets/js/pickers.js', false);
    }
}
