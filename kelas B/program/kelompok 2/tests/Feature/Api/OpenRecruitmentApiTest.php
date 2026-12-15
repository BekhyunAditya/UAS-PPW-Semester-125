<?php

use App\Models\Divisi;
use App\Models\Pendaftaran;
use App\Models\PeriodeOprec;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-06-15 12:00:00');

    Schema::dropIfExists('pendaftaran');
    Schema::dropIfExists('periode_oprec');
    Schema::dropIfExists('divisi');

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

it('lists only periods that are open and within their dates', function () {
    $activePeriod = PeriodeOprec::query()->create([
        'nama_periode' => 'Open Recruitment 2026',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDay(),
        'status' => 'DIBUKA',
    ]);

    PeriodeOprec::query()->create([
        'nama_periode' => 'Belum Dibuka',
        'tanggal_buka' => now()->addDay(),
        'tanggal_tutup' => now()->addDays(10),
        'status' => 'DIBUKA',
    ]);

    PeriodeOprec::query()->create([
        'nama_periode' => 'Sudah Ditutup',
        'tanggal_buka' => now()->subDays(10),
        'tanggal_tutup' => now()->subDay(),
        'status' => 'DITUTUP',
    ]);

    $this->getJson('/api/periode-oprec')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id_periode', $activePeriod->id_periode)
        ->assertJsonPath('data.0.nama_periode', 'Open Recruitment 2026');
});

it('lists active divisions only', function () {
    $activeDivision = Divisi::query()->create([
        'nama_divisi' => 'Akademik',
        'deskripsi' => 'Kegiatan akademik.',
        'aktif' => true,
    ]);

    Divisi::query()->create([
        'nama_divisi' => 'Divisi Lama',
        'deskripsi' => null,
        'aktif' => false,
    ]);

    $this->getJson('/api/divisi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id_divisi', $activeDivision->id_divisi);
});

