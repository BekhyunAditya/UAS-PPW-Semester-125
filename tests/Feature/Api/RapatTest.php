<?php

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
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

function makeRapatRecord(User $creator, array $attributes = []): Rapat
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

function validRapatPayload(array $attributes = []): array
{
    $mulai = now()->addDay()->setTime(9, 0);

    return array_merge([
        'agenda' => 'Rapat Pleno',
        'deskripsi' => 'Pembahasan program kerja.',
        'lokasi' => 'Ruang Rapat',
        'mulai' => $mulai->toDateTimeString(),
        'selesai' => $mulai->copy()->addHours(2)->toDateTimeString(),
    ], $attributes);
}

it('requires authentication to read or create meetings', function () {
    $this->getJson('/api/rapat')->assertUnauthorized();
    $this->getJson('/api/rapat/1')->assertUnauthorized();
    $this->postJson('/api/rapat', [])->assertUnauthorized();
});

it('allows staff and treasurers to read meetings but not manage them', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/rapat/{$rapat->id_rapat}")
        ->assertOk()
        ->assertJsonPath('data.id_rapat', $rapat->id_rapat);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', [])
        ->assertForbidden();

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/rapat/{$rapat->id_rapat}", ['agenda' => 'Rapat Baru'])
        ->assertForbidden();

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson("/api/rapat/{$rapat->id_rapat}")
        ->assertForbidden();
})->with(['STAFF', 'BENDAHARA']);

it('creates a meeting for secretaries and admins with the logged in user as creator', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'status' => 'AKTIF']);
    $division = Divisi::query()->create(['nama_divisi' => 'Akademik', 'aktif' => true]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload(['id_divisi' => $division->id_divisi]))
        ->assertCreated()
        ->assertJsonPath('data.agenda', 'Rapat Pleno')
        ->assertJsonPath('data.status', 'TERJADWAL')
        ->assertJsonPath('data.dibuat_oleh', $user->id)
        ->assertJsonPath('data.id_divisi', $division->id_divisi)
        ->assertJsonMissingPath('data.kode_absensi_hash');

    $this->assertDatabaseHas('rapat', [
        'agenda' => 'Rapat Pleno',
        'dibuat_oleh' => $user->id,
        'status' => 'TERJADWAL',
    ]);
})->with(['SEKRETARIS', 'ADMIN']);

it('validates required fields when creating a meeting', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['agenda', 'lokasi', 'mulai', 'selesai']);
});

