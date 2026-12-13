<?php

namespace Tests\Feature;

use App\Models\Booking;
use Database\Seeders\AdminSeeder;
use Database\Seeders\BookingSeeder;
use Database\Seeders\JenisOlahragaSeeder;
use Database\Seeders\LapanganSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private array $adminSession = [
        'admin' => [
            'id_admin' => 'ADM01',
            'nama_admin' => 'Administrator MainYuk',
            'username' => 'Etmin',
            'email' => 'maininaku@mainyuk.me',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            AdminSeeder::class,
            JenisOlahragaSeeder::class,
            UserSeeder::class,
            LapanganSeeder::class,
            BookingSeeder::class,
        ]);
    }

    public function test_admin_panel_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('MainYuk! Admin');
    }

    public function test_admin_can_login_with_seeded_credentials(): void
    {
        $this->post('/admin/login', [
            'identity' => 'Etmin',
            'password' => 'EtminMainYuk',
        ])->assertRedirect('/admin');

        $this->assertTrue(session()->has('admin'));
    }

    public function test_admin_panel_pages_render_successfully(): void
    {
        $this->withSession($this->adminSession)
            ->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->withSession($this->adminSession)
            ->get('/admin/booking')->assertOk()->assertSee('Kelola Booking')->assertSee('BK001');
        $this->withSession($this->adminSession)
            ->get('/admin/lapangan')->assertOk()->assertSee('Kelola Lapangan')->assertSee('LP001');
        $this->withSession($this->adminSession)
            ->get('/admin/pengguna')->assertOk()->assertSee('Data Pengguna')->assertSee('Andi Pratama');
    }

    public function test_admin_can_update_booking_status(): void
    {
        $booking = Booking::create([
            'id_booking' => 'BK002',
            'id_user' => 'U0002',
            'id_lapangan' => 'LP002',
            'tanggal' => '2026-12-15',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'total_harga' => 150000,
            'status' => 'Menunggu',
        ]);

        $response = $this->withSession($this->adminSession)
            ->patch("/admin/booking/{$booking->id_booking}/status", [
                'status' => 'Dikonfirmasi',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('booking', [
            'id_booking' => 'BK002',
            'status' => 'Dikonfirmasi',
        ]);
    }
}
