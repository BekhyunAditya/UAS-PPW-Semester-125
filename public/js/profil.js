/**
 * profil.js — halaman Profil:
 *   - Tab switching: Profil, Alamat, Ganti Password, Riwayat
 *   - Profil: GET & POST /api/profil
 *   - Alamat: POST /api/profil/alamat
 *   - Password: POST /api/profil/password
 *   - Riwayat: GET /api/riwayat (render dinamis, tidak hardcoded)
 */
(function () {
    'use strict';
    var metaBase = document.querySelector('meta[name="base-url"]');
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');
    var CSRF = metaCsrf ? metaCsrf.getAttribute('content') || '' : '';

    var form = document.getElementById('profileForm');
    var pesan = document.getElementById('saveMsg');
    var tombol = form.querySelector('button[type="submit"]');
    var timer = null;

    function tampilKe(el, teks, sukses) {
        if (!el) return;
        el.textContent = teks;
        el.className = 'ms-3 ' + (sukses ? 'text-success' : 'text-danger');
        el.style.display = 'inline';
        clearTimeout(timer);
        if (sukses) { timer = setTimeout(function () { el.style.display = 'none'; }, 2500); }
    }

    function isi(data) {
        document.getElementById('profileName').value = data.nama || '';
        document.getElementById('profileHp').value = data.no_hp || '';
        document.getElementById('profileEmail').textContent = data.email || '';
        document.getElementById('sidebarNama').textContent = data.nama || '';
        var alamatEl = document.getElementById('alamatInput');
        if (alamatEl && data.alamat) { alamatEl.value = data.alamat; }
        var sandi = document.getElementById('infoMasuk');
        if (sandi) {
            sandi.textContent = data.terhubung_google
                ? (data.punya_password ? 'Terhubung dengan Google dan password' : 'Masuk dengan Google')
                : 'Email dan password';
        }
    }

    // 1. Tab Switching (Profil, Alamat, Ganti Password, Riwayat)
    var tabLinks = document.querySelectorAll('[data-tab]');
    var panels = document.querySelectorAll('.profile-panel');
    var riwayatLoaded = false;

    function switchTab(tabName) {
        tabLinks.forEach(function (link) {
            link.classList.toggle('active', link.getAttribute('data-tab') === tabName);
        });
        panels.forEach(function (panel) {
            panel.classList.toggle('d-none', panel.id !== 'panel-' + tabName);
        });
        if (tabName === 'riwayat' && !riwayatLoaded) {
            loadRiwayat();
        }
    }

    tabLinks.forEach(function (link) {
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            var tab = link.getAttribute('data-tab');
            if (tab) {
                window.location.hash = tab;
                switchTab(tab);
            }
        });
    });

    if (window.location.hash) {
        var initialTab = window.location.hash.replace('#', '');
        if (document.getElementById('panel-' + initialTab)) {
            switchTab(initialTab);
        }
    }

    // 2. Load Profil
    fetch(BASE + '/api/profil', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
        .then(function (r) {
            if (!r.ok || !r.b.data) { tampilKe(pesan, (r.b && r.b.message) || 'Gagal memuat profil.', false); return; }
            isi(r.b.data);
        })
        .catch(function () { tampilKe(pesan, 'Tidak dapat terhubung ke server.', false); });

    // 3. Simpan Profil
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        tombol.disabled = true;
        fetch(BASE + '/api/profil', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
            credentials: 'same-origin',
            body: JSON.stringify({
                nama: document.getElementById('profileName').value.trim(),
                no_hp: document.getElementById('profileHp').value.trim()
            })
        })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
            .then(function (r) {
                tombol.disabled = false;
                if (r.ok) { isi(r.b.data); tampilKe(pesan, 'Tersimpan!', true); return; }
                var e = r.b.errors || {};
                tampilKe(pesan, e.nama || e.no_hp || r.b.message || 'Gagal menyimpan.', false);
            })
            .catch(function () { tombol.disabled = false; tampilKe(pesan, 'Tidak dapat terhubung ke server.', false); });
    });

    // 4. Simpan Alamat (/api/profil/alamat)
    var alamatForm = document.getElementById('alamatForm');
    var alamatMsg = document.getElementById('alamatMsg');
    if (alamatForm) {
        alamatForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var btn = alamatForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            fetch(BASE + '/api/profil/alamat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
                credentials: 'same-origin',
                body: JSON.stringify({
                    alamat: document.getElementById('alamatInput').value.trim()
                })
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (r) {
                    btn.disabled = false;
                    if (r.ok) { tampilKe(alamatMsg, 'Alamat tersimpan!', true); return; }
                    tampilKe(alamatMsg, (r.b && r.b.message) || 'Gagal menyimpan alamat.', false);
                })
                .catch(function () { btn.disabled = false; tampilKe(alamatMsg, 'Tidak dapat terhubung ke server.', false); });
        });
    }

    // 5. Ganti Password (/api/profil/password)
    var passwordForm = document.getElementById('passwordForm');
    var passwordMsg = document.getElementById('passwordMsg');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var oldP = document.getElementById('oldPassword').value;
            var newP = document.getElementById('newPassword').value;
            var confP = document.getElementById('confirmPassword').value;

            if (newP !== confP) {
                tampilKe(passwordMsg, 'Konfirmasi password tidak cocok.', false);
                return;
            }

            var btn = passwordForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            fetch(BASE + '/api/profil/password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
                credentials: 'same-origin',
                body: JSON.stringify({
                    password_lama: oldP,
                    password_baru: newP
                })
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (r) {
                    btn.disabled = false;
                    if (r.ok) { passwordForm.reset(); tampilKe(passwordMsg, 'Password berhasil diubah!', true); return; }
                    tampilKe(passwordMsg, (r.b && r.b.message) || 'Gagal mengubah password.', false);
                })
                .catch(function () { btn.disabled = false; tampilKe(passwordMsg, 'Tidak dapat terhubung ke server.', false); });
        });
    }

    // 6. Load & Render Riwayat (/api/riwayat)
    function formatRupiah(angka) {
        var num = Number(angka) || 0;
        return 'Rp. ' + num.toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function labelStatus(status) {
        var map = {
            menunggu_pembayaran: 'Menunggu Pembayaran',
            dibayar: 'Pembayaran Terkonfirmasi',
            ditugaskan: 'Ditugaskan',
            dikerjakan: 'Dikerjakan',
            selesai: 'Selesai',
            dibatalkan: 'Dibatalkan'
        };
        return map[status] || status || '-';
    }

    function renderRiwayat(items) {
        var list = document.getElementById('riwayatList');
        if (!list) return;

        if (!items || !items.length) {
            list.innerHTML = '<div class="text-muted" style="font-size: 13px;">Belum ada riwayat pemesanan.</div>';
            return;
        }

        list.innerHTML = items.map(function (item) {
            var jadwal = item.tanggal ? escapeHtml(item.tanggal) : '-';
            if (item.jam_mulai) {
                jadwal += ' (' + escapeHtml(String(item.jam_mulai).slice(0, 5)) + ')';
            }
            var belumBayar = item.status === 'menunggu_pembayaran';
            var badgeClass = belumBayar ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis';
            var isiKartu =
                '<div style="min-width: 170px; font-size: 13px; line-height: 1.6; border-right: 1px solid #cbd5e1; padding-right: 16px;">' +
                  (item.kode ? '<div style="font-size: 12px; color: #64748b;">' + escapeHtml(item.kode) + '</div>' : '') +
                  '<div>Tipe Lokasi <strong>' + escapeHtml(item.tipe_lokasi || '-') + '</strong></div>' +
                  '<div>Ukuran <strong>' + escapeHtml(item.ukuran || '-') + '</strong></div>' +
                  '<div>Tingkat Kotor <strong>' + escapeHtml(item.tingkat_kotor || '-') + '</strong></div>' +
                '</div>' +
                '<div style="min-width: 130px; font-size: 14px; font-weight: 700; border-right: 1px solid #cbd5e1; padding-right: 16px; text-align: center;">' +
                  '<div>' + formatRupiah(item.total_harga || item.harga) + '</div>' +
                  '<div class="mt-1"><span class="badge ' + badgeClass + ' fw-semibold" style="font-size: 11px;">' + escapeHtml(labelStatus(item.status)) + '</span></div>' +
                  (belumBayar ? '<div class="mt-1" style="font-size: 11px; font-weight: 600; color: #2563eb;">Klik untuk bayar QRIS &rarr;</div>' : '') +
                '</div>' +
                '<div style="font-size: 13px; color: #334155; flex: 1; min-width: 180px;">' +
                  '<div style="font-size: 12px; color: #64748b; margin-bottom: 4px;">Jadwal: ' + jadwal + '</div>' +
                  escapeHtml(item.alamat || '-') +
                '</div>';

            if (belumBayar && item.id) {
                var href = BASE + '/booking/konfirmasi?pesanan=' + encodeURIComponent(item.id);
                return '<a href="' + escapeHtml(href) + '" class="d-flex flex-wrap align-items-center bg-white rounded-3 p-3 shadow-sm border border-warning text-decoration-none text-reset" style="gap: 16px; cursor: pointer;">' + isiKartu + '</a>';
            }
            return '<div class="d-flex flex-wrap align-items-center bg-white rounded-3 p-3 shadow-sm border" style="gap: 16px;">' + isiKartu + '</div>';
        }).join('');
    }

    function loadRiwayat() {
        var list = document.getElementById('riwayatList');
        if (!list) return;
        riwayatLoaded = true;
        fetch(BASE + '/api/riwayat', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
            .then(function (r) {
                if (!r.ok) { list.innerHTML = '<div class="text-danger" style="font-size: 13px;">Gagal memuat riwayat.</div>'; return; }
                renderRiwayat(r.b.data || []);
            })
            .catch(function () {
                list.innerHTML = '<div class="text-danger" style="font-size: 13px;">Tidak dapat terhubung ke server.</div>';
            });
    }
})();
