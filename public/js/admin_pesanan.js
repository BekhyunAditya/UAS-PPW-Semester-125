/**
 * admin_pesanan.js — memuat daftar pesanan dari GET /api/admin/pesanan
 * dan menangani konfirmasi pembayaran lewat POST /api/admin/pesanan/{id}/konfirmasi.
 */
(function () {
    'use strict';

    var metaBase = document.querySelector('meta[name="base-url"]');
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');
    var CSRF = metaCsrf ? metaCsrf.getAttribute('content') || '' : '';

    var container = document.getElementById('daftarPesananList');
    if (!container) { return; }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function formatRupiah(angka) {
        return 'Rp ' + (Number(angka) || 0).toLocaleString('id-ID');
    }

    function formatTanggal(tgl) {
        if (!tgl) { return '-'; }
        var p = String(tgl).split('-');
        return p.length === 3 ? p[2] + ' - ' + p[1] + ' - ' + p[0] : tgl;
    }

    function formatJam(mulai, selesai) {
        if (!mulai) { return '-'; }
        var m = String(mulai).slice(0, 5);
        var s = selesai ? String(selesai).slice(0, 5) : '';
        return s ? m + ' - ' + s : m;
    }

    function ekstrakPemesan(item) {
        var namaCatatan = '';
        var telpCatatan = '';
        if (item.catatan) {
            var m = String(item.catatan).match(/^Pemesan:\s*([^|\n]+)\s*\|\s*Telp:\s*([^\n]+)/);
            if (m) {
                namaCatatan = m[1].trim();
                telpCatatan = m[2].trim();
            }
        }
        return {
            nama: item.nama_pelanggan || namaCatatan || 'Pelanggan',
            telp: item.no_hp_pelanggan || telpCatatan || '-'
        };
    }

    function labelStatus(status) {
        var map = {
            menunggu_pembayaran: 'Menunggu Konfirmasi',
            dibayar: 'Pembayaran Terkonfirmasi',
            ditugaskan: 'Ditugaskan',
            dikerjakan: 'Dikerjakan',
            selesai: 'Selesai',
            dibatalkan: 'Dibatalkan'
        };
        return map[status] || status || '-';
    }

    function render(items) {
        if (!items || !items.length) {
            container.innerHTML = '<p style="text-align:center;padding:24px;color:#475569;">Belum ada pesanan.</p>';
            return;
        }

        container.innerHTML = items.map(function (item) {
            var pemesan = ekstrakPemesan(item);
            var menunggu = item.status === 'menunggu_pembayaran';
            var warnaStatus = menunggu ? '#b45309' : '#15803d';
            var btnHtml = menunggu
                ? '<button type="button" class="cfm-btn" data-konfirmasi-id="' + escapeHtml(item.id) + '">Konfirmasi</button>'
                : '<button type="button" class="cfm-btn" disabled style="opacity:0.55;cursor:not-allowed;background:#64748b;">Terkonfirmasi</button>';

            return (
                '<div class="Pesanan-card-fluid d-flex px-3 gap-5 mb-4">' +
                  '<div class="informasi-card-fluid d-flex">' +
                    '<div class="profil-account">' +
                      '<img src="' + escapeHtml(BASE) + '/img/Placeholder_face.jpeg" alt="Foto Profil Pelanggan">' +
                      '<p>' + escapeHtml(pemesan.nama) + '</p>' +
                      '<p>' + escapeHtml(pemesan.telp) + '</p>' +
                    '</div>' +
                    '<div class="Orders-account">' +
                      '<div class="top-orders-account">' +
                        '<div class="right-top-orders-account">' +
                          '<h> Kode : </h>' +
                          '<h> Layanan : </h>' +
                          '<h> Tingkat kotor : </h>' +
                          '<h> Total : </h>' +
                        '</div>' +
                        '<div class="choosen-user">' +
                          '<p>' + escapeHtml(item.kode || '-') + '</p>' +
                          '<p>' + escapeHtml(item.layanan_nama || item.jenis_tempat || '-') + '</p>' +
                          '<p>' + escapeHtml(item.tingkat_kotor || '-') + '</p>' +
                          '<p><strong>' + escapeHtml(formatRupiah(item.total_harga)) + '</strong></p>' +
                        '</div>' +
                        '<div class="left-top-orders-account">' +
                          '<h> Waktu Pengerjaan </h>' +
                          '<h> ' + escapeHtml(formatJam(item.jam_mulai, item.jam_selesai_estimasi)) + ' </h>' +
                          '<h> Tanggal Pengerjaan </h>' +
                          '<h> ' + escapeHtml(formatTanggal(item.tanggal)) + ' </h>' +
                        '</div>' +
                      '</div>' +
                      '<div class="bottom-orders-account">' +
                        '<div class="right-bottom-orders-account">' +
                          '<p>' + escapeHtml(item.alamat || '-') + '</p>' +
                        '</div>' +
                      '</div>' +
                    '</div>' +
                  '</div>' +
                  '<div class="confirm-card-fluid d-flex">' +
                    '<div class="status">' +
                      '<h>Status</h>' +
                      '<p style="color:' + warnaStatus + ';font-weight:700;">' + escapeHtml(labelStatus(item.status)) + '</p>' +
                    '</div>' +
                    '<div class="confirm-btn">' +
                      btnHtml +
                    '</div>' +
                  '</div>' +
                '</div>'
            );
        }).join('');
    }

    function muatPesanan() {
        fetch(BASE + '/api/admin/pesanan', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
            .then(function (res) {
                if (!res.ok) {
                    container.innerHTML = '<p style="text-align:center;padding:24px;color:#b3261e;">' +
                        escapeHtml((res.b && res.b.message) || 'Gagal memuat daftar pesanan.') + '</p>';
                    return;
                }
                render((res.b && res.b.data) || []);
            })
            .catch(function () {
                container.innerHTML = '<p style="text-align:center;padding:24px;color:#b3261e;">Tidak dapat terhubung ke server.</p>';
            });
    }

    container.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-konfirmasi-id]');
        if (!btn) { return; }

        var id = btn.getAttribute('data-konfirmasi-id');
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        fetch(BASE + '/api/admin/pesanan/' + encodeURIComponent(id) + '/konfirmasi', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': CSRF
            },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
            .then(function (res) {
                if (res.ok) {
                    muatPesanan();
                    return;
                }
                btn.disabled = false;
                btn.textContent = 'Konfirmasi';
                alert((res.b && res.b.message) || 'Gagal mengonfirmasi pembayaran.');
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = 'Konfirmasi';
                alert('Tidak dapat terhubung ke server.');
            });
    });

    muatPesanan();
})();