it('accepts a public application and stores its PDFs privately', function () {
    Storage::fake('local');

    $period = PeriodeOprec::query()->create([
        'nama_periode' => 'Open Recruitment 2026',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDay(),
        'status' => 'DIBUKA',
    ]);

    $firstDivision = Divisi::query()->create([
        'nama_divisi' => 'Akademik',
        'aktif' => true,
    ]);

    $secondDivision = Divisi::query()->create([
        'nama_divisi' => 'Media Kreatif',
        'aktif' => true,
    ]);

    $response = $this->withHeader('Accept', 'application/json')
        ->post('/api/pendaftaran', [
            'id_periode' => $period->id_periode,
            'nama' => 'Calon Anggota',
            'nim' => '1313624999',
            'email' => 'calon@example.test',
            'no_whatsapp' => '081234567890',
            'angkatan' => now()->year,
            'id_divisi_1' => $firstDivision->id_divisi,
            'id_divisi_2' => $secondDivision->id_divisi,
            'alasan' => 'Ingin berkontribusi.',
            'berkas_cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
        ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'MENDAFTAR')
        ->assertJsonMissingPath('data.berkas_cv')
        ->assertJsonMissingPath('data.berkas_krs');

    $registration = Pendaftaran::query()->findOrFail($response->json('data.id_pendaftaran'));

    $this->assertDatabaseHas('pendaftaran', [
        'id_pendaftaran' => $registration->id_pendaftaran,
        'id_periode' => $period->id_periode,
        'id_divisi_1' => $firstDivision->id_divisi,
        'id_divisi_2' => $secondDivision->id_divisi,
        'angkatan' => now()->year,
        'nim' => '1313624999',
        'status' => 'MENDAFTAR',
        'id_user' => null,
    ]);

    Storage::disk('local')->assertExists($registration->berkas_cv);
    Storage::disk('local')->assertExists($registration->berkas_krs);
});

it('returns no open period when the public recruitment has no active window', function () {
    $this->getJson('/api/periode-oprec')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('rejects a registration for a closed period', function () {
    $closedPeriod = PeriodeOprec::query()->create([
        'nama_periode' => 'Sudah Ditutup',
        'tanggal_buka' => now()->subDays(10),
        'tanggal_tutup' => now()->subDay(),
        'status' => 'DITUTUP',
    ]);

    $this->postJson('/api/pendaftaran', [
        'id_periode' => $closedPeriod->id_periode,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id_periode']);
});

it('rejects a registration when more than one period is open', function () {
    $firstPeriod = PeriodeOprec::query()->create([
        'nama_periode' => 'Open Recruitment 2026',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDay(),
        'status' => 'DIBUKA',
    ]);

    PeriodeOprec::query()->create([
        'nama_periode' => 'Open Recruitment 2027',
        'tanggal_buka' => now()->subDay(),
        'tanggal_tutup' => now()->addDays(10),
        'status' => 'DIBUKA',
    ]);

    $this->postJson('/api/pendaftaran', [
        'id_periode' => $firstPeriod->id_periode,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id_periode']);
});

it('rejects cohort years outside the current and previous two years', function () {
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

    $this->postJson('/api/pendaftaran', [
        'id_periode' => $period->id_periode,
        'nama' => 'Calon Anggota',
        'nim' => '1313624999',
        'email' => 'calon@example.test',
        'no_whatsapp' => '081234567890',
        'angkatan' => now()->year - 3,
        'id_divisi_1' => $division->id_divisi,
        'alasan' => 'Ingin berkontribusi.',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['angkatan']);
});

it('rejects identical division choices', function () {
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

    $this->postJson('/api/pendaftaran', [
        'id_periode' => $period->id_periode,
        'nama' => 'Calon Anggota',
        'nim' => '1313624999',
        'email' => 'calon@example.test',
        'no_whatsapp' => '081234567890',
        'angkatan' => now()->year,
        'id_divisi_1' => $division->id_divisi,
        'id_divisi_2' => $division->id_divisi,
        'alasan' => 'Ingin berkontribusi.',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id_divisi_2']);
});

it('rejects a duplicate NIM within a period', function () {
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

    Pendaftaran::query()->create([
        'id_periode' => $period->id_periode,
        'id_divisi_1' => $division->id_divisi,
        'id_user' => null,
        'nama' => 'Pendaftar Lama',
        'nim' => '1313624999',
        'email' => 'lama@example.test',
        'no_whatsapp' => '081234567891',
        'angkatan' => now()->year,
        'alasan' => 'Sudah mendaftar.',
        'status' => 'MENDAFTAR',
    ]);

    $this->postJson('/api/pendaftaran', [
        'id_periode' => $period->id_periode,
        'nama' => 'Calon Anggota',
        'nim' => '1313624999',
        'email' => 'calon@example.test',
        'no_whatsapp' => '081234567890',
        'angkatan' => now()->year,
        'id_divisi_1' => $division->id_divisi,
        'alasan' => 'Ingin berkontribusi.',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim']);
});

it('rejects a non-PDF CV', function () {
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

    $this->withHeader('Accept', 'application/json')
        ->post('/api/pendaftaran', [
            'id_periode' => $period->id_periode,
            'nama' => 'Calon Anggota',
            'nim' => '1313624999',
            'email' => 'calon@example.test',
            'no_whatsapp' => '081234567890',
            'angkatan' => now()->year,
            'id_divisi_1' => $division->id_divisi,
            'alasan' => 'Ingin berkontribusi.',
            'berkas_cv' => UploadedFile::fake()->create('cv.txt', 100, 'text/plain'),
            'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['berkas_cv']);
});

it('rejects a PDF larger than the upload limit', function () {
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

    $this->withHeader('Accept', 'application/json')
        ->post('/api/pendaftaran', [
            'id_periode' => $period->id_periode,
            'nama' => 'Calon Anggota',
            'nim' => '1313624999',
            'email' => 'calon@example.test',
            'no_whatsapp' => '081234567890',
            'angkatan' => now()->year,
            'id_divisi_1' => $division->id_divisi,
            'alasan' => 'Ingin berkontribusi.',
            'berkas_cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 2049, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['berkas_krs']);
});

it('renders the current and previous two cohort options without submitting program study', function () {
    $response = $this->get('/open-recruitment/formulir')
        ->assertOk()
        ->assertSee('name="angkatan"', false)
        ->assertSee('class="btn-registration-submit" disabled', false)
        ->assertDontSee('name="programStudi"', false);

    foreach ([2026, 2025, 2024] as $year) {
        $response->assertSee('value="'.$year.'"', false);
    }

    $response->assertDontSee('value="2023"', false);
});
