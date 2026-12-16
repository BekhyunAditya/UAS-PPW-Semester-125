import assert from 'node:assert/strict';
import { mkdir, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.AC_PLAYWRIGHT || 'playwright');
const base = (process.env.AC_BASE_URL || 'http://127.0.0.1:18080').replace(/\/+$/, '');
if (!['127.0.0.1', 'localhost'].includes(new URL(base).hostname) || process.env.AC_TEST_MUTATE !== '1') {
    throw new Error('Jalankan pada server demo lokal yang baru di-reset dengan AC_TEST_MUTATE=1.');
}
const evidence = process.env.AC_EVIDENCE || 'evidence/screenshots';
await mkdir(evidence, { recursive: true });
const browser = await chromium.launch({ executablePath: process.env.AC_BROWSER || undefined, headless: true });
const consoleIssues = [];
const seen = new Set();
let checks = 0;

function pass(label) {
    checks++;
    console.log('PASS', label);
}
async function pageWith(width = 1366, height = 900) {
    const page = await browser.newPage({ viewport: { width, height } });
    page.setDefaultTimeout(6000);
    page.on('pageerror', error => consoleIssues.push(String(error)));
    page.on('console', message => {
        if (message.type() === 'error' && !/403|404/.test(message.text())) consoleIssues.push(message.text());
    });
    page.on('response', response => {
        const path = new URL(response.url()).pathname;
        if (/\/(css|js|assets)\//.test(path) && !response.ok() && response.status() !== 304) {
            consoleIssues.push(path + ' ' + response.status());
        }
    });
    return page;
}
async function go(page, path, status = 200) {
    const response = await page.goto(base + path, { waitUntil: 'networkidle' });
    assert.equal(response?.status(), status, path + ' HTTP ' + response?.status());
    if (status === 200) seen.add(new URL(page.url()).pathname);
}
async function screenshot(page, name, fullPage = false) {
    await page.screenshot({ path: evidence + '/' + name + '.png', fullPage, animations: 'disabled' });
}
async function fits(page, label) {
    const width = await page.evaluate(() => ({ scroll: document.documentElement.scrollWidth, screen: innerWidth }));
    assert.ok(width.scroll <= width.screen + 1, label + ' melampaui viewport: ' + JSON.stringify(width));
    pass(label + ' muat dalam viewport');
}
async function submit(page, button, path, confirmation = false) {
    const target = page.getByRole('button', { name: button, exact: true });
    let trigger = target;
    if (confirmation) {
        await target.click();
        assert.ok(await page.getByRole('dialog').isVisible(), 'Dialog konfirmasi terbuka');
        trigger = page.getByRole('button', { name: 'Konfirmasi', exact: true });
    }
    const [response] = await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        trigger.click(),
    ]);
    assert.equal(response?.status(), 200, button + ' membuka halaman hasil');
    await page.waitForURL(path);
}
async function login(role, photo) {
    const page = await pageWith();
    await go(page, '/masuk');
    if (photo) await screenshot(page, '02-masuk');
    await page.locator('#email').fill(role + '@academiccare.test');
    await page.locator('#password').fill('DemoCare!2026');
    await submit(page, 'Masuk', '**/dashboard');
    assert.ok(await page.getByRole('heading', { level: 1 }).isVisible());
    pass('Login dari form ' + role);
    return page;
}
async function inspectLinks(page) {
    const links = await page.locator('a[href]').evaluateAll(elements => [...new Set(elements.map(element => element.href))]);
    for (const address of links) {
        const target = new URL(address);
        if (target.origin !== new URL(base).origin || target.hash || seen.has(target.pathname) || /\/keluar$/.test(target.pathname)) continue;
        const result = await page.request.get(address);
        assert.ok(result.ok(), 'Tautan ' + target.pathname + ' HTTP ' + result.status());
        seen.add(target.pathname);
    }
}
try {
    for (const width of [390, 768, 1366, 1920]) {
        const home = await pageWith(width, width === 390 ? 844 : 900);
        await go(home, '/beranda');
        await fits(home, 'Beranda ' + width + ' px');
        assert.ok(await home.getByRole('heading', { level: 1 }).isVisible());
        if (width === 390) await screenshot(home, '12-mobile-beranda', true);
        if (width === 768) await screenshot(home, '15-tablet-beranda');
        if (width === 1366) await screenshot(home, '01-beranda', true);
        if (width === 1920) await screenshot(home, '16-desktop-beranda');
        if (width === 1366) {
            await inspectLinks(home);
            await go(home, '/mentoring-hub');
            await inspectLinks(home);
            await go(home, '/katalog-modul');
            await inspectLinks(home);
            await go(home, '/alamat-tidak-ada', 404);
            assert.equal(await home.getByRole('heading', { level: 1 }).count(), 1);
            pass('Tautan publik, Mentoring Hub, katalog dan 404');
        }
        await home.close();
    }
    const [student, mentor, ops, finance] = await Promise.all([
        login('rani', true), login('nara'), login('operasional'), login('keuangan'),
    ]);
    for (const [page, label] of [
        [student, '03-dashboard-mahasiswa'], [mentor, '04-dashboard-mentor'],
        [ops, '05-dashboard-operasional'], [finance, '06-dashboard-keuangan'],
    ]) {
        await screenshot(page, label);
        await inspectLinks(page);
        await page.setViewportSize({ width: 390, height: 844 });
        await fits(page, label + ' 390 px');
        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        assert.equal(await page.getByRole('button', { name: 'Menu', exact: true }).getAttribute('aria-expanded'), 'true');
        if (page === student) await screenshot(page, '13-mobile-workspace');
        await page.setViewportSize({ width: 1366, height: 900 });
    }
    pass('Navigasi semua peran dan kontrol menu mobile');
    await go(student, '/katalog-modul');
    const packageLink = student.locator('a[href*="modul_id=7"]').first();
    await Promise.all([student.waitForURL(/\/pengajuan\/buat\?/), packageLink.click()]);
    assert.equal(await student.locator('#jenis_layanan').inputValue(), 'PAKET_MODUL');
    assert.equal(await student.locator('#modul_id').inputValue(), '7');
    pass('Pilihan layanan dan modul dari katalog terisi');
    await go(student, '/pengajuan/buat');
    assert.equal(await student.locator('[data-package-fields]').isVisible(), false);
    await student.locator('#jenis_layanan').selectOption('PAKET_MODUL');
    assert.equal(await student.locator('[data-package-fields]').isVisible(), true);
    await screenshot(student, '07-form-pengajuan');
    await student.locator('#topik').fill('Paket catatan belajar · QA browser');
    await student.locator('#modul_id').selectOption('7');
    await student.locator('#jumlah_modul').fill('2');
    await submit(student, 'Kirim pengajuan', /\/pengajuan\/\d+$/);
    const packagePath = new URL(student.url()).pathname.slice(new URL(base).pathname.replace(/\/$/, '').length);
    assert.match(await student.locator('main').innerText(), /Paket catatan belajar/);
    await go(ops, packagePath);
    await submit(ops, 'Reservasi modul', new RegExp(packagePath + '$'), true);
    await ops.locator('#konfirmasi_serah').check();
    await submit(ops, 'Konfirmasi penyerahan', new RegExp(packagePath + '$'), true);
    assert.match(await ops.locator('main').innerText(), /diserahkan/i);
    await go(student, packagePath);
    await screenshot(student, '09-riwayat-status');
    pass('T1 → T4 → T5: form paket, reservasi, serah dan riwayat');

    await go(ops, '/pengajuan/101');
    await screenshot(ops, '08-penjadwalan');
    await ops.locator('#mentor_id').selectOption('31');
    await ops.locator('#jadwal_mulai').fill(new Date(Date.now() + 8 * 86400000 + 7 * 3600000).toISOString().slice(0, 16));
    await submit(ops, 'Jadwalkan sesi', '**/pengajuan/101');
    assert.match(await ops.locator('main').innerText(), /Terjadwal/i);
    pass('T3 form penjadwalan WIB');
    await go(mentor, '/sesi/501');
    await mentor.locator('#durasi_aktual_menit').fill('47');
    await mentor.locator('#catatan_sesi').fill('Merekap langkah normalisasi dan soal latihan.');
    await submit(mentor, 'Catat terlaksana', '**/sesi/501');
    assert.match(await mentor.locator('main').innerText(), /Terlaksana/i);
    await go(ops, '/sesi/501');
    await ops.locator('#faktor_kesulitan').selectOption('1.25');
    await submit(ops, 'Tutup sesi', '**/sesi/501', true);
    assert.match(await ops.locator('main').innerText(), /Selesai/i);
    pass('T9 → T10: catat mentor dan verifikasi operasional');
    await go(finance, '/honor/901');
    await screenshot(finance, '11-honor-mentor');
    assert.match(await finance.locator('main').innerText(), /73\.438/);
    await submit(finance, 'Tandai dicairkan', '**/honor/901', true);
    assert.equal(await finance.getByRole('button', { name: 'Tandai dicairkan', exact: true }).count(), 0);
    assert.match(await finance.locator('main').innerText(), /Dicairkan/i);
    await go(finance, '/modul', 403);
    pass('T11: honor simulasi dan larangan akses operasional');

    await go(ops, '/modul/7');
    await screenshot(ops, '10-modul-stok', true);
    await ops.locator('#jumlah').fill('4');
    await submit(ops, 'Catat stok masuk', '**/modul/7');
    assert.match(await ops.locator('main').innerText(), /Penerimaan stok dicatat/);
    await go(ops, '/modul');
    const next = 'UJI-' + Date.now().toString().slice(-8);
    await ops.locator('form[action$="/modul"] [name=kode]').fill(next);
    await ops.locator('form[action$="/modul"] [name=judul]').fill('Modul pengujian antarmuka');
    await submit(ops, 'Simpan modul', /\/modul\/\d+$/);
    const moduleAddress = ops.url();
    await ops.locator('form[action$="/ubah"] [name=judul]').fill('Modul pengujian disunting');
    await submit(ops, 'Simpan perubahan', moduleAddress);
    assert.match(await ops.getByRole('heading', { level: 1 }).innerText(), /disunting/);
    await submit(ops, 'Hapus modul', /\/modul$/, true);
    pass('CRUD modul dan stok masuk melalui form');
    await go(student, '/api/pengajuan/' + packagePath.split('/').at(-1));
    await screenshot(student, '14-respons-api');
    assert.match(await student.locator('body').innerText(), /SERAHKAN/);
    assert.deepEqual(consoleIssues, []);
    pass('Tidak ada error JavaScript atau aset gagal dimuat');
} finally {
    await browser.close();
    await writeFile(evidence + '/console-browser.json', JSON.stringify({ consoleIssues, pagesAndLinks: [...seen], checks }, null, 2));
    console.log('Jumlah pemeriksaan browser:', checks);
}
