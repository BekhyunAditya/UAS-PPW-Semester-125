import assert from 'node:assert/strict';
import { mkdir, writeFile } from 'node:fs/promises';
import { spawnSync } from 'node:child_process';

const base = (process.env.AC_BASE_URL || 'http://127.0.0.1:18080').replace(/\/+$/, '');
const evidence = process.env.AC_EVIDENCE || 'evidence/api';
if (!['127.0.0.1', 'localhost'].includes(new URL(base).hostname) || process.env.AC_TEST_MUTATE !== '1') {
    throw new Error('Jalankan pada server demo lokal yang baru di-reset dengan AC_TEST_MUTATE=1.');
}
const password = 'DemoCare!2026';
let checks = 0;
const journal = [];

function pass(label) {
    checks++;
    console.log('PASS', label);
}

function inputToken(html) {
    return html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
}

class Client {
    cookie = '';
    csrf = '';
    async request(path, { method = 'GET', form, json, raw, csrf = true } = {}) {
        const headers = {};
        if (this.cookie) headers.Cookie = this.cookie;
        if (path.startsWith('/api/')) headers.Accept = 'application/json';
        if (form) {
            headers['Content-Type'] = 'application/x-www-form-urlencoded';
        } else if (json !== undefined || raw !== undefined) {
            headers['Content-Type'] = 'application/json';
            if (csrf) headers['X-CSRF-Token'] = this.csrf;
        }
        const response = await fetch(base + path, {
            method, headers, redirect: 'manual',
            body: form ? new URLSearchParams(form) : (raw ?? (json === undefined ? undefined : JSON.stringify(json))),
        });
        const cookie = response.headers.get('set-cookie');
        if (cookie) this.cookie = cookie.split(';')[0];
        const text = await response.text();
        const contentType = response.headers.get('content-type') || '';
        const body = contentType.includes('application/json') ? JSON.parse(text) : text;
        if (path.startsWith('/api/')) {
            journal.push({ method, path, status: response.status, location: response.headers.get('location'), body });
        }
        return { status: response.status, headers: response.headers, body };
    }
    async login(name, key = password) {
        const page = await this.request('/masuk');
        assert.equal(page.status, 200, 'Halaman login');
        assert.ok(inputToken(page.body), 'Token login');
        const before = this.cookie;
        const submit = await this.request('/masuk', {
            method: 'POST',
            form: { _csrf: inputToken(page.body), email: name + '@academiccare.test', password: key },
        });
        assert.equal(submit.status, 303);
        if (key !== password) {
            assert.match(submit.headers.get('location'), /\/masuk$/);
            assert.match((await this.request('/masuk')).body, /Email atau kata sandi salah/);
            return this;
        }
        assert.match(submit.headers.get('location'), /\/dashboard$/);
        assert.notEqual(before, this.cookie, 'Session ID diperbarui');
        assert.match(submit.headers.get('set-cookie'), /HttpOnly/i);
        assert.match(submit.headers.get('set-cookie'), /SameSite=Lax/i);
        const home = await this.request('/beranda');
        this.csrf = home.body.match(/name="csrf-token" content="([a-f0-9]+)"/)?.[1];
        assert.ok(this.csrf, 'Token sesi diperoleh dari Beranda');
        assert.equal((await this.request('/dashboard')).status, 200, 'Dasbor peran');
        return this;
    }
    async logout() {
        const oldCookie = this.cookie;
        assert.equal((await this.request('/keluar', { method: 'POST', form: { _csrf: this.csrf } })).status, 303);
        this.cookie = oldCookie;
        const result = await this.request('/dashboard');
        assert.equal(result.status, 302);
        assert.match(result.headers.get('location'), /\/masuk$/);
    }
}

async function expect(request, status, label, code) {
    const result = await request;
    assert.equal(result.status, status, label + ': ' + JSON.stringify(result.body).slice(0, 340));
    if (code) assert.equal(result.body.error?.code, code, label);
    pass(label);
    return result;
}
const create = (client, json) => client.request('/api/pengajuan', { method: 'POST', json });
const transition = (client, id, json) => client.request('/api/pengajuan/' + id + '/status', { method: 'PATCH', json });
const session = (client, id, json) => client.request('/api/sesi/' + id + '/status', { method: 'PATCH', json });
const detail = (client, id) => client.request('/api/pengajuan/' + id);
const startAt = (days, minutes = 0) => new Date(Date.now() + days * 86400000 + (7 * 60 + minutes) * 60000)
    .toISOString().slice(0, 19) + '+07:00';