it('rejects a meeting dated in the past when creating one', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $pastStart = now()->subDay()->setTime(9, 0);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload([
            'mulai' => $pastStart->toDateTimeString(),
            'selesai' => $pastStart->copy()->addHours(2)->toDateTimeString(),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mulai']);

    $this->assertDatabaseMissing('rapat', ['agenda' => 'Rapat Pleno']);
});

it('rejects a meeting whose end time is not after the start time', function (string $selesai) {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload([
            'mulai' => '2026-05-10 10:00:00',
            'selesai' => $selesai,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['selesai']);
})->with([
    'sebelum mulai' => ['2026-05-10 09:59:00'],
    'sama dengan mulai' => ['2026-05-10 10:00:00'],
]);

it('rejects a division that does not exist when creating a meeting', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload(['id_divisi' => 9999]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id_divisi']);
});

it('rejects client supplied creator and attendance columns', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload([
            'dibuat_oleh' => $user->id + 1,
            'sesi_absensi_aktif' => true,
            'kode_absensi_hash' => 'hash-dari-klien',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['dibuat_oleh', 'sesi_absensi_aktif', 'kode_absensi_hash']);
});

it('updates a meeting including a partial status change for secretaries and admins', function () {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/rapat/{$rapat->id_rapat}", ['status' => 'DIBATALKAN'])
        ->assertOk()
        ->assertJsonPath('data.status', 'DIBATALKAN');

    $this->assertDatabaseHas('rapat', [
        'id_rapat' => $rapat->id_rapat,
        'status' => 'DIBATALKAN',
    ]);
});

it('only allows TERJADWAL or DIBATALKAN as meeting status on update', function (string $status) {
    $user = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/rapat/{$rapat->id_rapat}", ['status' => $status])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
})->with(['BERLANGSUNG', 'SELESAI']);

it('compares a partial start time update against the stored end time', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson("/api/rapat/{$rapat->id_rapat}", [
            'mulai' => $rapat->selesai->copy()->addHour()->toDateTimeString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['selesai']);
});

it('returns not found for a missing meeting', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat/9999')
        ->assertNotFound();

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->patchJson('/api/rapat/9999', ['agenda' => 'Rapat Baru'])
        ->assertNotFound();

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson('/api/rapat/9999')
        ->assertNotFound();
});

it('lists only meetings in the requested month ordered by start time', function () {
    $user = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);
    $thisMonth = now()->startOfMonth();

    makeRapatRecord($user, [
        'agenda' => 'Rapat Awal',
        'mulai' => $thisMonth->copy()->addDays(4)->setTime(9, 0),
        'selesai' => $thisMonth->copy()->addDays(4)->setTime(11, 0),
    ]);
    makeRapatRecord($user, [
        'agenda' => 'Rapat Akhir',
        'mulai' => $thisMonth->copy()->addDays(20)->setTime(9, 0),
        'selesai' => $thisMonth->copy()->addDays(20)->setTime(11, 0),
    ]);
    makeRapatRecord($user, [
        'agenda' => 'Rapat Bulan Depan',
        'mulai' => $thisMonth->copy()->addMonth()->setTime(9, 0),
        'selesai' => $thisMonth->copy()->addMonth()->setTime(11, 0),
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.agenda', 'Rapat Awal')
        ->assertJsonPath('data.1.agenda', 'Rapat Akhir');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan='.$thisMonth->format('Y-m'))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan='.$thisMonth->copy()->addMonth()->format('Y-m'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.agenda', 'Rapat Bulan Depan');
});

it('validates the month filter format', function (string $bulan) {
    $user = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan='.$bulan)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bulan']);
})->with(['2026-13', '2026-1', 'Desember', '2026-00']);

it('deletes a meeting that has no attendance records', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson("/api/rapat/{$rapat->id_rapat}")
        ->assertNoContent();

    $this->assertDatabaseMissing('rapat', ['id_rapat' => $rapat->id_rapat]);
});

it('refuses to delete a meeting that already has attendance records', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user);

    Absensi::query()->create([
        'id_rapat' => $rapat->id_rapat,
        'id_user' => $user->id,
        'status' => 'HADIR',
        'waktu_absen' => now(),
        'dicatat_oleh' => $user->id,
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->deleteJson("/api/rapat/{$rapat->id_rapat}")
        ->assertStatus(409)
        ->assertJsonPath(
            'message',
            'Rapat tidak dapat dihapus karena sudah memiliki data absensi.',
        );

    $this->assertDatabaseHas('rapat', ['id_rapat' => $rapat->id_rapat]);
    $this->assertDatabaseHas('absensi', [
        'id_rapat' => $rapat->id_rapat,
        'id_user' => $user->id,
    ]);
});

it('never exposes the attendance code hash', function () {
    $user = User::factory()->create(['role' => 'ADMIN', 'status' => 'AKTIF']);
    $rapat = makeRapatRecord($user, ['kode_absensi_hash' => 'rahasia-hash']);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson("/api/rapat/{$rapat->id_rapat}")
        ->assertOk()
        ->assertJsonMissingPath('data.kode_absensi_hash');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat')
        ->assertOk()
        ->assertJsonMissingPath('data.0.kode_absensi_hash');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->postJson('/api/rapat', validRapatPayload())
        ->assertCreated()
        ->assertJsonMissingPath('data.kode_absensi_hash');
});

it('keeps an early Jakarta meeting in December and serializes its start as UTC', function () {
    $user = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    makeRapatRecord($user, [
        'agenda' => 'Rapat Dini Hari Desember',
        'mulai' => '2026-12-01 05:00:00',
        'selesai' => '2026-12-01 07:00:00',
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan=2026-12')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.agenda', 'Rapat Dini Hari Desember')
        ->assertJsonPath('data.0.mulai', '2026-11-30T22:00:00.000000Z');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan=2026-11')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('keeps a late Jakarta meeting in November', function () {
    $user = User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']);

    makeRapatRecord($user, [
        'agenda' => 'Rapat Malam November',
        'mulai' => '2026-11-30 23:30:00',
        'selesai' => '2026-12-01 01:30:00',
    ]);

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan=2026-11')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.agenda', 'Rapat Malam November');

    $this->actingAs($user, 'web')
        ->withHeader('Origin', 'http://localhost')
        ->getJson('/api/rapat?bulan=2026-12')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
