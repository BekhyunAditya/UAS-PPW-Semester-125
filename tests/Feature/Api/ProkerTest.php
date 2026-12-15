<?php

use App\Models\ProgramKerja;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::dropIfExists('program_kerja');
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

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->increments('id_program_kerja');
        $table->unsignedBigInteger('dibuat_oleh');
        $table->string('judul', 180);
        $table->string('ringkasan', 255)->nullable();
        $table->text('deskripsi');
        $table->string('gambar', 255)->nullable();
        $table->enum('kategori', ['AKADEMIK', 'SOSIAL', 'KREATIF']);
        $table->enum('status', ['DRAFT', 'AKTIF', 'ARSIP'])->default('DRAFT');
        $table->date('tanggal_pelaksanaan')->nullable();
        $table->timestamps();
    });

    $this->admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
});

function dataProker(array $ubah = []): array
{
    return array_replace([
        'judul' => 'Kelas Belajar Bersama',
        'ringkasan' => 'Pendampingan belajar.',
        'deskripsi' => 'Kegiatan akademik untuk mahasiswa.',
        'kategori' => 'AKADEMIK',
        'status' => 'AKTIF',
        'tanggal_pelaksanaan' => '2026-12-22',
    ], $ubah);
}

it('mengurutkan proker aktif dan menyembunyikan draft serta arsip dari publik', function () {
    $program = fn (array $ubah) => ProgramKerja::create(dataProker($ubah) + ['dibuat_oleh' => $this->admin->id]);
    $lama = $program(['tanggal_pelaksanaan' => '2026-12-20']);
    $baru = $program(['tanggal_pelaksanaan' => '2026-12-25']);
    $draft = $program(['status' => 'DRAFT']);
    $arsip = $program(['status' => 'ARSIP']);

    $this->getJson('/api/proker?semua=1')->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id_program_kerja', $baru->getKey())
        ->assertJsonPath('data.1.id_program_kerja', $lama->getKey());
    $this->getJson('/api/proker/'.$baru->getKey())->assertOk()
        ->assertJsonPath('data.tanggal_pelaksanaan', '2026-12-25');
    $this->getJson('/api/proker/'.$draft->getKey())->assertNotFound();
    $this->getJson('/api/proker/'.$arsip->getKey())->assertNotFound();

    $this->actingAs($this->admin, 'web')->withHeader('Origin', 'http://localhost');
    $this->getJson('/api/proker')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/proker?semua=1')->assertOk()->assertJsonCount(4, 'data');
    $this->getJson('/api/proker/'.$draft->getKey())->assertOk()->assertJsonPath('data.status', 'DRAFT');
    $this->getJson('/api/proker/'.$arsip->getKey())->assertOk()->assertJsonPath('data.status', 'ARSIP');
});

it('menolak penulisan oleh tamu dan staf serta merahasiakan draft dari staf', function () {
    $draft = ProgramKerja::create(dataProker(['status' => 'DRAFT']) + ['dibuat_oleh' => $this->admin->id]);
    $url = '/api/proker/'.$draft->getKey();

    $this->postJson('/api/proker', dataProker())->assertUnauthorized();
    $this->patchJson($url, dataProker())->assertUnauthorized();
    $this->deleteJson($url)->assertUnauthorized();

    $this->actingAs(User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']), 'web');
    $this->getJson('/api/proker?semua=1')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson($url)->assertNotFound();
    $this->postJson('/api/proker', dataProker())->assertForbidden();
    $this->patchJson($url, dataProker())->assertForbidden();
    $this->deleteJson($url)->assertForbidden();
});

it('membatasi admin nonaktif ke tampilan publik', function () {
    $draft = ProgramKerja::create(dataProker(['status' => 'DRAFT']) + ['dibuat_oleh' => $this->admin->id]);
    $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'status' => 'NONAKTIF']), 'web');

    $this->getJson('/api/proker?semua=1')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/proker/'.$draft->getKey())->assertNotFound();
    $this->postJson('/api/proker', dataProker())->assertForbidden();
});

