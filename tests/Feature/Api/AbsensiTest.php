<?php

use App\Models\Absensi;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('absensi');
    Schema::dropIfExists('rapat');
    Schema::dropIfExists('users');
    Schema::dropIfExists('divisi');

    Schema::create('divisi', function (Blueprint $table) {
        $table->increments('id_divisi');
        $table->string('nama_divisi', 100)->unique();
        $table->text('deskripsi')->nullable();
        $table->boolean('aktif')->default(true);
        $table->timestamps();
    });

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

    Schema::create('rapat', function (Blueprint $table) {
        $table->increments('id_rapat');
        $table->unsignedInteger('id_divisi')->nullable();
        $table->unsignedBigInteger('dibuat_oleh');
        $table->string('agenda', 160);
        $table->text('deskripsi')->nullable();
        $table->string('lokasi', 160);
        $table->dateTime('mulai');
        $table->dateTime('selesai');
        $table->string('status')->default('TERJADWAL');
        $table->string('kode_absensi_hash', 255)->nullable();
        $table->dateTime('absensi_dibuka_pada')->nullable();
        $table->dateTime('absensi_ditutup_pada')->nullable();
        $table->boolean('sesi_absensi_aktif')->default(false);
        $table->timestamps();
    });

    Schema::create('absensi', function (Blueprint $table) {
        $table->increments('id_absensi');
        $table->unsignedInteger('id_rapat');
        $table->unsignedBigInteger('id_user');
        $table->string('status');
        $table->dateTime('waktu_absen')->nullable();
        $table->unsignedBigInteger('dicatat_oleh')->nullable();
        $table->string('keterangan', 255)->nullable();
        $table->timestamps();
        $table->unique(['id_rapat', 'id_user']);
    });
});

function makeAbsensiRapatRecord(User $creator, array $attributes = []): Rapat
{
    $mulai = now()->startOfMonth()->addDays(14)->setTime(10, 0);

    return Rapat::query()->create(array_merge([
        'id_divisi' => null,
        'dibuat_oleh' => $creator->id,
        'agenda' => 'Rapat Koordinasi',
        'deskripsi' => null,
        'lokasi' => 'Sekretariat',
        'mulai' => $mulai,
        'selesai' => $mulai->copy()->addHours(2),
        'status' => 'TERJADWAL',
    ], $attributes));
}

function actingAsAbsensiUser($test, User $user): mixed
{
    return $test->actingAs($user, 'sanctum')->withHeader('Origin', 'http://localhost');
}

it('opens an attendance session with a one-time code for secretaries and admins', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user);

    $response = actingAsAbsensiUser($this, $user)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/buka")
        ->assertCreated()
        ->assertJsonPath('data.status', 'BERLANGSUNG')
        ->assertJsonPath('data.sesi_absensi_aktif', true)
        ->assertJsonMissingPath('data.kode_absensi_hash')
        ->assertJsonMissingPath('kode_absensi_hash');

    $kode = $response->json('kode_absensi');

    expect($kode)->toBeString()
        ->and(strlen($kode))->toBe(6)
        ->and($kode)->toMatch('/^[A-Z0-9]{6}$/');

    $rapat->refresh();

    expect($rapat->status)->toBe('BERLANGSUNG')
        ->and($rapat->sesi_absensi_aktif)->toBeTrue()
        ->and($rapat->absensi_dibuka_pada)->not->toBeNull()
        ->and(Hash::check($kode, (string) $rapat->kode_absensi_hash))->toBeTrue();
});

it('forbids staff from opening, closing, recapping, or manually marking attendance', function () {
    $creator = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($creator);

    actingAsAbsensiUser($this, $staff)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/buka")
        ->assertForbidden();

    actingAsAbsensiUser($this, $staff)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/tutup")
        ->assertForbidden();

    actingAsAbsensiUser($this, $staff)
        ->getJson("/api/rapat/{$rapat->id_rapat}/absensi")
        ->assertForbidden();

    actingAsAbsensiUser($this, $staff)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $staff->id,
            'status' => 'ALPA',
        ])
        ->assertForbidden();
});

