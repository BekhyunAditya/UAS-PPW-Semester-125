<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Helper pengujian multi-user dalam satu method test:
     * mereset cache Auth guard sebelum memasang header Bearer Token baru.
     */
    private function asBearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    public function test_register_creates_pembeli_and_ignores_role_escalation(): void
    {
        $response = $this->post('/api/register', [
            'nama' => 'Siti Aminah',
            'email' => 'siti@kantinkuy.test',
            'nomor_induk' => '230101099',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin', // Upaya privilege escalation harus diabaikan
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', 'pembeli')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'token', 'token_type']]);

        $this->assertDatabaseHas('users', [
            'email' => 'siti@kantinkuy.test',
            'role' => 'pembeli',
        ]);
    }

    public function test_login_me_and_logout_flow(): void
    {
        // Login gagal -> 401 JSON
        $this->post('/api/login', [
            'email' => 'pembeli@kantinkuy.test',
            'password' => 'salah-password',
        ])->assertStatus(401)->assertJsonPath('status', 'error');

        // Login berhasil -> 200 + Bearer Token
        $login = $this->post('/api/login', [
            'email' => 'pembeli@kantinkuy.test',
            'password' => 'pembeli123',
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', 'pembeli');

        $token = $login->json('data.token');

        $this->asBearer($token)
            ->get('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'pembeli@kantinkuy.test');

        $this->asBearer($token)
            ->post('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Token yang sudah logout harus ditolak 401
        $this->asBearer($token)
            ->get('/api/me')
            ->assertStatus(401);
    }

    public function test_public_menus_supports_kategori_and_search_query(): void
    {
        $this->get('/api/menus')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 9);

        $this->get('/api/menus?kategori=Makanan')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 3);

        $this->get('/api/menus?q=Geprek')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.menus.0.nama_menu', 'Ayam Geprek Sambal Bawang');
    }

    public function test_admin_can_crud_menu_and_pembeli_gets_403(): void
    {
        $adminToken = User::where('role', 'admin')->first()->createToken('admin')->plainTextToken;
        $pembeliToken = User::where('role', 'pembeli')->first()->createToken('pembeli')->plainTextToken;

        // Tanpa token & tanpa Accept header tetap wajib JSON 401
        $this->post('/api/menus', ['nama_menu' => 'Tes'])
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('status', 'error');

        // Pembeli ditolak 403
        $this->asBearer($pembeliToken)
            ->post('/api/menus', [
                'nama_menu' => 'Bakso Urat',
                'kategori' => 'Makanan',
                'deskripsi' => 'Bakso sapi hangat',
                'harga' => 16000,
            ])
            ->assertStatus(403)
            ->assertJsonPath('status', 'error');

        // Admin create -> 201
        $created = $this->asBearer($adminToken)
            ->post('/api/menus', [
                'nama_menu' => 'Soto Ayam Lamongan',
                'kategori' => 'Makanan',
                'deskripsi' => 'Soto ayam kuah kuning dengan koya gurih.',
                'harga' => 16000,
                'rating' => 4.9,
            ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.nama_menu', 'Soto Ayam Lamongan')
            ->assertJsonPath('data.harga', 16000);

        $menuId = $created->json('data.id');

        // Admin update -> 200
        $this->asBearer($adminToken)
            ->put("/api/menus/{$menuId}", [
                'harga' => 17500,
                'is_tersedia' => false,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.harga', 17500)
            ->assertJsonPath('data.is_tersedia', false);

        // Admin delete -> 200
        $this->asBearer($adminToken)
            ->delete("/api/menus/{$menuId}")
            ->assertStatus(200)
            ->assertJsonPath('data.deleted_id', $menuId);
    }

    public function test_order_lifecycle_server_pricing_queue_status_and_cancellation_rules(): void
    {
        $pembeli = User::where('role', 'pembeli')->first();
        $admin = User::where('role', 'admin')->first();
        $otherPembeli = User::factory()->create(['role' => User::ROLE_PEMBELI]);

        $pembeliToken = $pembeli->createToken('p')->plainTextToken;
        $adminToken = $admin->createToken('a')->plainTextToken;
        $otherToken = $otherPembeli->createToken('o')->plainTextToken;

        $nasiGoreng = Menu::where('nama_menu', 'Nasi Goreng Spesial Kantin')->first(); // 15000
        $esTeh = Menu::where('nama_menu', 'Es Teh Manis Jumbo')->first(); // 5000

        // 1. Checkout valid: kirim harga palsu dari klien -> server wajib abaikan & hitung 2*15000 + 1*5000 = 35000
        $order1 = $this->asBearer($pembeliToken)
            ->post('/api/orders', [
                'pickup_time' => Order::PICKUP_TIMES[0],
                'catatan' => 'Sambal dipisah',
                'total_harga' => 100, // Manipulasi klien harus diabaikan!
                'items' => [
                    ['menu_id' => $nasiGoreng->id, 'qty' => 2, 'harga_satuan' => 1],
                    ['menu_id' => $esTeh->id, 'qty' => 1],
                ],
            ]);

        $order1->assertStatus(201)
            ->assertJsonPath('data.kode_antrean', '#A001')
            ->assertJsonPath('data.total_harga', 35000)
            ->assertJsonPath('data.status', 'diterima');

        // 2. Pesanan kedua hari yang sama -> otomatis #A002
        $order2 = $this->asBearer($pembeliToken)
            ->post('/api/orders', [
                'pickup_time' => Order::PICKUP_TIMES[1],
                'items' => [
                    ['menu_id' => $esTeh->id, 'qty' => 2],
                ],
            ]);

        $order2->assertStatus(201)
            ->assertJsonPath('data.kode_antrean', '#A002')
            ->assertJsonPath('data.total_harga', 10000);

        // 3. Detail pesanan bisa diakses oleh pembeli pemilik & admin, tapi 403 untuk pembeli lain, 404 jika tidak ada
        $this->asBearer($pembeliToken)
            ->get('/api/orders/A001')
            ->assertStatus(200)
            ->assertJsonPath('data.kode_antrean', '#A001')
            ->assertJsonPath('data.timeline.current_status', 'diterima');

        $this->asBearer($otherToken)
            ->get('/api/orders/A001')
            ->assertStatus(403);

        $this->asBearer($pembeliToken)
            ->get('/api/orders/Z999')
            ->assertStatus(404);

        // 4. Pembeli tidak boleh mengubah status antrean -> 403
        $this->asBearer($pembeliToken)
            ->patch('/api/orders/A001/status', ['status' => 'disiapkan'])
            ->assertStatus(403);

        // 5. Admin tidak boleh melompat langsung dari diterima -> selesai (409 Conflict)
        $this->asBearer($adminToken)
            ->patch('/api/orders/A001/status', ['status' => 'selesai'])
            ->assertStatus(409);

        // 6. Admin update berurutan: diterima -> disiapkan
        $this->asBearer($adminToken)
            ->patch('/api/orders/A001/status', ['status' => 'disiapkan'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'disiapkan');

        // 7. Aturan pembatalan: #A001 sudah 'disiapkan' -> wajib ditolak 409 Conflict!
        $this->asBearer($pembeliToken)
            ->delete('/api/orders/A001')
            ->assertStatus(409);

        // 8. Aturan pembatalan: #A002 masih 'diterima' -> boleh dibatalkan (200)
        $this->asBearer($pembeliToken)
            ->delete('/api/orders/A002')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'dibatalkan');

        // 9. Pesanan yang sudah dibatalkan tidak boleh diubah lagi oleh admin (409)
        $this->asBearer($adminToken)
            ->patch('/api/orders/A002/status', ['status' => 'disiapkan'])
            ->assertStatus(409);

        // 10. Lanjutkan #A001: disiapkan -> siap_diambil -> selesai
        $this->asBearer($adminToken)
            ->patch('/api/orders/A001/status', ['status' => 'siap_diambil'])
            ->assertStatus(200);

        $this->asBearer($adminToken)
            ->patch('/api/orders/A001/status', ['status' => 'selesai'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'selesai');

        // 11. Menu yang sudah masuk riwayat order tidak boleh dihapus (409 Conflict)
        $this->asBearer($adminToken)
            ->delete("/api/menus/{$nasiGoreng->id}")
            ->assertStatus(409);
    }

    public function test_order_rejects_unavailable_menu_with_422(): void
    {
        $pembeliToken = User::where('role', 'pembeli')->first()->createToken('p')->plainTextToken;
        $menu = Menu::first();
        $menu->update(['is_tersedia' => false]);

        $this->asBearer($pembeliToken)
            ->post('/api/orders', [
                'pickup_time' => Order::PICKUP_TIMES[0],
                'items' => [
                    ['menu_id' => $menu->id, 'qty' => 1],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }
}
