/**
 * profil.js — halaman Profil:
 *   - Tab switching: Profil, Alamat, Ganti Password, Riwayat
 *   - Profil: GET & POST /api/profil
 *   - Foto Profil: POST /api/profil/foto
 *   - Alamat: POST /api/profil/alamat
 *   - Password: POST /api/profil/password
 *   - Riwayat: GET /api/riwayat, GET /api/pesanan/{id} (modal detail & timeline), POST /api/pesanan/{id}/batal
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
        var baseCls = el.id === 'fotoMsg' ? 'mt-2 text-center ' : 'ms-3 ';
        el.className = baseCls + (sukses ? 'text-success' : 'text-danger');
        el.style.display = el.id === 'fotoMsg' ? 'block' : 'inline';
        clearTimeout(timer);
        if (sukses) { timer = setTimeout(function () { el.style.display = 'none'; }, 2500); }
    }

    function urlFoto(fotoPath) {
        if (!fotoPath) return BASE + '/img/default-avatar.svg';
        if (String(fotoPath).indexOf('http') === 0) return fotoPath;
        return BASE + fotoPath;
    }

    function perbaruiAvatar(fotoPath) {
        var src = urlFoto(fotoPath);
        ['navAvatar', 'sidebarAvatar', 'profileLargeAvatar'].forEach(function (id) {
            var img = document.getElementById(id);
            if (img) img.src = src;
        });
    }

    function isi(data) {
        document.getElementById('profileName').value = data.nama || '';
        document.getElementById('profileHp').value = data.no_hp || '';
        document.getElementById('profileEmail').textContent = data.email || '';
        document.getElementById('sidebarNama').textContent = data.nama || '';
        perbaruiAvatar(data.foto_profil || null);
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

    // 2b. Upload Foto Profil
    var btnGantiFoto = document.getElementById('btnGantiFoto');
    var inputFotoProfil = document.getElementById('inputFotoProfil');
    var fotoMsg = document.getElementById('fotoMsg');
    if (btnGantiFoto && inputFotoProfil) {
        btnGantiFoto.addEventListener('click', function () {
            inputFotoProfil.click();
        });
        inputFotoProfil.addEventListener('change', function () {
            var file = inputFotoProfil.files && inputFotoProfil.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                tampilKe(fotoMsg, 'Ukuran foto maksimal 2 MB.', false);
                inputFotoProfil.value = '';
                return;
            }
            var fd = new FormData();
            fd.append('foto', file);
            btnGantiFoto.disabled = true;
            btnGantiFoto.textContent = 'Mengunggah...';
            fetch(BASE + '/api/profil/foto', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
                credentials: 'same-origin',
                body: fd
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (r) {
                    btnGantiFoto.disabled = false;
                    btnGantiFoto.textContent = 'Ganti Foto';
                    inputFotoProfil.value = '';
                    if (r.ok && r.b.data) {
                        isi(r.b.data);
                        tampilKe(fotoMsg, 'Foto profil diperbarui!', true);
                        return;
                    }
                    tampilKe(fotoMsg, (r.b && r.b.message) || 'Gagal mengunggah foto.', false);
                })
                .catch(function () {
                    btnGantiFoto.disabled = false;
                    btnGantiFoto.textContent = 'Ganti Foto';
                    inputFotoProfil.value = '';
                    tampilKe(fotoMsg, 'Tidak dapat terhubung ke server.', false);
                });
        });
    }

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

    function kelasBadgeStatus(status) {
        if (status === 'menunggu_pembayaran') return 'bg-warning-subtle text-warning-emphasis';
        if (status === 'dibatalkan') return 'bg-danger-subtle text-danger-emphasis';
        if (status === 'selesai') return 'bg-success-subtle text-success-emphasis';
        return 'bg-info-subtle text-info-emphasis';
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
            var bisaBatal = item.status === 'menunggu_pembayaran' || item.status === 'dibayar';
            var sudahSelesai = item.status === 'selesai';
            var badgeClass = kelasBadgeStatus(item.status);
            var borderClass = belumBayar ? 'border-warning' : '';

            var aksiHtml = '<div class="d-flex flex-wrap gap-2 mt-2">';
            aksiHtml += '<button type="button" class="btn btn-sm btn-outline-secondary" data-detail-id="' + escapeHtml(item.id) + '">Detail Status</button>';
            if (belumBayar && item.id) {
                var hrefBayar = BASE + '/booking/konfirmasi?pesanan=' + encodeURIComponent(item.id);
                aksiHtml += '<a href="' + escapeHtml(hrefBayar) + '" class="btn btn-sm btn-primary">Bayar QRIS</a>';
            }
            if (bisaBatal && item.id) {
                aksiHtml += '<button type="button" class="btn btn-sm btn-outline-danger" data-batal-id="' + escapeHtml(item.id) + '" data-kode="' + escapeHtml(item.kode || '') + '">Batalkan</button>';
            }
            if (sudahSelesai && item.id) {
                var hrefUlasan = BASE + '/testimoni?pesanan=' + encodeURIComponent(item.id);
                aksiHtml += '<a href="' + escapeHtml(hrefUlasan) + '" class="btn btn-sm btn-success">Beri Ulasan</a>';
            }
            aksiHtml += '</div>';

            return (
                '<div class="d-flex flex-wrap align-items-center bg-white rounded-3 p-3 shadow-sm border ' + borderClass + '" style="gap: 16px;">' +
                  '<div style="min-width: 170px; font-size: 13px; line-height: 1.6; border-right: 1px solid #cbd5e1; padding-right: 16px;">' +
                    (item.kode ? '<div style="font-size: 12px; color: #64748b;">' + escapeHtml(item.kode) + '</div>' : '') +
                    '<div>Tipe Lokasi <strong>' + escapeHtml(item.tipe_lokasi || '-') + '</strong></div>' +
                    '<div>Ukuran <strong>' + escapeHtml(item.ukuran || '-') + '</strong></div>' +
                    '<div>Tingkat Kotor <strong>' + escapeHtml(item.tingkat_kotor || '-') + '</strong></div>' +
                  '</div>' +
                  '<div style="min-width: 140px; font-size: 14px; font-weight: 700; border-right: 1px solid #cbd5e1; padding-right: 16px; text-align: center;">' +
                    '<div>' + formatRupiah(item.total_harga || item.harga) + '</div>' +
                    '<div class="mt-1"><span class="badge ' + badgeClass + ' fw-semibold" style="font-size: 11px;">' + escapeHtml(labelStatus(item.status)) + '</span></div>' +
                  '</div>' +
                  '<div style="font-size: 13px; color: #334155; flex: 1; min-width: 200px;">' +
                    '<div style="font-size: 12px; color: #64748b; margin-bottom: 4px;">Jadwal: ' + jadwal + '</div>' +
                    '<div>' + escapeHtml(item.alamat || '-') + '</div>' +
                    aksiHtml +
                  '</div>' +
                '</div>'
            );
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

    // 7. Modal Detail & Linimasa Status + Pembatalan Pesanan
    var modalDetail = document.getElementById('modalDetailPesanan');
    var modalKode = document.getElementById('modalDetailKode');
    var modalIsi = document.getElementById('modalDetailIsi');
    var btnTutupModal = document.getElementById('btnTutupModalDetail');

    function tutupModalDetail() {
        if (modalDetail) modalDetail.classList.add('d-none');
    }

    if (btnTutupModal) {
        btnTutupModal.addEventListener('click', tutupModalDetail);
    }
    if (modalDetail) {
        modalDetail.addEventListener('click', function (ev) {
            if (ev.target === modalDetail) tutupModalDetail();
        });
    }
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && modalDetail && !modalDetail.classList.contains('d-none')) {
            tutupModalDetail();
        }
    });

    function bukaDetailPesanan(id) {
        if (!modalDetail || !modalIsi) return;
        modalKode.textContent = 'Memuat...';
        modalIsi.innerHTML = '<div class="text-muted">Mengambil detail dan linimasa status...</div>';
        modalDetail.classList.remove('d-none');

        fetch(BASE + '/api/pesanan/' + encodeURIComponent(id), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
            .then(function (res) {
                if (!res.ok || !res.b.data) {
                    modalKode.textContent = '-';
                    modalIsi.innerHTML = '<div class="text-danger">' + escapeHtml((res.b && res.b.message) || 'Gagal memuat detail pesanan.') + '</div>';
                    return;
                }
                var d = res.b.data;
                modalKode.textContent = (d.kode || '-') + ' • ' + labelStatus(d.status);

                var jadwal = (d.tanggal || '-') + (d.jam_mulai ? ' (' + String(d.jam_mulai).slice(0, 5) + (d.jam_selesai_estimasi ? ' - ' + String(d.jam_selesai_estimasi).slice(0, 5) : '') + ')' : '');
                var html =
                    '<div class="mb-3 p-3 rounded-2 bg-light border">' +
                      '<div><strong>Layanan:</strong> ' + escapeHtml(d.layanan_nama || d.jenis_tempat || '-') + '</div>' +
                      '<div><strong>Tingkat Kotor:</strong> ' + escapeHtml(d.tingkat_kotor_nama || '-') + '</div>' +
                      '<div><strong>Jadwal:</strong> ' + escapeHtml(jadwal) + '</div>' +
                      '<div><strong>Total:</strong> ' + escapeHtml(formatRupiah(d.total_harga)) + '</div>' +
                      '<div><strong>Alamat:</strong> ' + escapeHtml(d.alamat || '-') + '</div>' +
                    '</div>' +
                    '<div style="font-weight:700;color:#0f172a;margin-bottom:10px;">Linimasa Status</div>';

                var riwayat = Array.isArray(d.riwayat) ? d.riwayat : [];
                if (!riwayat.length) {
                    html += '<div class="text-muted">Belum ada catatan perubahan status.</div>';
                } else {
                    html += '<div class="d-flex flex-column gap-2">';
                    riwayat.forEach(function (rw) {
                        html +=
                            '<div class="p-2 border-start border-3 border-primary bg-light rounded-end">' +
                              '<div class="d-flex justify-content-between align-items-center">' +
                                '<strong style="color:#0f172a;">' + escapeHtml(labelStatus(rw.status_baru)) + '</strong>' +
                                '<span style="font-size:11px;color:#64748b;">' + escapeHtml(rw.created_at || '') + '</span>' +
                              '</div>' +
                              (rw.catatan ? '<div style="font-size:12px;color:#475569;margin-top:2px;">' + escapeHtml(rw.catatan) + '</div>' : '') +
                            '</div>';
                    });
                    html += '</div>';
                }
                modalIsi.innerHTML = html;
            })
            .catch(function () {
                modalKode.textContent = '-';
                modalIsi.innerHTML = '<div class="text-danger">Tidak dapat terhubung ke server.</div>';
            });
    }

    var riwayatList = document.getElementById('riwayatList');
    if (riwayatList) {
        riwayatList.addEventListener('click', function (ev) {
            var detailBtn = ev.target.closest('[data-detail-id]');
            if (detailBtn) {
                bukaDetailPesanan(detailBtn.getAttribute('data-detail-id'));
                return;
            }

            var batalBtn = ev.target.closest('[data-batal-id]');
            if (batalBtn) {
                var id = batalBtn.getAttribute('data-batal-id');
                var kode = batalBtn.getAttribute('data-kode') || ('#' + id);
                var alasan = window.prompt('Batalkan pesanan ' + kode + '?\nTuliskan alasan pembatalan (opsional):', '');
                if (alasan === null) return;

                batalBtn.disabled = true;
                batalBtn.textContent = 'Membatalkan...';
                fetch(BASE + '/api/pesanan/' + encodeURIComponent(id) + '/batal', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
                    credentials: 'same-origin',
                    body: JSON.stringify({ alasan: alasan.trim() })
                })
                    .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                    .then(function (res) {
                        if (res.ok) {
                            loadRiwayat();
                            return;
                        }
                        batalBtn.disabled = false;
                        batalBtn.textContent = 'Batalkan';
                        alert((res.b && res.b.message) || 'Gagal membatalkan pesanan.');
                    })
                    .catch(function () {
                        batalBtn.disabled = false;
                        batalBtn.textContent = 'Batalkan';
                        alert('Tidak dapat terhubung ke server.');
                    });
            }
        });
    }
})();
