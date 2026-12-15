<?php

use App\Models\KategoriKas;
use App\Models\PesananDanus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    DB::purge('sqlite');
    foreach (['users', 'divisi', 'pengaturan_danus', 'menu_danus', 'pesanan_danus'] as $table) {
        (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
    }
    (require database_path('migrations/2026_11_28_000002_add_bemp_fields_to_users_table.php'))->up();
});

describe('checkout danus', function () {
    beforeEach(function () {
        foreach (['item_pesanan', 'mutasi_stok'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        DB::table('pengaturan_danus')->insert([
            'dibuat_oleh' => User::factory()->create()->id,
            'nama_event' => 'Bazar',
            'status' => 'DIBUKA',
            'pemesanan_mulai' => now()->subDay(),
            'pemesanan_tutup' => now()->addDay(),
            'pengambilan_mulai' => now()->addDays(2),
            'pengambilan_selesai' => now()->addDays(3),
            'lokasi_pengambilan' => 'Kampus',
        ]);
        DB::table('menu_danus')->insert(['id_event' => 1, 'nama_produk' => 'Teh', 'harga' => 5000, 'stok' => 5]);
        $this->order = [
            'nama_pembeli' => 'Pembeli',
            'no_whatsapp' => '081234567890',
            'metode_pembayaran' => 'QRIS',
            'items' => [['id_menu' => 1, 'jumlah' => 1]],
        ];
    });

    it('accepts proof after QRIS checkout and keeps the file private', function () {
        Storage::fake('local');
        $code = $this->postJson('/api/danus/pesanan', $this->order)->assertCreated()
            ->assertJsonPath('data.status_pembayaran', 'MENUNGGU')->json('data.kode_pesanan');
        $url = "/api/danus/pesanan/{$code}/bukti";
        $this->postJson($url)->assertUnprocessable();
        $this->postJson($url, ['bukti_pembayaran' => UploadedFile::fake()->create('file.pdf')])->assertUnprocessable();
        $this->postJson($url, ['bukti_pembayaran' => UploadedFile::fake()->create('file.jpg', 2049)])->assertStatus(413);
        $this->postJson($url, ['bukti_pembayaran' => UploadedFile::fake()->create('file.png', 2048, 'image/png')])
            ->assertOk()->assertJsonMissingPath('data.bukti_pembayaran');
        Storage::disk('local')->assertExists(PesananDanus::sole()->bukti_pembayaran);
    });

    it('rejects proof with 409 for ineligible orders', function (string $method, string $status) {
        Storage::fake('local');
        $this->order['metode_pembayaran'] = $method;
        $code = $this->postJson('/api/danus/pesanan', $this->order)->assertCreated()->json('data.kode_pesanan');
        PesananDanus::sole()->update(['status_pembayaran' => $status]);
        $this->postJson("/api/danus/pesanan/{$code}/bukti", [
            'bukti_pembayaran' => UploadedFile::fake()->create('file.jpg', 20, 'image/jpeg'),
        ])->assertConflict();
        expect(PesananDanus::sole()->bukti_pembayaran)->toBeNull();
    })->with([['TUNAI', 'MENUNGGU'], ['QRIS', 'LUNAS'], ['QRIS', 'DITOLAK']]);
});

describe('kategori kas', function () {
    beforeEach(function () {
        foreach (['kategori_kas', 'kas'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        $this->category = ['nama_kategori' => 'Bazar', 'jenis' => 'MASUK'];
    });

    it('allows category management by authorized roles', function (string $role) {
        $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'AKTIF']));
        $id = $this->postJson('/api/kategori-kas', $this->category)->assertCreated()->json('data.id_kategori');
        $this->postJson('/api/kategori-kas', $this->category)->assertUnprocessable();
        $this->patchJson("/api/kategori-kas/{$id}", ['nama_kategori' => 'Donasi'])->assertOk();
        $this->assertDatabaseHas('kategori_kas', ['nama_kategori' => 'Donasi', 'jenis' => 'MASUK']);
        $this->deleteJson("/api/kategori-kas/{$id}")->assertOk();
        $this->assertDatabaseCount('kategori_kas', 0);
    })->with(['ADMIN', 'BENDAHARA']);

    it('protects categories used by existing transactions with 409', function () {
        $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
        $this->actingAs($user);
        $id = KategoriKas::create($this->category)->id_kategori;
        DB::table('kas')->insert([
            'id_kategori' => $id, 'dicatat_oleh' => $user->id, 'tanggal' => today(),
            'jenis' => 'MASUK', 'jumlah' => 5000,
        ]);

        $this->patchJson("/api/kategori-kas/{$id}", ['jenis' => 'KELUAR'])->assertConflict();
        $this->deleteJson("/api/kategori-kas/{$id}")->assertConflict();
        $this->assertDatabaseHas('kategori_kas', $this->category);
    });

    it('denies category changes with 403 for other roles', function (string $role) {
        $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'AKTIF']));
        $id = KategoriKas::create($this->category)->id_kategori;
        $this->postJson('/api/kategori-kas', ['nama_kategori' => 'Baru'])->assertForbidden();
        $this->patchJson("/api/kategori-kas/{$id}", ['jenis' => 'KELUAR'])->assertForbidden();
        $this->deleteJson("/api/kategori-kas/{$id}")->assertForbidden();
        $this->assertDatabaseHas('kategori_kas', $this->category);
    })->with(['STAFF', 'SEKRETARIS']);
});
