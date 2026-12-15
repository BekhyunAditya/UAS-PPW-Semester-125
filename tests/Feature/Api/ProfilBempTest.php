<?php

use App\Models\ProfilBemp;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Schema::dropIfExists('profil_bemp');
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

    Schema::create('profil_bemp', function (Blueprint $table) {
        $table->unsignedTinyInteger('id_profil')->primary()->default(1);
        $table->string('nama_organisasi', 150);
        $table->text('deskripsi');
        $table->text('visi')->nullable();
        $table->text('misi')->nullable();
        $table->string('gambar', 255)->nullable();
        $table->string('email', 191)->nullable();
        $table->string('alamat', 255)->nullable();
        $table->string('instagram', 255)->nullable();
        $table->string('tiktok', 255)->nullable();
        $table->string('youtube', 255)->nullable();
        $table->timestamps();
    });
});

function profilBempUser(string $role): User
{
    return User::factory()->create(['role' => $role, 'status' => 'AKTIF']);
}

function buatProfilBemp(array $attributes = []): ProfilBemp
{
    return ProfilBemp::query()->create(array_merge([
        'id_profil' => 1,
        'nama_organisasi' => 'BEM Program Studi Ilmu Komputer',
        'deskripsi' => 'Deskripsi awal.',
        'visi' => 'Visi awal.',
        'misi' => "Misi satu.\nMisi dua.",
        'email' => 'bemp@example.test',
    ], $attributes));
}

it('shows the organization name and description from the profile in the footer', function () {
    buatProfilBemp([
        'nama_organisasi' => 'BEM Dinamis Uji',
        'deskripsi' => 'Deskripsi dinamis untuk footer.',
        'email' => 'dinamis@example.test',
        'alamat' => 'Gedung Uji, Lantai 3',
        'instagram' => 'https://instagram.com/bemp-uji',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('BEM Dinamis Uji')
        ->assertSee('Deskripsi dinamis untuk footer.')
        ->assertSee('dinamis@example.test')
        ->assertSee('Gedung Uji, Lantai 3')
        ->assertSee('https://instagram.com/bemp-uji', false);

    $this->actingAs(profilBempUser('ADMIN'), 'web');
    $this->get('/dashboard/staf')
        ->assertOk()
        ->assertSee('BEM Dinamis Uji')
        ->assertSee('Deskripsi dinamis untuk footer.')
        ->assertSee('dinamis@example.test')
        ->assertSee('Gedung Uji, Lantai 3');

    $this->get('/tentang')
        ->assertOk()
        ->assertSee('Deskripsi dinamis untuk footer.')
        ->assertSee('Gedung Uji, Lantai 3', false);
});

it('returns the organization profile publicly', function () {
    buatProfilBemp();

    $this->getJson('/api/profil-bemp')
        ->assertOk()
        ->assertJsonPath('data.nama_organisasi', 'BEM Program Studi Ilmu Komputer')
        ->assertJsonPath('data.visi', 'Visi awal.')
        ->assertJsonPath('data.gambar_url', null);
});

it('lets an admin update the organization profile', function () {
    $admin = profilBempUser('ADMIN');
    buatProfilBemp();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/profil-bemp', [
            'nama_organisasi' => 'BEM Ilmu Komputer',
            'deskripsi' => 'Deskripsi baru.',
            'visi' => 'Visi baru.',
            'instagram' => 'https://instagram.com/bemp',
        ])
        ->assertOk()
        ->assertJsonPath('data.nama_organisasi', 'BEM Ilmu Komputer')
        ->assertJsonPath('data.deskripsi', 'Deskripsi baru.')
        ->assertJsonPath('data.instagram', 'https://instagram.com/bemp');

    $this->assertDatabaseHas('profil_bemp', [
        'id_profil' => 1,
        'nama_organisasi' => 'BEM Ilmu Komputer',
    ]);
    expect(ProfilBemp::query()->count())->toBe(1);
});

it('stores an uploaded profile image and removes the replaced file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('profil-bemp/lama.jpg', 'isi-lama');
    $admin = profilBempUser('ADMIN');
    buatProfilBemp(['gambar' => 'profil-bemp/lama.jpg']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/profil-bemp', [
            '_method' => 'PATCH',
            'gambar' => UploadedFile::fake()->image('baru.jpg'),
        ])
        ->assertOk();

    $profil = ProfilBemp::query()->firstOrFail();
    expect($profil->gambar)->toStartWith('profil-bemp/');
    Storage::disk('public')->assertExists($profil->gambar);
    Storage::disk('public')->assertMissing('profil-bemp/lama.jpg');
});

it('forbids non-admins from updating the organization profile', function () {
    buatProfilBemp();

    $this->patchJson('/api/profil-bemp', ['visi' => 'Baru.'])->assertUnauthorized();

    $sekretaris = profilBempUser('SEKRETARIS');
    $this->actingAs($sekretaris, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/profil-bemp', ['visi' => 'Baru.'])
        ->assertForbidden();

    $staff = profilBempUser('STAFF');
    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/profil-bemp', ['visi' => 'Baru.'])
        ->assertForbidden();
});

it('validates profile fields and image uploads', function () {
    $admin = profilBempUser('ADMIN');
    buatProfilBemp();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->post('/api/profil-bemp', [
            '_method' => 'PATCH',
            'email' => 'bukan-email',
            'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'gambar']);
});
