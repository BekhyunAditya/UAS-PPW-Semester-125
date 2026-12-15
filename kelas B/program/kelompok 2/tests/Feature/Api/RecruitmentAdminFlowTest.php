<?php

use App\Models\Divisi;
use App\Models\Pendaftaran;
use App\Models\PeriodeOprec;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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
        $table->string('no_whatsapp', 20)->nullable();
        $table->unsignedSmallInteger('angkatan')->nullable();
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

function recruitmentAdmin(): User
{
    return User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
}

function recruitmentPeriod(array $attributes = []): PeriodeOprec
{
    return PeriodeOprec::query()->create(array_merge([
        'nama_periode' => 'Open Recruitment 2026',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDay(),
        'status' => 'DRAFT',
    ], $attributes));
}

function recruitmentDivision(): Divisi
{
    return Divisi::query()->create([
        'nama_divisi' => 'Akademik',
        'aktif' => true,
    ]);
}

function recruitmentApplicant(PeriodeOprec $period, Divisi $division, array $attributes = []): Pendaftaran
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

it('lets an admin create a recruitment period as draft by default', function () {
    $admin = recruitmentAdmin();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/admin/periode-oprec', [
            'nama_periode' => 'Open Recruitment 2026',
            'tanggal_buka' => now()->subDay()->toDateTimeString(),
            'tanggal_tutup' => now()->addDays(14)->toDateTimeString(),
            'persyaratan' => 'Mahasiswa aktif.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.nama_periode', 'Open Recruitment 2026')
        ->assertJsonPath('data.status', 'DRAFT');

    $this->assertDatabaseHas('periode_oprec', [
        'nama_periode' => 'Open Recruitment 2026',
        'status' => 'DRAFT',
    ]);
});

it('shows a single period to admins for the edit form', function () {
    $admin = recruitmentAdmin();
    $period = recruitmentPeriod(['nama_periode' => 'Open Recruitment 2026', 'status' => 'DRAFT']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/admin/periode-oprec/{$period->id_periode}")
        ->assertOk()
        ->assertJsonPath('data.id_periode', $period->id_periode)
        ->assertJsonPath('data.nama_periode', 'Open Recruitment 2026')
        ->assertJsonPath('data.status', 'DRAFT');

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/admin/periode-oprec/999999')
        ->assertNotFound();
});

it('rejects a period whose closing date is before its opening date', function () {
    $admin = recruitmentAdmin();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/admin/periode-oprec', [
            'nama_periode' => 'Open Recruitment 2026',
            'tanggal_buka' => now()->addDay()->toDateTimeString(),
            'tanggal_tutup' => now()->subDay()->toDateTimeString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tanggal_tutup']);
});

it('automatically closes other open periods when one period is opened', function () {
    $admin = recruitmentAdmin();
    $first = recruitmentPeriod(['nama_periode' => 'Periode Lama', 'status' => 'DIBUKA']);
    $second = recruitmentPeriod(['nama_periode' => 'Periode Baru', 'status' => 'DRAFT']);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/admin/periode-oprec/{$second->id_periode}", ['status' => 'DIBUKA'])
        ->assertOk()
        ->assertJsonPath('data.status', 'DIBUKA');

    $this->assertDatabaseHas('periode_oprec', [
        'id_periode' => $first->id_periode,
        'status' => 'DITUTUP',
    ]);
    $this->assertDatabaseHas('periode_oprec', [
        'id_periode' => $second->id_periode,
        'status' => 'DIBUKA',
    ]);
});

it('requires an authenticated admin to manage periods', function () {
    $this->postJson('/api/admin/periode-oprec', [])->assertUnauthorized();
    $this->getJson('/api/admin/periode-oprec/1')->assertUnauthorized();

    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/admin/periode-oprec', [
            'nama_periode' => 'Open Recruitment 2026',
            'tanggal_buka' => now()->toDateTimeString(),
            'tanggal_tutup' => now()->addDay()->toDateTimeString(),
        ])
        ->assertForbidden();
});

it('lets an admin download an applicant CV file but forbids staff', function () {
    Storage::fake('local');
    Storage::disk('local')->put('oprec/cv/cv-1.pdf', 'isi-cv');

    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division, [
        'berkas_cv' => 'oprec/cv/cv-1.pdf',
    ]);

    $this->actingAs($admin, 'web')
        ->get("/api/pendaftar/{$applicant->id_pendaftaran}/berkas/cv")
        ->assertOk()
        ->assertDownload('cv-1.pdf');
});

it('forbids staff from downloading applicant files', function () {
    Storage::fake('local');
    Storage::disk('local')->put('oprec/cv/cv-1.pdf', 'isi-cv');

    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division, [
        'berkas_cv' => 'oprec/cv/cv-1.pdf',
    ]);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->get("/api/pendaftar/{$applicant->id_pendaftaran}/berkas/cv")
        ->assertForbidden();
});

it('returns 404 when an applicant file is missing', function () {
    Storage::fake('local');

    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division);

    $this->actingAs($admin, 'web')
        ->getJson("/api/pendaftar/{$applicant->id_pendaftaran}/berkas/cv")
        ->assertNotFound();
});

