<?php

use App\Models\Struktur;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::dropIfExists('struktur');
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

    Schema::create('struktur', function (Blueprint $table) {
        $table->increments('id_struktur');
        $table->string('nama', 255);
        $table->string('jabatan', 100);
        $table->string('foto', 255)->nullable();
        $table->unsignedInteger('urutan')->default(0);
        $table->timestamps();
    });
});

function strukturUser(string $role): User
{
    return User::factory()->create(['role' => $role, 'status' => 'AKTIF']);
}

function buatStruktur(array $attributes = []): Struktur
{
    return Struktur::query()->create(array_merge([
        'nama' => 'Anggota Struktur',
        'jabatan' => 'Ketua BEMP',
        'urutan' => 0,
    ], $attributes));
}

it('lists only public hierarchy positions to guests ordered by hierarchy', function () {
    buatStruktur(['nama' => 'Ketua Uji A', 'jabatan' => 'Ketua Divisi', 'urutan' => 2]);
    buatStruktur(['nama' => 'Sekretaris Uji', 'jabatan' => 'Sekretaris', 'urutan' => 1]);
    buatStruktur(['nama' => 'Ketua Uji B', 'jabatan' => 'Ketua BEMP', 'urutan' => 1]);
    buatStruktur(['nama' => 'Staf Uji', 'jabatan' => 'Staf', 'urutan' => 1]);
    buatStruktur(['nama' => 'Ketua Divisi B', 'jabatan' => 'Ketua Divisi', 'urutan' => 1]);

    $response = $this->getJson('/api/struktur')
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.nama', 'Ketua Uji B')
        ->assertJsonPath('data.1.nama', 'Sekretaris Uji')
        ->assertJsonPath('data.2.nama', 'Ketua Divisi B')
        ->assertJsonPath('data.3.nama', 'Ketua Uji A');

    $names = collect($response->json('data'))->pluck('nama')->all();
    expect($names)->not->toContain('Staf Uji');
});

it('requires a manager role for the dashboard structure list', function () {
    buatStruktur(['nama' => 'Staf Uji', 'jabatan' => 'Staf']);

    $this->getJson('/api/struktur/dashboard')->assertUnauthorized();

    $staff = strukturUser('STAFF');
    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/struktur/dashboard')
        ->assertForbidden();
});

it('lists every entry including staff positions for secretaries', function () {
    buatStruktur(['nama' => 'Staf Uji', 'jabatan' => 'Staf']);

    $sekretaris = strukturUser('SEKRETARIS');
    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/struktur/dashboard')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.jabatan', 'Staf');
});

it('lets a secretary create a structure entry with defaults', function () {
    $sekretaris = strukturUser('SEKRETARIS');

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/struktur', [
            'nama' => 'Pengurus Baru',
            'jabatan' => 'Ketua Divisi',
        ])
        ->assertCreated()
        ->assertJsonPath('data.nama', 'Pengurus Baru')
        ->assertJsonPath('data.jabatan', 'Ketua Divisi')
        ->assertJsonPath('data.urutan', 0)
        ->assertJsonPath('data.foto_url', null);

    $this->assertDatabaseHas('struktur', ['nama' => 'Pengurus Baru']);
});

it('forbids staff from creating structure entries', function () {
    $staff = strukturUser('STAFF');

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/struktur', [
            'nama' => 'Tidak Boleh',
            'jabatan' => 'Staf',
        ])
        ->assertForbidden();
});

it('stores an uploaded photo on create and replaces it on update', function () {
    Storage::fake('public');
    $admin = strukturUser('ADMIN');

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/struktur', [
            'nama' => 'Berfoto',
            'jabatan' => 'Staf',
            'foto' => UploadedFile::fake()->image('lama.jpg'),
        ])
        ->assertCreated();

    $item = Struktur::query()->where('nama', 'Berfoto')->firstOrFail();
    expect($item->foto)->toStartWith('struktur/');
    Storage::disk('public')->assertExists($item->foto);
    $oldPath = $item->foto;

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post("/api/struktur/{$item->id_struktur}", [
            '_method' => 'PATCH',
            'jabatan' => 'Ketua Divisi',
            'foto' => UploadedFile::fake()->image('baru.jpg'),
        ])
        ->assertOk()
        ->assertJsonPath('data.jabatan', 'Ketua Divisi');

    $item->refresh();
    Storage::disk('public')->assertExists($item->foto);
    Storage::disk('public')->assertMissing($oldPath);
});

it('keeps the existing photo when updating without a new file', function () {
    $admin = strukturUser('ADMIN');
    $item = buatStruktur(['nama' => 'Tetap Foto', 'foto' => 'struktur/tetap.jpg']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/struktur/{$item->id_struktur}", ['jabatan' => 'Wakil Ketua'])
        ->assertOk();

    $this->assertDatabaseHas('struktur', [
        'id_struktur' => $item->id_struktur,
        'jabatan' => 'Wakil Ketua',
        'foto' => 'struktur/tetap.jpg',
    ]);
});

it('deletes a structure entry and its stored photo', function () {
    Storage::fake('public');
    Storage::disk('public')->put('struktur/hapus.jpg', 'isi-file');
    $sekretaris = strukturUser('SEKRETARIS');
    $item = buatStruktur(['nama' => 'Dihapus', 'foto' => 'struktur/hapus.jpg']);

    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson("/api/struktur/{$item->id_struktur}")
        ->assertNoContent();

    $this->assertDatabaseMissing('struktur', ['id_struktur' => $item->id_struktur]);
    Storage::disk('public')->assertMissing('struktur/hapus.jpg');
});

it('validates jabatan values and photo uploads', function () {
    $admin = strukturUser('ADMIN');

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/struktur', [
            'nama' => 'Tidak Valid',
            'jabatan' => 'Presiden',
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['jabatan', 'foto']);
});

it('renders structure entries from the database on the about page', function () {
    buatStruktur([
        'nama' => 'Zahra Qonita',
        'jabatan' => 'Ketua BEMP',
        'urutan' => 1,
        'foto' => 'struktur/zahra.jpg',
    ]);

    $this->get('/tentang')
        ->assertOk()
        ->assertSee('Zahra Qonita')
        ->assertSee('Ketua BEMP')
        ->assertSee('/storage/struktur/zahra.jpg', false);
});