function verifyRaceDatabase() {
    const run = spawnSync(process.env.AC_PHP || 'php', ['tests/integration/race-stock.php'], { encoding: 'utf8' });
    assert.equal(run.status, 0, 'Saldo race dari SQL: ' + run.error + ' ' + run.stderr);
    const balances = JSON.parse(run.stdout);
    assert.deepEqual(balances, { stok_fisik: 10, stok_terreservasi: 6, stok_tersedia: 4, mutasi_reservasi: 1 });
    journal.push({ check: 'Saldo langsung dari MariaDB setelah race reservasi', balances });
    pass('Race stok SQL: fisik 10, terreservasi 6, tersedia 4, satu mutasi');
}

try {
    await new Client().login('rani', 'PasswordKeliru');
    pass('Login dengan password salah');
    for (const name of ['rani', 'dimas', 'nara', 'bima', 'operasional', 'keuangan']) {
        const client = await new Client().login(name);
        await client.logout();
        pass('Login, rotasi sesi, dashboard dan logout ' + name);
    }
    const [student, other, mentor, alternate, ops, ops2, finance] = await Promise.all(
        ['rani', 'dimas', 'nara', 'bima', 'operasional', 'operasional', 'keuangan'].map(x => new Client().login(x)),
    );
    const anonymous = new Client();
    await expect(detail(anonymous, 101), 401, 'API membutuhkan login', 'PERLU_LOGIN');
    await expect(detail(other, 101), 403, 'Ownership mahasiswa', 'AKSES_DITOLAK');
    await expect(detail(finance, 101), 200, 'Admin Master hasil migrasi dapat mengakses pengajuan');
    await expect(detail(ops, 4294967295), 404, 'ID valid tanpa data', 'DATA_TIDAK_DITEMUKAN');
    await expect(detail(student, 0), 422, 'ID nol', 'INPUT_TIDAK_VALID');
    await expect(create(mentor, { jenis_layanan: 'KONSULTASI', topik: 'Evaluasi' }), 403, 'Mentor tidak mengajukan', 'AKSES_DITOLAK');
    await expect(student.request('/api/pengajuan', { method: 'POST', json: {}, csrf: false }), 403, 'POST tanpa CSRF', 'CSRF_TIDAK_VALID');
    await expect(student.request('/api/pengajuan', { method: 'POST', raw: '{' }), 400, 'JSON rusak', 'JSON_RUSAK');
    await expect(create(student, { jenis_layanan: 'KONSULTASI', topik: '' }), 422, 'Topik wajib', 'INPUT_TIDAK_VALID');
    await expect(create(student, { jenis_layanan: 'PAKET_MODUL', topik: 'Paket', modul_id: 7, jumlah_modul: 0 }),
        422, 'Jumlah paket wajib positif', 'INPUT_TIDAK_VALID');
    await expect(create(student, { jenis_layanan: 'PAKET_MODUL', topik: 'Paket', modul_id: 7, jumlah_modul: '2' }),
        422, 'Jumlah paket wajib berupa angka JSON', 'INPUT_TIDAK_VALID');
    await expect(create(student, { jenis_layanan: 'TUTORING', topik: 'Sesi tanpa modul', modul_id: null }),
        422, 'Sesi tidak menerima kolom modul, termasuk saat nilainya null', 'INPUT_TIDAK_VALID');
    const literal = "Catatan D'Ayu & relasi A < B > C";
    const c = await expect(create(student, { jenis_layanan: 'KONSULTASI', topik: literal }), 201, 'T1 konsultasi dengan satu kutip dan tanda HTML sebagai teks');
    assert.ok(c.headers.get('location').endsWith('/api/pengajuan/' + c.body.data.id));
    const consultation = c.body.data.id;
    const d = await expect(detail(student, consultation), 200, 'T1 detail dan riwayat BUAT');
    assert.equal(d.body.data.topik, literal);
    assert.equal(d.body.data.riwayat[0].aksi, 'BUAT');
    const web = await student.request('/pengajuan/' + consultation);
    assert.equal(web.status, 200);
    assert.match(web.body, /D(?:&#039;|&apos;)Ayu &amp; relasi A &lt; B &gt; C/);
    pass('Nilai disimpan sebagai teks dan di-escape saat dirender');
    const tutoring = (await expect(create(student, { jenis_layanan: 'TUTORING', topik: 'Latihan rekursi' }), 201, 'T1 tutoring')).body.data.id;
    const packageId = (await expect(create(student, { jenis_layanan: 'PAKET_MODUL', topik: 'Latihan modul', modul_id: 7, jumlah_modul: 2 }),
        201, 'T1 paket valid')).body.data.id;

    await expect(transition(student, 102, { aksi: 'RESERVASI' }), 403, 'Mahasiswa tidak mereservasi', 'AKSES_DITOLAK');
    await expect(transition(ops, 103, { aksi: 'RESERVASI' }), 409, 'Reservasi stok kurang', 'STOK_KURANG');
    const raceStock = await Promise.all([transition(ops, 109, { aksi: 'RESERVASI' }), transition(ops2, 110, { aksi: 'RESERVASI' })]);
    assert.deepEqual(raceStock.map(x => x.status).sort(), [200, 409]);
    assert.equal(raceStock.find(x => x.status === 409).body.error.code, 'STOK_KURANG');
    pass('T4 dua request serentak: satu sukses, satu STOK_KURANG');
    verifyRaceDatabase();
    const stockOwners = [student, other];
    const winner = raceStock.findIndex(x => x.status === 200);
    await expect(transition(stockOwners[winner], 109 + winner, { aksi: 'BATALKAN', alasan: 'Lepas uji serentak' }), 200, 'T8 lepas stok oleh pemilik');
    assert.equal((await detail(stockOwners[winner], 109 + winner)).body.data.modul.status_reservasi, 'DILEPAS');
    await expect(transition(ops, packageId, { aksi: 'RESERVASI' }), 200, 'T4 reservasi paket valid');
    await expect(transition(ops, packageId, { aksi: 'SERAHKAN' }), 200, 'T5 serahkan paket');
    await expect(transition(ops, packageId, { aksi: 'SERAHKAN' }), 409, 'Penyerahan ulang ditolak', 'KONFLIK_STATUS');
    await expect(transition(student, packageId, { aksi: 'BATALKAN', alasan: 'Sudah diserahkan' }), 409, 'Paket diserahkan tidak dibatalkan', 'KONFLIK_STATUS');

    await expect(transition(ops, tutoring, { aksi: 'TOLAK' }), 422, 'Alasan penolakan wajib', 'INPUT_TIDAK_VALID');
    await expect(transition(ops, tutoring, { aksi: 'TOLAK', alasan: 'Topik memerlukan penyesuaian' }), 200, 'T2 penolakan dan alasan');
    assert.equal((await detail(student, tutoring)).body.data.riwayat.at(-1).alasan, 'Topik memerlukan penyesuaian');
    const pending = (await create(student, { jenis_layanan: 'TUTORING', topik: 'Batal sebelum diproses' })).body.data.id;
    await expect(transition(student, pending, { aksi: 'BATALKAN', alasan: 'Saya sudah mendapat bantuan' }), 200, 'T6 batal sebelum diproses');

    const second = (await create(student, { jenis_layanan: 'KONSULTASI', topik: 'Bentrok uji serentak' })).body.data.id;
    const third = (await create(student, { jenis_layanan: 'KONSULTASI', topik: 'Jadwal bersambungan' })).body.data.id;
    const schedule = { aksi: 'JADWALKAN', mentor_id: 31, jadwal_mulai: startAt(5), durasi_rencana_menit: 60 };
    const schedules = await Promise.all([transition(ops, consultation, schedule), transition(ops2, second, schedule)]);
    assert.deepEqual(schedules.map(x => x.status).sort(), [200, 409]);
    assert.equal(schedules.find(x => x.status === 409).body.error.code, 'JADWAL_BENTROK');
    pass('T3 dua jadwal serentak: satu sukses, satu JADWAL_BENTROK');
    const adjacent = { ...schedule, jadwal_mulai: new Date(Date.parse(schedule.jadwal_mulai) + 3600000 + 7 * 3600000).toISOString().slice(0, 19) + '+07:00' };
    const next = await expect(transition(ops, third, adjacent), 200, 'Jadwal tepat bersambungan diterima');
    const booked = schedules.find(x => x.status === 200).body.data;
    await expect(detail(mentor, booked.id), 200, 'Mentor ditugaskan membaca detail');
    await expect(detail(alternate, booked.id), 403, 'Mentor lain tidak membaca detail', 'AKSES_DITOLAK');
    const report = { aksi: 'CATAT_TERLAKSANA', catatan_sesi: 'Review normalisasi dan latihan', durasi_aktual_menit: 47 };
    const close = { aksi: 'TUTUP_SESI', faktor_kesulitan: 1.25 };
    await expect(session(mentor, next.body.data.sesi_id, report), 409, 'Sesi belum mulai tidak dicatat', 'KONFLIK_STATUS');
    await expect(session(ops, next.body.data.sesi_id, close), 409, 'Sesi terjadwal tidak ditutup', 'KONFLIK_STATUS');
    await expect(transition(student, third, { aksi: 'BATALKAN', alasan: 'Jadwal kuliah' }), 200, 'T7 pemilik batal sebelum mulai');
    await expect(transition(student, 104, { aksi: 'BATALKAN', alasan: 'Setelah jam mulai' }), 409, 'Pemilik tidak batal melewati jam mulai', 'KONFLIK_STATUS');
    await expect(session(alternate, 501, report), 403, 'Mentor lain tidak mencatat', 'AKSES_DITOLAK');
    await expect(session(mentor, 501, { ...report, durasi_aktual_menit: 0 }), 422, 'Durasi aktual 0 ditolak', 'INPUT_TIDAK_VALID');
    const recorded = await expect(session(mentor, 501, report), 200, 'T9 mentor mencatat 47 menit');
    assert.equal(recorded.body.data.status_pengajuan, 'TERJADWAL');
    assert.equal((await detail(student, 104)).body.data.sesi.catatan_sesi, undefined);
    pass('Catatan internal sesi disembunyikan dari mahasiswa');
    await expect(transition(ops, 104, { aksi: 'BATALKAN', alasan: 'Sesi telah terlaksana' }), 409, 'Sesi terlaksana tidak dibatalkan', 'KONFLIK_STATUS');
    await expect(session(mentor, 501, close), 403, 'Mentor tidak menutup sesi', 'AKSES_DITOLAK');
    await expect(session(ops, 501, { ...close, faktor_kesulitan: 1.5 }), 422, 'Faktor kesulitan 1,50 ditolak', 'INPUT_TIDAK_VALID');
    await expect(session(ops, 501, { ...close, faktor_kesulitan: '1.25' }), 422, 'Faktor numerik wajib berupa angka JSON', 'INPUT_TIDAK_VALID');
    const closures = await Promise.all([session(ops, 501, close), session(ops2, 501, close)]);
    assert.deepEqual(closures.map(x => x.status).sort(), [200, 409]);
    const closed = closures.find(x => x.status === 200).body.data;
    assert.equal(Number(closed.honor.nominal_rupiah), 73438);
    assert.equal(closures.find(x => x.status === 409).body.error.code, 'KONFLIK_STATUS');
    pass('T10 penutupan serentak: satu honor Rp73.438 dan satu konflik');
    const done = (await detail(student, 104)).body.data;
    assert.equal(done.status, 'SELESAI');
    assert.deepEqual(done.riwayat.map(x => x.aksi), ['BUAT', 'JADWALKAN', 'CATAT_TERLAKSANA', 'TUTUP_SESI']);
    pass('Riwayat sesi tersusun lengkap dan konsisten');
    await expect(ops.request('/honor/901'), 200, 'Admin Master dapat membuka honor');
} finally {
    await mkdir(evidence, { recursive: true });
    await writeFile(evidence + '/respons-http.json', JSON.stringify(journal, null, 2));
    console.log('Jumlah pemeriksaan HTTP:', checks);
}

