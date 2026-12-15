<?php

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::dropIfExists('pengumuman');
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

    Schema::create('pengumuman', function (Blueprint $table) {
        $table->increments('id_pengumuman');
        $table->unsignedBigInteger('dibuat_oleh');
        $table->string('judul', 180);
        $table->text('isi');
        $table->enum('kategori', ['OPEN_RECRUITMENT', 'RAPAT', 'KEGIATAN', 'AKADEMIK', 'SOSIAL']);
        $table->string('status')->default('DRAFT');
        $table->string('visibilitas')->default('INTERNAL');
        $table->string('gambar', 255)->nullable();
        $table->dateTime('tanggal_publikasi')->nullable();
        $table->timestamps();
    });
});

function announcementUser(string $role): User
{
    return User::factory()->create(['role' => $role, 'status' => 'AKTIF']);
}

function buatPengumuman(User $author, array $attributes = []): Pengumuman
{
    return Pengumuman::query()->create(array_merge([
        'dibuat_oleh' => $author->id,
        'judul' => 'Pengumuman Uji',
        'isi' => 'Isi pengumuman uji.',
        'kategori' => 'KEGIATAN',
        'status' => 'AKTIF',
        'visibilitas' => 'PUBLIK',
        'tanggal_publikasi' => now()->subDay(),
    ], $attributes));
}

it('lists only published public announcements on the public endpoint', function () {
    $admin = announcementUser('ADMIN');

    buatPengumuman($admin, ['judul' => 'Publik Terbit']);
    buatPengumuman($admin, ['judul' => 'Publik Tanpa Tanggal', 'tanggal_publikasi' => null]);
    buatPengumuman($admin, ['judul' => 'Publik Masa Depan', 'tanggal_publikasi' => now()->addWeek()]);
    buatPengumuman($admin, ['judul' => 'Internal Aktif', 'visibilitas' => 'INTERNAL']);
    buatPengumuman($admin, ['judul' => 'Draft Publik', 'status' => 'DRAFT']);

    $response = $this->getJson('/api/pengumuman')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.judul', 'Publik Terbit')
        ->assertJsonPath('data.0.kategori', 'KEGIATAN')
        ->assertJsonPath('data.0.kategori_label', 'Kegiatan')
        ->assertJsonPath('data.1.judul', 'Publik Tanpa Tanggal');

    $titles = collect($response->json('data'))->pluck('judul')->all();
    expect($titles)->not->toContain('Publik Masa Depan', 'Internal Aktif', 'Draft Publik');
});

it('lists only active published announcements for signed-in members', function () {
    $admin = announcementUser('ADMIN');
    $staff = announcementUser('STAFF');

    buatPengumuman($admin, ['judul' => 'Publik Aktif']);
    buatPengumuman($admin, ['judul' => 'Internal Aktif', 'visibilitas' => 'INTERNAL']);
    buatPengumuman($admin, ['judul' => 'Draft Internal', 'status' => 'DRAFT', 'visibilitas' => 'INTERNAL']);
    buatPengumuman($admin, ['judul' => 'Aktif Masa Depan', 'tanggal_publikasi' => now()->addWeek()]);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pengumuman/dashboard')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('lets managers list every status and filter by status', function () {
    $sekretaris = announcementUser('SEKRETARIS');
    buatPengumuman($sekretaris, ['judul' => 'Aktif Saja']);
    buatPengumuman($sekretaris, ['judul' => 'Draft Saja', 'status' => 'DRAFT']);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pengumuman/dashboard')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pengumuman/dashboard?status=DRAFT')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.judul', 'Draft Saja');
});

it('requires authentication for the dashboard list', function () {
    $this->getJson('/api/pengumuman/dashboard')->assertUnauthorized();
});

it('lets a secretary create an announcement with defaults and records the author', function () {
    $sekretaris = announcementUser('SEKRETARIS');

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/pengumuman', [
            'judul' => 'Pengumuman Baru',
            'isi' => 'Isi pengumuman baru.',
            'kategori' => 'RAPAT',
        ])
        ->assertCreated()
        ->assertJsonPath('data.judul', 'Pengumuman Baru')
        ->assertJsonPath('data.status', 'DRAFT')
        ->assertJsonPath('data.visibilitas', 'INTERNAL')
        ->assertJsonPath('data.dibuat_oleh', $sekretaris->id)
        ->assertJsonPath('data.penulis', $sekretaris->name);

    $this->assertDatabaseHas('pengumuman', [
        'judul' => 'Pengumuman Baru',
        'dibuat_oleh' => $sekretaris->id,
    ]);
});

it('forbids staff from creating announcements', function () {
    $staff = announcementUser('STAFF');

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/pengumuman', [
            'judul' => 'Tidak Boleh',
            'isi' => 'Isi.',
            'kategori' => 'KEGIATAN',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('pengumuman', ['judul' => 'Tidak Boleh']);
});

