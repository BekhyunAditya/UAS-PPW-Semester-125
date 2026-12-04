<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_katalog_and_auth_pages_render_cleanly(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('KantinKuy')
            ->assertSee('Nasi Goreng Spesial Kantin');

        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke KantinKuy');
        $this->get('/register')->assertStatus(200)->assertSee('Daftar Akun Pembeli');
    }

    public function test_pembeli_can_register_login_and_gets_403_on_admin_routes(): void
    {
        // Registrasi pembeli baru via Web
        $this->post('/register', [
            'nama' => 'Rina Kartika',
            'nomor_induk' => '230101055',
            'email' => 'rina@kantinkuy.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();

        // Pembeli mencoba mengakses /admin/* wajib ditolak 403 Forbidden
        $this->get('/admin/dashboard')->assertStatus(403);
        $this->get('/admin/menus')->assertStatus(403);
    }

    public function test_pembeli_web_checkout_live_queue_history_and_cancellation(): void
    {
        $pembeli = User::where('role', 'pembeli')->first();
        $nasiGoreng = Menu::where('nama_menu', 'Nasi Goreng Spesial Kantin')->first(); // 15000

        // Checkout via Fetch API JSON (server menghitung ulang 15000 * 2 = 30000)
        $checkout = $this->actingAs($pembeli)->postJson('/orders', [
            'pickup_time' => Order::PICKUP_TIMES[0],
            'catatan' => 'Jangan terlalu pedas',
            'items' => [
                ['menu_id' => $nasiGoreng->id, 'qty' => 2],
            ],
        ]);

        $checkout->assertStatus(201)
            ->assertJsonPath('data.kode_antrean', '#A001')
            ->assertJsonPath('data.total_harga', 30000);

        $orderId = $checkout->json('data.id');

        // Live Queue endpoint
        $this->actingAs($pembeli)
            ->getJson('/orders/active')
            ->assertStatus(200)
            ->assertJsonPath('data.active_count', 1)
            ->assertJsonPath('data.orders.0.kode_antrean', '#A001');

        // Halaman Riwayat
        $this->actingAs($pembeli)
            ->get('/riwayat')
            ->assertStatus(200)
            ->assertSee('#A001')
            ->assertSee('Batalkan Pesanan');

        // Batalkan saat masih diterima -> sukses (200 JSON)
        $this->actingAs($pembeli)
            ->deleteJson("/orders/{$orderId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'dibatalkan');
    }

    public function test_admin_dashboard_status_progression_and_menu_crud(): void
    {
        $admin = User::where('role', 'admin')->first();
        $pembeli = User::where('role', 'pembeli')->first();
        $menu = Menu::first();

        // Buat 1 order sebagai pembeli
        $order = Order::create([
            'user_id' => $pembeli->id,
            'kode_antrean' => '#A001',
            'pickup_time' => Order::PICKUP_TIMES[1],
            'total_harga' => $menu->harga,
            'status' => Order::STATUS_DITERIMA,
            'tanggal_pesan' => now()->toDateString(),
        ]);

        // Admin membuka Dashboard Antrean
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('#A001')
            ->assertSee('Mulai Siapkan');

        // Admin memajukan status diterima -> disiapkan
        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}/status", ['status' => 'disiapkan'])
            ->assertRedirect();

        $this->assertEquals('disiapkan', $order->fresh()->status);

        // Admin mencoba melompat langsung ke selesai -> ditolak dengan session error
        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}/status", ['status' => 'selesai'])
            ->assertSessionHas('error');

        $this->assertEquals('disiapkan', $order->fresh()->status);

        // Pembeli mencoba membatalkan pesanan yang sudah 'disiapkan' -> ditolak 409
        $this->actingAs($pembeli)
            ->deleteJson("/orders/{$order->id}")
            ->assertStatus(409);

        // Admin CRUD Menu (create -> update -> toggle -> delete)
        $this->actingAs($admin)
            ->post('/admin/menus', [
                'nama_menu' => 'Bakso Malang Spesial',
                'kategori' => 'Makanan',
                'deskripsi' => 'Bakso malang lengkap dengan pangsit goreng.',
                'harga' => 17000,
                'rating' => 4.9,
                'is_tersedia' => '1',
            ])
            ->assertRedirect(route('admin.menus.index'));

        $created = Menu::where('nama_menu', 'Bakso Malang Spesial')->firstOrFail();

        $this->actingAs($admin)
            ->patch("/admin/menus/{$created->id}/toggle")
            ->assertRedirect();
        $this->assertFalse($created->fresh()->is_tersedia);

        $this->actingAs($admin)
            ->delete("/admin/menus/{$created->id}")
            ->assertRedirect(route('admin.menus.index'));
        $this->assertDatabaseMissing('menus', ['id' => $created->id]);
    }
}
