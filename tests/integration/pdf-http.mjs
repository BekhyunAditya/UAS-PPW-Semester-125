import assert from 'node:assert/strict';

const base = (process.env.AC_BASE_URL || 'http://127.0.0.1:18080').replace(/\/+$/, '');
if (!['127.0.0.1', 'localhost'].includes(new URL(base).hostname) || process.env.AC_TEST_MUTATE !== '1') {
    throw new Error('Jalankan pada server demo lokal yang baru di-reset dengan AC_TEST_MUTATE=1.');
}

const password = 'DemoCare!2026';
const modulePath = '/modul/7';
const modulePdf = modulePath + '/pdf';
const inactiveModulePdf = '/modul/11/pdf';
const honorPath = '/honor/901';
const honorPdf = honorPath + '/bukti-pdf';
const maxSize = 5 * 1024 * 1024;
let checks = 0;

function pass(label) {
    console.log('PASS', label);
    checks++;
}

class Client {
    constructor() {
        this.cookie = '';
        this.csrf = '';
    }

    async request(path, { method = 'GET', body, json } = {}) {
        const headers = {};
        if (this.cookie) headers.Cookie = this.cookie;
        if (path.startsWith('/api/')) headers.Accept = 'application/json';
        if (json !== undefined) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = this.csrf;
            body = JSON.stringify(json);
        }
        const response = await fetch(base + path, { method, headers, body, redirect: 'manual' });
        const cookie = response.headers.get('set-cookie');
        if (cookie) this.cookie = cookie.split(';')[0];
        const type = response.headers.get('content-type') || '';
        let result;
        if (type.includes('application/pdf')) result = Buffer.from(await response.arrayBuffer());
        else if (type.includes('application/json')) result = await response.json();
        else result = await response.text();
        return { status: response.status, headers: response.headers, body: result };
    }

    async login(account) {
        const page = await this.request('/masuk');
        assert.equal(page.status, 200, 'Formulir masuk tersedia');
        const token = page.body.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
        assert.ok(token, 'Token CSRF login');
        const form = new URLSearchParams({ _csrf: token, email: account + '@academiccare.test', password });
        const login = await this.request('/masuk', { method: 'POST', body: form });
        assert.equal(login.status, 303, 'Login ' + account);
        assert.ok(login.headers.get('location')?.endsWith('/dashboard'));
        const home = await this.request('/beranda');
        this.csrf = home.body.match(/name="csrf-token" content="([a-f0-9]+)"/)?.[1];
        assert.ok(this.csrf, 'Token CSRF sesi');
        return this;
    }

    upload(path, bytes, { name = 'academic-care.pdf', contentType = 'application/pdf', csrf = true } = {}) {
        const form = new FormData();
        if (csrf) form.append('_csrf', this.csrf);
        form.append('pdf', new Blob([bytes], { type: contentType }), name);
        return this.request(path, { method: 'POST', body: form });
    }

    submit(path, values = {}) {
        return this.request(path, { method: 'POST', body: new URLSearchParams({ ...values, _csrf: this.csrf }) });
    }
}

// A single-page PDF with real objects and byte-accurate cross references. Padding
// is normal whitespace inside the page content stream and exercises only file size.
function pdf(label, padding = 0) {
    const stream = 'BT /F1 14 Tf 10 110 Td (' + label + ') Tj ET\n' + ' '.repeat(padding);
    const objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 140] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        '<< /Length ' + Buffer.byteLength(stream) + ' >>\nstream\n' + stream + '\nendstream',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    let body = '%PDF-1.4\n';
    const offsets = ['0000000000 65535 f \n'];
    for (const [index, object] of objects.entries()) {
        offsets.push(String(Buffer.byteLength(body)).padStart(10, '0') + ' 00000 n \n');
        body += (index + 1) + ' 0 obj\n' + object + '\nendobj\n';
    }
    const xref = Buffer.byteLength(body);
    const table = 'xref\n0 ' + offsets.length + '\n' + offsets.join('');
    const trailer = 'trailer\n<< /Size ' + offsets.length + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF\n';
    return Buffer.from(body + table + trailer, 'utf8');
}