it('requires authentication for attendance endpoints', function () {
    $this->postJson('/api/absensi', ['kode_absensi' => 'ABC123'])->assertUnauthorized();
    $this->postJson('/api/rapat/1/absensi/buka')->assertUnauthorized();
    $this->getJson('/api/rapat/1/absensi')->assertUnauthorized();
});

it('rejects opening a session twice or for cancelled and finished meetings', function (string $status) {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user, [
        'status' => $status === 'BERLANGSUNG' ? 'BERLANGSUNG' : $status,
        'sesi_absensi_aktif' => $status === 'BERLANGSUNG',
        'kode_absensi_hash' => $status === 'BERLANGSUNG' ? Hash::make('ABC123') : null,
    ]);

    actingAsAbsensiUser($this, $user)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/buka")
        ->assertStatus(409);

    expect($rapat->refresh()->status)->toBe($status);
})->with(['BERLANGSUNG', 'SELESAI', 'DIBATALKAN']);

it('closes an active session and marks the meeting finished', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user);

    actingAsAbsensiUser($this, $user)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/buka")
        ->assertCreated();

    actingAsAbsensiUser($this, $user)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/tutup")
        ->assertOk()
        ->assertJsonPath('data.status', 'SELESAI')
        ->assertJsonPath('data.sesi_absensi_aktif', false);

    $rapat->refresh();

    expect($rapat->status)->toBe('SELESAI')
        ->and($rapat->sesi_absensi_aktif)->toBeFalse()
        ->and($rapat->absensi_ditutup_pada)->not->toBeNull();

    actingAsAbsensiUser($this, $user)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/tutup")
        ->assertStatus(409);
});

