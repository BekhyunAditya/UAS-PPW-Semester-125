<?php

use App\Models\Divisi;
use App\Models\Pendaftaran;
use App\Models\PeriodeOprec;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('pendaftaran');
    Schema::dropIfExists('periode_oprec');
    Schema::dropIfExists('divisi');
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
    });

    Schema::create('divisi', function (Blueprint $table) {
        $table->increments('id_divisi');
        $table->string('nama_divisi', 100)->unique();
        $table->text('deskripsi')->nullable();
        $table->boolean('aktif')->default(true);
        $table->timestamps();
    });

    Schema::create('periode_oprec', function (Blueprint $table) {
        $table->increments('id_periode');
        $table->string('nama_periode', 120);
        $table->dateTime('tanggal_buka');
        $table->dateTime('tanggal_tutup');
        $table->string('status')->default('DRAFT');
        $table->text('persyaratan')->nullable();
        $table->timestamps();
    });

    Schema::create('pendaftaran', function (Blueprint $table) {
        $table->increments('id_pendaftaran');
        $table->unsignedInteger('id_periode');
        $table->unsignedInteger('id_divisi_1');
        $table->unsignedInteger('id_divisi_2')->nullable();
        $table->unsignedBigInteger('id_user')->nullable()->unique();
        $table->string('nama', 120);
        $table->string('nim', 20);
        $table->string('email', 191);
        $table->string('no_whatsapp', 20);
        $table->unsignedSmallInteger('angkatan')->nullable();
        $table->text('alasan');
        $table->string('tautan_berkas', 500)->nullable();
        $table->string('berkas_krs', 255)->nullable();
        $table->string('berkas_cv', 255)->nullable();
        $table->string('status')->default('MENDAFTAR');
        $table->text('catatan_seleksi')->nullable();
        $table->unsignedInteger('id_divisi_diterima')->nullable();
        $table->timestamps();
        $table->unique(['id_periode', 'nim'], 'uq_oprec_nim');
    });
});

function makeApplicant(PeriodeOprec $period, Divisi $division, array $attributes = []): Pendaftaran
{
    return Pendaftaran::query()->create(array_merge([
        'id_periode' => $period->id_periode,
        'id_divisi_1' => $division->id_divisi,
        'nama' => 'Calon Anggota',
        'nim' => '1313624000',
        'email' => 'calon@example.test',
        'no_whatsapp' => '081234567890',
        'angkatan' => now()->year,
        'alasan' => 'Ingin berkontribusi.',
        'status' => 'MENDAFTAR',
    ], $attributes));
}

function makePeriodAndDivision(): array
{
    $period = PeriodeOprec::query()->create([
        'nama_periode' => 'Open Recruitment 2026',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDay(),
        'status' => 'DIBUKA',
    ]);

    $division = Divisi::query()->create([
        'nama_divisi' => 'Akademik',
        'aktif' => true,
    ]);

    return [$period, $division];
}

it('lists applicants for admins with division names and summary counts', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    [$period, $division] = makePeriodAndDivision();

    $secondDivision = Divisi::query()->create(['nama_divisi' => 'Media Kreatif', 'aktif' => true]);

    makeApplicant($period, $division, [
        'nama' => 'Rafli Pratama',
        'nim' => '1313624001',
        'id_divisi_2' => $secondDivision->id_divisi,
        'status' => 'WAWANCARA',
    ]);
    makeApplicant($period, $division, [
        'nama' => 'Salsabila Putri',
        'nim' => '1313624012',
        'status' => 'SELEKSI_BERKAS',
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pendaftar')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('summary.total', 2)
        ->assertJsonPath('summary.wawancara', 1)
        ->assertJsonPath('summary.seleksi_berkas', 1)
        ->assertJsonPath('data.0.nim', '1313624012')
        ->assertJsonPath('data.1.nim', '1313624001')
        ->assertJsonPath('data.1.divisi_1.nama_divisi', 'Akademik')
        ->assertJsonPath('data.1.divisi_2.nama_divisi', 'Media Kreatif');
});

it('filters applicants by status and keyword', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    [$period, $division] = makePeriodAndDivision();

    makeApplicant($period, $division, ['nama' => 'Rafli Pratama', 'nim' => '1313624001', 'status' => 'LOLOS']);
    makeApplicant($period, $division, ['nama' => 'Salsabila Putri', 'nim' => '1313624012', 'status' => 'MENDAFTAR']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pendaftar?status=LOLOS')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', '1313624001')
        ->assertJsonPath('summary.total', 2)
        ->assertJsonPath('summary.lolos', 1)
        ->assertJsonPath('summary.mendaftar', 1);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pendaftar?q=salsa')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nim', '1313624012');
});

it('requires an authenticated admin to view applicants', function () {
    $this->getJson('/api/pendaftar')->assertUnauthorized();

    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pendaftar')
        ->assertForbidden();
});

it('validates the applicant status filter', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/pendaftar?status=UNKNOWN')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

it('updates an applicant status and accepted division for an admin', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    [$period, $division] = makePeriodAndDivision();
    $applicant = makeApplicant($period, $division, ['status' => 'WAWANCARA']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/pendaftar/{$applicant->id_pendaftaran}", [
            'status' => 'LOLOS',
            'id_divisi_diterima' => $division->id_divisi,
            'catatan_seleksi' => 'Diterima di pilihan pertama.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'LOLOS')
        ->assertJsonPath('data.divisi_diterima.nama_divisi', 'Akademik');

    $this->assertDatabaseHas('pendaftaran', [
        'id_pendaftaran' => $applicant->id_pendaftaran,
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
        'catatan_seleksi' => 'Diterima di pilihan pertama.',
    ]);
});

it('clears the accepted division when the applicant is not marked lolos', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    [$period, $division] = makePeriodAndDivision();
    $applicant = makeApplicant($period, $division, [
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/pendaftar/{$applicant->id_pendaftaran}", [
            'status' => 'DITOLAK',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'DITOLAK');

    $this->assertDatabaseHas('pendaftaran', [
        'id_pendaftaran' => $applicant->id_pendaftaran,
        'status' => 'DITOLAK',
        'id_divisi_diterima' => null,
    ]);
});

it('requires an accepted division when marking an applicant as lolos', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    [$period, $division] = makePeriodAndDivision();
    $applicant = makeApplicant($period, $division, ['status' => 'WAWANCARA']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/pendaftar/{$applicant->id_pendaftaran}", ['status' => 'LOLOS'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Pilih divisi yang diterima untuk status LOLOS.');
});