function pdfOfSize(length) {
    const label = 'Size boundary';
    let padding = length - pdf(label).length;
    for (let attempt = 0; attempt < 5; attempt++) {
        const bytes = pdf(label, padding);
        if (bytes.length === length) return bytes;
        padding += length - bytes.length;
    }
    throw new Error('Fixture PDF tidak mencapai ukuran yang diminta.');
}

async function status(request, expected, label) {
    const result = await request;
    const detail = typeof result.body === 'string' ? result.body.match(/<title>([^<]+)</)?.[1] : '';
    assert.equal(result.status, expected, label + (detail ? ' (' + detail + ')' : ''));
    return result;
}

function redirect(result, path) {
    assert.ok(result.headers.get('location')?.endsWith(path), 'Redirect menuju ' + path);
}

async function download(client, path, file, label) {
    const result = await status(client.request(path), 200, label);
    assert.match(result.headers.get('content-type') || '', /^application\/pdf(?:;|$)/i, label);
    assert.match(result.headers.get('content-disposition') || '', /^(?:inline|attachment)\b/i, label);
    assert.deepEqual(result.body, file, label + ' mengembalikan byte asli');
    pass(label);
}

async function uploadSuccess(client, path, detail, file, label) {
    redirect(await status(client.upload(path, file), 303, label), detail);
    await status(client.request(detail), 200, 'Halaman detail setelah unggah');
}

async function uploadRejected(client, path, detail, file, label, options = {}) {
    redirect(await status(client.upload(path, file, options), 303, label), detail);
    const page = await status(client.request(detail), 200, 'Halaman detail setelah penolakan');
    assert.match(page.body, /role="alert"/i, label + ' menampilkan pesan validasi');
    pass(label);
}

const guest = new Client();
const help = await status(guest.request('/bantuan'), 200, 'Bantuan publik dapat dibuka');
const helpHeading = help.body.match(/<h1\b[^>]*>([\s\S]*?)<\/h1>/i)?.[1] ?? '';
assert.ok(helpHeading.replace(/<[^>]+>/g, '').trim(), 'Halaman Bantuan memiliki judul yang dapat dibaca');
pass('Bantuan publik memiliki judul dan dapat dibuka tanpa login');