it('records self attendance with a valid code only once', function () {
    $secretary = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $staff = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($secretary);

    $kode = actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/buka")
        ->assertCreated()
        ->json('kode_absensi');

    actingAsAbsensiUser($this, $staff)
        ->postJson('/api/absensi', ['kode_absensi' => 'ZZZZ99'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_absensi']);

    actingAsAbsensiUser($this, $staff)
        ->postJson('/api/absensi', ['kode_absensi' => strtolower($kode)])
        ->assertCreated()
        ->assertJsonPath('data.status', 'HADIR')
        ->assertJsonPath('data.id_user', $staff->id)
        ->assertJsonPath('data.dicatat_oleh', $staff->id)
        ->assertJsonPath('data.agenda_rapat', 'Rapat Koordinasi');

    expect(Absensi::query()->count())->toBe(1);

    actingAsAbsensiUser($this, $staff)
        ->postJson('/api/absensi', ['kode_absensi' => $kode])
        ->assertStatus(409);

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/tutup")
        ->assertOk();

    $other = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    actingAsAbsensiUser($this, $other)
        ->postJson('/api/absensi', ['kode_absensi' => $kode])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_absensi']);
});

it('returns recap counts and active members who have not attended', function () {
    $secretary = User::factory()->create(['name' => 'Sekretaris', 'role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $present = User::factory()->create(['name' => 'Hadir', 'role' => 'STAFF', 'status' => 'AKTIF']);
    $missing = User::factory()->create(['name' => 'Belum', 'role' => 'STAFF', 'status' => 'AKTIF']);
    $inactive = User::factory()->create(['name' => 'Nonaktif', 'role' => 'STAFF', 'status' => 'NONAKTIF']);
    $rapat = makeAbsensiRapatRecord($secretary, [
        'status' => 'BERLANGSUNG',
        'sesi_absensi_aktif' => true,
        'kode_absensi_hash' => Hash::make('ABC123'),
    ]);

    Absensi::query()->create([
        'id_rapat' => $rapat->id_rapat,
        'id_user' => $present->id,
        'status' => 'HADIR',
        'waktu_absen' => now(),
        'dicatat_oleh' => $present->id,
    ]);

    $response = actingAsAbsensiUser($this, $secretary)
        ->getJson("/api/rapat/{$rapat->id_rapat}/absensi")
        ->assertOk()
        ->assertJsonPath('data.rapat.id_rapat', $rapat->id_rapat)
        ->assertJsonPath('data.ringkasan.total_aktif', 3)
        ->assertJsonPath('data.ringkasan.hadir', 1)
        ->assertJsonPath('data.ringkasan.izin', 0)
        ->assertJsonPath('data.ringkasan.alpa', 0)
        ->assertJsonPath('data.ringkasan.belum', 2)
        ->assertJsonPath('data.absensi.0.nama_user', 'Hadir');

    $missingNames = collect($response->json('data.belum_mengisi'))->pluck('name');

    expect($missingNames)->toContain('Belum')
        ->and($missingNames)->toContain('Sekretaris')
        ->and($missingNames)->not->toContain('Nonaktif')
        ->and($missingNames)->not->toContain('Hadir');

    expect($inactive->status)->toBe('NONAKTIF');
    expect($missing->status)->toBe('AKTIF');
});

it('rejects recap for scheduled and cancelled meetings', function (string $status) {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user, ['status' => $status]);

    actingAsAbsensiUser($this, $user)
        ->getJson("/api/rapat/{$rapat->id_rapat}/absensi")
        ->assertStatus(409);
})->with(['TERJADWAL', 'DIBATALKAN']);

it('manually marks missing members after the session closes and records who marked them', function () {
    $secretary = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $present = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $missing = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($secretary, [
        'status' => 'BERLANGSUNG',
        'sesi_absensi_aktif' => true,
        'kode_absensi_hash' => Hash::make('ABC123'),
    ]);

    Absensi::query()->create([
        'id_rapat' => $rapat->id_rapat,
        'id_user' => $present->id,
        'status' => 'HADIR',
        'waktu_absen' => now(),
        'dicatat_oleh' => $present->id,
    ]);

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $missing->id,
            'status' => 'ALPA',
        ])
        ->assertStatus(409);

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/tutup")
        ->assertOk();

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $present->id,
            'status' => 'ALPA',
        ])
        ->assertStatus(409);

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $present->id,
            'status' => 'HADIR',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $missing->id,
            'status' => 'ALPA',
            'keterangan' => 'Tidak hadir tanpa kabar',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'ALPA')
        ->assertJsonPath('data.dicatat_oleh', $secretary->id)
        ->assertJsonPath('data.keterangan', 'Tidak hadir tanpa kabar');

    actingAsAbsensiUser($this, $secretary)
        ->postJson("/api/rapat/{$rapat->id_rapat}/absensi/manual", [
            'id_user' => $missing->id,
            'status' => 'IZIN',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'IZIN');

    $this->assertDatabaseHas('absensi', [
        'id_rapat' => $rapat->id_rapat,
        'id_user' => $missing->id,
        'status' => 'IZIN',
        'dicatat_oleh' => $secretary->id,
    ]);
});

it('blocks editing and deleting meetings that are no longer scheduled', function (string $status) {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user, ['status' => $status]);

    actingAsAbsensiUser($this, $user)
        ->patchJson("/api/rapat/{$rapat->id_rapat}", ['agenda' => 'Agenda Baru'])
        ->assertStatus(409);

    if ($status !== 'DIBATALKAN') {
        actingAsAbsensiUser($this, $user)
            ->deleteJson("/api/rapat/{$rapat->id_rapat}")
            ->assertStatus(409);
    }
})->with(['BERLANGSUNG', 'SELESAI', 'DIBATALKAN']);

it('prevents cancelling a meeting that is already running', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user, ['status' => 'BERLANGSUNG', 'sesi_absensi_aktif' => true]);

    actingAsAbsensiUser($this, $user)
        ->patchJson("/api/rapat/{$rapat->id_rapat}", ['status' => 'DIBATALKAN'])
        ->assertStatus(409);

    expect($rapat->refresh()->status)->toBe('BERLANGSUNG');
});

it('allows deleting a cancelled meeting without attendance', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeAbsensiRapatRecord($user, ['status' => 'DIBATALKAN']);

    actingAsAbsensiUser($this, $user)
        ->deleteJson("/api/rapat/{$rapat->id_rapat}")
        ->assertNoContent();

    $this->assertDatabaseMissing('rapat', ['id_rapat' => $rapat->id_rapat]);
});