it('menolak kategori, status, tanggal, judul dan pembuat yang tidak valid', function () {
    $this->actingAs($this->admin, 'web');
    $this->postJson('/api/proker', dataProker([
        'judul' => str_repeat('A', 181),
        'deskripsi' => '',
        'kategori' => 'OLAHRAGA',
        'status' => 'SELESAI',
        'tanggal_pelaksanaan' => '22/12/2026',
        'dibuat_oleh' => $this->admin->id,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['judul', 'deskripsi', 'kategori', 'status', 'tanggal_pelaksanaan', 'dibuat_oleh']);
});

it('menyimpan proker dengan pembuat dan status bawaan dari sistem', function () {
    $this->actingAs($this->admin, 'web');
    $payload = dataProker();
    unset($payload['status']);

    $response = $this->postJson('/api/proker', $payload)->assertCreated()
        ->assertJsonPath('data.dibuat_oleh', $this->admin->id)
        ->assertJsonPath('data.status', 'DRAFT')
        ->assertJsonPath('data.tanggal_pelaksanaan', '2026-12-22');

    $this->assertDatabaseHas('program_kerja', ['id_program_kerja' => $response->json('data.id_program_kerja'), 'status' => 'DRAFT']);
});

it('mengubah sebagian kolom, menolak enum yang salah, lalu menghapus proker', function () {
    $this->actingAs($this->admin, 'web');
    $program = ProgramKerja::create(dataProker() + ['dibuat_oleh' => $this->admin->id]);
    $url = '/api/proker/'.$program->getKey();

    $this->patchJson($url, ['kategori' => 'LAINNYA', 'status' => 'SELESAI'])
        ->assertUnprocessable()->assertJsonValidationErrors(['kategori', 'status']);
    $this->patchJson($url, ['status' => 'ARSIP', 'tanggal_pelaksanaan' => null])->assertOk()
        ->assertJsonPath('data.judul', $program->judul)
        ->assertJsonPath('data.kategori', $program->kategori)
        ->assertJsonPath('data.dibuat_oleh', $program->dibuat_oleh)
        ->assertJsonPath('data.tanggal_pelaksanaan', null)
        ->assertJsonPath('data.status', 'ARSIP');
    $this->deleteJson($url)->assertOk()->assertJsonPath('success', true);
    $this->assertModelMissing($program);
});

it('mengembalikan 404 untuk detail, ubah, dan hapus ID yang tidak ada', function () {
    $this->actingAs($this->admin, 'web');
    $this->getJson('/api/proker/999999')->assertNotFound();
    $this->patchJson('/api/proker/999999', ['status' => 'tidak valid'])->assertNotFound();
    $this->deleteJson('/api/proker/999999')->assertNotFound();
});

it('menyimpan, mengganti, melindungi dan menghapus gambar proker', function () {
    Storage::fake('local');
    $pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aTTsAAAAASUVORK5CYII=');
    $this->actingAs($this->admin, 'web');
    $response = $this->post('/api/proker', dataProker(['status' => 'DRAFT']) + [
        'gambar' => UploadedFile::fake()->createWithContent('contoh.png', $pixel),
    ], ['Accept' => 'application/json'])->assertCreated();
    $path = $response->json('data.gambar');
    $gambarUrl = $response->json('data.gambar_url');
    $url = '/api/proker/'.$response->json('data.id_program_kerja');
    expect(ProgramKerja::gambarUnggahan($path))->toBeTrue();
    Storage::disk('local')->assertExists($path);
    $this->get($gambarUrl)->assertOk()->assertHeader('Content-Type', 'image/png');

    // Tes memakai satu aplikasi, jadi guard direset saat berganti pengguna.
    $this->app['auth']->forgetGuards();
    $this->actingAs(User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']), 'web')
        ->get($gambarUrl)->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'web');
    $updated = $this->post($url, [
        '_method' => 'PATCH',
        'status' => 'AKTIF',
        'gambar' => UploadedFile::fake()->createWithContent('pengganti.png', $pixel),
    ], ['Accept' => 'application/json'])->assertOk();
    $newPath = $updated->json('data.gambar');
    expect($newPath)->not->toBe($path);
    Storage::disk('local')->assertMissing($path)->assertExists($newPath);
    $this->app['auth']->forgetGuards();
    $this->actingAs(User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']), 'web')
        ->get($gambarUrl)->assertOk();

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'web')->deleteJson($url)->assertOk();
    Storage::disk('local')->assertMissing($newPath);
});

it('menolak gambar di luar JPG/PNG atau yang lebih besar dari 2 MB', function () {
    $this->actingAs($this->admin, 'web');

    $this->post('/api/proker', dataProker() + [
        'gambar' => UploadedFile::fake()->create('berkas.pdf', 10),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('gambar');

    $this->post('/api/proker', dataProker() + [
        'gambar' => UploadedFile::fake()->create('besar.png', 2049, 'image/png'),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('gambar');
});

it('menghubungkan Blade publik dan halaman pengelolaan admin ke aset proker', function () {
    $this->get('/')->assertOk()
        ->assertSee('id="home-program-container"', false);

    $this->get('/program-kerja')->assertOk()
        ->assertSee('id="proker-daftar"', false)
        ->assertDontSee('session-auth.js', false)
        ->assertSee('/frontend/assets/js/proker-publik.js', false);

    $this->actingAs($this->admin, 'web')
        ->get('/dashboard/admin/program-kerja')->assertOk()
        ->assertSee('id="proker-admin-baris"', false)
        ->assertSee('/frontend/assets/js/proker-admin.js', false);

    $this->get('/dashboard/admin/program-kerja/form')->assertOk()
        ->assertSee('id="proker-form-jejak">Tambah Program</span>', false)
        ->assertSee('name="gambar" accept="image/jpeg,image/png"', false)
        ->assertSee('/frontend/assets/js/proker-form.js', false);
});