it('stores an uploaded image on create and replaces it on update', function () {
    Storage::fake('public');
    $admin = announcementUser('ADMIN');

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/pengumuman', [
            'judul' => 'Pengumuman Bergambar',
            'isi' => 'Isi bergambar.',
            'kategori' => 'KEGIATAN',
            'gambar' => UploadedFile::fake()->image('sampul.jpg'),
        ])
        ->assertCreated();

    $pengumuman = Pengumuman::query()->where('judul', 'Pengumuman Bergambar')->firstOrFail();
    expect($pengumuman->gambar)->toStartWith('pengumuman/');
    Storage::disk('public')->assertExists($pengumuman->gambar);
    $oldPath = $pengumuman->gambar;

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post("/api/pengumuman/{$pengumuman->id_pengumuman}", [
            '_method' => 'PATCH',
            'judul' => 'Pengumuman Bergambar Baru',
            'gambar' => UploadedFile::fake()->image('sampul-baru.jpg'),
        ])
        ->assertOk()
        ->assertJsonPath('data.judul', 'Pengumuman Bergambar Baru');

    $pengumuman->refresh();
    Storage::disk('public')->assertExists($pengumuman->gambar);
    Storage::disk('public')->assertMissing($oldPath);
});

it('updates an announcement without replacing its image when no file is sent', function () {
    $admin = announcementUser('ADMIN');
    $pengumuman = buatPengumuman($admin, ['gambar' => 'pengumuman/lama.jpg']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/pengumuman/{$pengumuman->id_pengumuman}", [
            'judul' => 'Judul Diubah',
            'status' => 'ARSIP',
        ])
        ->assertOk()
        ->assertJsonPath('data.judul', 'Judul Diubah')
        ->assertJsonPath('data.status', 'ARSIP')
        ->assertJsonPath('data.gambar', 'pengumuman/lama.jpg');
});

it('deletes an announcement and its stored image', function () {
    Storage::fake('public');
    Storage::disk('public')->put('pengumuman/hapus.jpg', 'isi-file');
    $sekretaris = announcementUser('SEKRETARIS');
    $pengumuman = buatPengumuman($sekretaris, ['gambar' => 'pengumuman/hapus.jpg']);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson("/api/pengumuman/{$pengumuman->id_pengumuman}")
        ->assertNoContent();

    $this->assertDatabaseMissing('pengumuman', ['id_pengumuman' => $pengumuman->id_pengumuman]);
    Storage::disk('public')->assertMissing('pengumuman/hapus.jpg');
});

it('shows a single published public announcement to guests', function () {
    $admin = announcementUser('ADMIN');
    $published = buatPengumuman($admin, ['judul' => 'Halaman Detail Publik']);
    $internal = buatPengumuman($admin, ['judul' => 'Internal Saja', 'visibilitas' => 'INTERNAL']);
    $draft = buatPengumuman($admin, ['judul' => 'Masih Draft', 'status' => 'DRAFT']);
    $future = buatPengumuman($admin, ['judul' => 'Belum Terbit', 'tanggal_publikasi' => now()->addWeek()]);

    $this->getJson("/api/pengumuman/{$published->id_pengumuman}")
        ->assertOk()
        ->assertJsonPath('data.judul', 'Halaman Detail Publik')
        ->assertJsonPath('data.kategori_label', 'Kegiatan');

    $this->getJson("/api/pengumuman/{$internal->id_pengumuman}")->assertNotFound();
    $this->getJson("/api/pengumuman/{$draft->id_pengumuman}")->assertNotFound();
    $this->getJson("/api/pengumuman/{$future->id_pengumuman}")->assertNotFound();
    $this->getJson('/api/pengumuman/999999')->assertNotFound();
});

it('hides drafts from members on the single announcement endpoint', function () {
    $admin = announcementUser('ADMIN');
    $staff = announcementUser('STAFF');
    $draft = buatPengumuman($admin, ['status' => 'DRAFT', 'visibilitas' => 'INTERNAL']);
    $published = buatPengumuman($admin, ['judul' => 'Sudah Terbit', 'visibilitas' => 'INTERNAL']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/pengumuman/dashboard/{$draft->id_pengumuman}")
        ->assertNotFound();

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/pengumuman/dashboard/{$published->id_pengumuman}")
        ->assertOk()
        ->assertJsonPath('data.judul', 'Sudah Terbit')
        ->assertJsonPath('data.penulis', $admin->name);
});

it('rejects categories outside the enum on create and update', function () {
    $admin = announcementUser('ADMIN');
    $pengumuman = buatPengumuman($admin);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/pengumuman', [
            'judul' => 'Kategori Ngawur',
            'isi' => 'Isi.',
            'kategori' => 'Internal',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kategori']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/pengumuman/{$pengumuman->id_pengumuman}", [
            'kategori' => 'Pengumuman',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kategori']);
});

it('validates announcement fields on create', function () {
    $admin = announcementUser('ADMIN');

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/pengumuman', [
            'judul' => '',
            'status' => 'TERBIT',
            'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['judul', 'isi', 'kategori', 'status', 'gambar']);
});
