/**
 * profil.js — halaman Profil: menampilkan dan menyimpan nama + nomor HP lewat /api/profil.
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

    function tampil(teks, sukses) {
        pesan.textContent = teks;
        pesan.className = 'ms-3 ' + (sukses ? 'text-success' : 'text-danger');
        pesan.style.display = 'inline';
        clearTimeout(timer);
        if (sukses) { timer = setTimeout(function () { pesan.style.display = 'none'; }, 2500); }
    }

    function isi(data) {
        document.getElementById('profileName').value = data.nama || '';
        document.getElementById('profileHp').value = data.no_hp || '';
        document.getElementById('profileEmail').textContent = data.email || '';
        document.getElementById('sidebarNama').textContent = data.nama || '';
        var sandi = document.getElementById('infoMasuk');
        if (sandi) {
            sandi.textContent = data.terhubung_google
                ? (data.punya_password ? 'Terhubung dengan Google dan password' : 'Masuk dengan Google')
                : 'Email dan password';
        }
    }

    fetch(BASE + '/api/profil', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
        .then(function (r) {
            if (!r.ok || !r.b.data) { tampil((r.b && r.b.message) || 'Gagal memuat profil.', false); return; }
            isi(r.b.data);
        })
        .catch(function () { tampil('Tidak dapat terhubung ke server.', false); });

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
                if (r.ok) { isi(r.b.data); tampil('Tersimpan!', true); return; }
                var e = r.b.errors || {};
                tampil(e.nama || e.no_hp || r.b.message || 'Gagal menyimpan.', false);
            })
            .catch(function () { tombol.disabled = false; tampil('Tidak dapat terhubung ke server.', false); });
    });
})();