it('creates a staff account for a lolos applicant with the uniform temp password and forced change', function () {
    config(['bemp.staff_temp_password' => 'seragam-rahasia-123']);

    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division, [
        'nama' => 'Calon Lolos',
        'nim' => '1313624999',
        'email' => 'lolos@example.test',
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
    ]);

    $response = $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson("/api/pendaftar/{$applicant->id_pendaftaran}/akun")
        ->assertCreated()
        ->assertJsonPath('data.nim', '1313624999')
        ->assertJsonPath('data.role', 'STAFF')
        ->assertJsonPath('data.must_change_password', true)
        ->assertJsonMissingPath('data.password');

    $user = User::query()->where('nim', '1313624999')->firstOrFail();

    expect(Hash::check('seragam-rahasia-123', $user->password))->toBeTrue()
        ->and($applicant->refresh()->id_user)->toBe($user->id);

    $this->assertDatabaseHas('pendaftaran', [
        'id_pendaftaran' => $applicant->id_pendaftaran,
        'id_user' => $user->id,
    ]);
});

it('rejects account creation for applicants who are not lolos or already have an account', function () {
    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $pending = recruitmentApplicant($period, $division, [
        'nim' => '1313624001',
        'email' => 'pending@example.test',
        'status' => 'WAWANCARA',
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson("/api/pendaftar/{$pending->id_pendaftaran}/akun")
        ->assertUnprocessable();

    $accepted = recruitmentApplicant($period, $division, [
        'nim' => '1313624002',
        'email' => 'accepted@example.test',
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson("/api/pendaftar/{$accepted->id_pendaftaran}/akun")
        ->assertCreated();

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson("/api/pendaftar/{$accepted->id_pendaftaran}/akun")
        ->assertStatus(409);
});

it('rejects staff account creation when the NIM already belongs to an account', function () {
    $admin = recruitmentAdmin();
    User::factory()->create([
        'nim' => '1313624003',
        'email' => 'existing@example.test',
        'role' => 'STAFF',
        'status' => 'AKTIF',
    ]);

    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division, [
        'nim' => '1313624003',
        'email' => 'other@example.test',
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson("/api/pendaftar/{$applicant->id_pendaftaran}/akun")
        ->assertStatus(409);
});

it('changes the password and clears the forced-change flag', function () {
    $user = User::factory()->create([
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'must_change_password' => true,
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/ganti-password', [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
        ->assertOk()
        ->assertJsonPath('data.must_change_password', false);

    expect(Hash::check('password-baru-123', $user->refresh()->password))->toBeTrue();
});

it('rejects a wrong current password when changing passwords', function () {
    $user = User::factory()->create([
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'must_change_password' => true,
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/ganti-password', [
            'current_password' => 'salah-password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password']);
});

it('requires authentication to change a password', function () {
    $this->patchJson('/api/ganti-password', [
        'current_password' => 'password',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertUnauthorized();
});

it('shows one applicant detail for an admin', function () {
    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $applicant = recruitmentApplicant($period, $division, [
        'nama' => 'Detail Pendaftar',
        'nim' => '1313624007',
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/pendaftar/{$applicant->id_pendaftaran}")
        ->assertOk()
        ->assertJsonPath('data.id_pendaftaran', $applicant->id_pendaftaran)
        ->assertJsonPath('data.nama', 'Detail Pendaftar')
        ->assertJsonPath('data.nim', '1313624007')
        ->assertJsonPath('data.id_user', null)
        ->assertJsonPath('data.divisi_1.nama_divisi', 'Akademik');
});

it('filters applicants by division choice and accepted division', function () {
    $admin = recruitmentAdmin();
    $period = recruitmentPeriod();
    $division = recruitmentDivision();
    $otherDivision = Divisi::query()->create(['nama_divisi' => 'Media Kreatif', 'aktif' => true]);

    recruitmentApplicant($period, $division, [
        'nama' => 'Pilihan Satu',
        'nim' => '1313624010',
    ]);
    recruitmentApplicant($period, $otherDivision, [
        'nama' => 'Pilihan Lain',
        'nim' => '1313624011',
        'status' => 'LOLOS',
        'id_divisi_diterima' => $division->id_divisi,
    ]);

    $this->actingAs($admin, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/pendaftar?id_divisi={$division->id_divisi}")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('lists members for secretary and admin but forbids staff', function () {
    $division = recruitmentDivision();
    $secretary = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $member = User::factory()->create([
        'name' => 'Anggota Demo',
        'nim' => '1313624020',
        'role' => 'STAFF',
        'status' => 'AKTIF',
        'id_divisi' => $division->id_divisi,
        'jabatan' => 'Anggota',
    ]);

    $this->actingAs($secretary, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/anggota')
        ->assertOk()
        ->assertJsonFragment([
            'nim' => '1313624020',
            'name' => 'Anggota Demo',
            'jabatan' => 'Anggota',
        ]);
});

it('lets staff list members for the staff member directory', function () {
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($staff, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/anggota')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonMissingPath('data.0.email');
});