const [student, mentor, ops, finance] = await Promise.all(
    ['rani', 'nara', 'operasional', 'keuangan'].map(account => new Client().login(account)),
);
for (const [client, role] of [[student, 'Mahasiswa'], [mentor, 'Mentor'], [ops, 'Operasional'], [finance, 'Keuangan']]) {
    const dashboard = await status(client.request('/dashboard'), 200, 'Dasbor ' + role);
    const sidebar = dashboard.body.match(/<aside\b[^>]*>[\s\S]*?<\/aside>/i)?.[0] ?? '';
    assert.match(sidebar, /href="[^"]*\/bantuan"/i, 'Tautan bantuan pada sidebar ' + role);
    pass('Sidebar ' + role + ' menyediakan tautan Bantuan');
}
for (const [client, path] of [[guest, '/masuk'], [student, '/pengajuan/buat'], [ops, '/pengajuan/101'],
    [mentor, '/sesi/501'], [ops, modulePath], [finance, honorPath]]) {
    const page = await status(client.request(path), 200, 'Halaman ' + path);
    const anchors = [...page.body.matchAll(/href="[^"]*\/bantuan#([a-z0-9-]+)"/gi)].map(match => match[1]);
    assert.ok(anchors.length > 0 && anchors.every(anchor => help.body.includes('id="' + anchor + '"')),
        'Tautan bantuan dari ' + path + ' menuju topik yang ada');
}
pass('Tautan bantuan pada login, pengajuan, jadwal, sesi, modul, dan honor menuju topik yang ada');

const first = pdf('Academic Care module');
const next = pdf('Academic Care replacement');
redirect(await status(guest.request(modulePdf), 302, 'Unduhan modul meminta login'), '/masuk');
await status(student.request(modulePdf), 404, 'Modul aktif tanpa PDF mengembalikan 404');
await status(ops.request('/modul/0/pdf'), 422, 'ID modul nol mengembalikan 422');
await status(ops.request('/modul/4294967295/pdf'), 404, 'ID modul yang tidak ada mengembalikan 404');
pass('Unduhan modul meminta login dan memvalidasi ID serta keberadaan PDF');

await status(student.upload(modulePdf, first), 403, 'Mahasiswa tidak dapat mengunggah PDF modul');
await status(mentor.upload(modulePdf, first), 403, 'Mentor tidak dapat mengunggah PDF modul');
await status(finance.upload(modulePdf, first), 403, 'Keuangan tidak dapat mengunggah PDF modul');
await status(ops.upload(modulePdf, first, { csrf: false }), 403, 'Upload modul tanpa CSRF ditolak');
await status(student.request(modulePdf), 404, 'Penolakan unggahan tidak menghasilkan PDF');
pass('Unggah PDF modul khusus Operasional dan memerlukan CSRF');

await uploadRejected(ops, modulePdf, modulePath, 'Ini teks biasa.', 'Validasi menolak teks biasa yang memakai ekstensi PDF');
await uploadSuccess(ops, modulePdf, modulePath, first, 'Operasional mengunggah PDF modul');
await download(student, modulePdf, first, 'Mahasiswa dapat mengunduh PDF aktif');
await download(mentor, modulePdf, first, 'Mentor dapat mengunduh PDF aktif');
await download(ops, modulePdf, first, 'Operasional dapat mengunduh PDF aktif');
await status(finance.request(modulePdf), 403, 'Keuangan tidak dapat mengunduh PDF modul aktif');
const catalog = await status(student.request('/katalog-modul'), 200, 'Katalog tetap berfungsi');
assert.match(catalog.body, /href="[^"]*\/modul\/7\/pdf"/i);
const mentorCatalog = await status(mentor.request('/katalog-modul'), 200, 'Katalog Mentor dapat dibuka');
assert.match(mentorCatalog.body, /href="[^"]*\/modul\/7\/pdf"/i);
pass('Katalog Mahasiswa dan Mentor menautkan PDF modul aktif, dan unduhan menolak Keuangan');

await uploadSuccess(ops, modulePdf, modulePath, next, 'Penggantian PDF modul');
await download(student, modulePdf, next, 'Unduhan menampilkan byte file pengganti');
const limit = pdfOfSize(maxSize);
await uploadSuccess(ops, modulePdf, modulePath, limit, 'PDF tepat 5 MiB diterima');
await download(ops, modulePdf, limit, 'PDF tepat 5 MiB tersimpan tanpa perubahan');
await uploadRejected(ops, modulePdf, modulePath, pdfOfSize(maxSize + 1), 'Validasi menolak PDF yang melampaui 5 MiB');
await download(ops, modulePdf, limit, 'PDF lama dipertahankan setelah penggantian ditolak');

await uploadSuccess(ops, inactiveModulePdf, '/modul/11', first, 'Operasional mengunggah PDF modul nonaktif');
await download(ops, inactiveModulePdf, first, 'Operasional dapat mengunduh PDF modul nonaktif');
await status(student.request(inactiveModulePdf), 404, 'PDF modul nonaktif tidak tersedia bagi Mahasiswa');
await status(mentor.request(inactiveModulePdf), 404, 'PDF modul nonaktif tidak tersedia bagi Mentor');
pass('Modul nonaktif tidak bisa diunduh oleh Mahasiswa dan Mentor');

redirect(await status(guest.request(honorPdf), 302, 'Unduhan bukti honor meminta login'), '/masuk');
await status(finance.request(honorPdf), 404, 'Bukti yang belum ada mengembalikan 404');
await status(finance.request('/honor/0/bukti-pdf'), 422, 'ID honor nol mengembalikan 422');
await status(finance.request('/honor/4294967295/bukti-pdf'), 404, 'ID honor yang tidak ada mengembalikan 404');
for (const role of [student, mentor, ops]) {
    await status(role.request(honorPdf), 403, 'Peran selain Keuangan tidak dapat mengunduh bukti');
    await status(role.upload(honorPdf, first), 403, 'Peran selain Keuangan tidak dapat mengunggah bukti');
}
await status(finance.upload(honorPdf, first, { csrf: false }), 403, 'Bukti honor tanpa CSRF ditolak');
pass('Unggah dan unduh bukti honor khusus Keuangan, dengan validasi CSRF dan ID');

redirect(await status(finance.submit(honorPath + '/cairkan'), 303, 'Honor tanpa PDF dapat dicairkan'), honorPath);
const paid = await status(finance.request(honorPath), 200, 'Detail honor sesudah pencairan');
assert.doesNotMatch(paid.body, /action="[^"]*\/honor\/901\/cairkan"/i);
await status(finance.request(honorPdf), 404, 'Pencairan tanpa dokumen tidak membuat PDF');
pass('Pencairan berfungsi tanpa bukti PDF dan menutup aksi pencairan');
await uploadSuccess(finance, honorPdf, honorPath, first, 'Keuangan unggah setelah pencairan');
await download(finance, honorPdf, first, 'Bukti untuk honor DICAIRKAN dapat diunduh');
await uploadRejected(finance, honorPdf, honorPath, 'Bukan PDF.', 'Bukti honor menolak teks biasa');
await download(finance, honorPdf, first, 'Bukti PDF lama bertahan saat penggantian invalid');
await uploadSuccess(finance, honorPdf, honorPath, next, 'Keuangan mengganti bukti setelah pencairan');
await download(finance, honorPdf, next, 'Bukti honor pengganti tersimpan');

const closed = await status(ops.request('/api/sesi/503/status', {
    method: 'PATCH', json: { aksi: 'TUTUP_SESI', faktor_kesulitan: 1.25 },
}), 200, 'Penutupan sesi lama tetap berfungsi');
assert.equal(closed.body.data.honor.nominal_rupiah, 73438);
const pendingPath = '/honor/' + closed.body.data.honor.id;
const pendingPdf = pendingPath + '/bukti-pdf';
await uploadSuccess(finance, pendingPdf, pendingPath, first, 'Keuangan unggah sebelum pencairan');
await download(finance, pendingPdf, first, 'Bukti untuk honor BELUM_DICAIRKAN dapat diunduh');
const pending = await status(finance.request(pendingPath), 200, 'Detail honor sesudah unggah');
assert.ok(pending.body.includes(pendingPath + '/cairkan'), 'Unggah PDF tidak mencairkan honor');
redirect(await status(finance.submit(pendingPath + '/cairkan'), 303, 'Pencairan tetap tersedia setelah unggah'), pendingPath);
await download(finance, pendingPdf, first, 'Pencairan mempertahankan bukti yang sudah diunggah');

const create = await status(student.request('/api/pengajuan', { method: 'POST', json: {
    jenis_layanan: 'PAKET_MODUL', topik: 'Regresi modul cetak', modul_id: 7, jumlah_modul: 2,
} }), 201, 'Mahasiswa tetap dapat meminta modul cetak');
const result = await status(ops.request('/api/pengajuan/' + create.body.data.id + '/status', {
    method: 'PATCH', json: { aksi: 'RESERVASI' },
}), 200, 'Reservasi cetak tetap berfungsi setelah unggah PDF');
assert.equal(result.body.data.status_reservasi, 'AKTIF');
pass('Unggah PDF tidak mengubah alur pengajuan dan reservasi modul cetak');

const newModule = await status(ops.submit('/modul', {
    kode: 'PDF-' + Date.now().toString(36), judul: 'Modul PDF untuk uji hapus', aktif: '1',
}), 303, 'Operasional menambah modul kosong');
const createdPath = newModule.headers.get('location')?.match(/\/modul\/\d+$/)?.[0];
assert.ok(createdPath, 'Create mengarahkan ke detail modul yang baru');
await uploadSuccess(ops, createdPath + '/pdf', createdPath, first, 'Unggah ke modul baru');
await download(ops, createdPath + '/pdf', first, 'Modul baru dapat menyajikan PDF');
redirect(await status(ops.submit(createdPath + '/hapus'), 303, 'Operasional tetap dapat menghapus modul kosong'), '/modul');
await status(ops.request(createdPath), 404, 'Modul yang dihapus tidak dapat dibuka');
await status(ops.request(createdPath + '/pdf'), 404, 'PDF modul yang dihapus tidak dapat diakses');
pass('Menghapus modul tanpa transaksi turut menutup akses unduh PDF');

console.log('Total: ' + checks + ' pemeriksaan lulus.');
