/**
 * admin_pesanan.js — memuat daftar pesanan dari GET /api/admin/pesanan,
 * filter status, serta konfirmasi & tolak pembayaran.
 */
(function () {
    'use strict';

    var metaBase = document.querySelector('meta[name="base-url"]');
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');
    var CSRF = metaCsrf ? metaCsrf.getAttribute('content') || '' : '';

    var container = document.getElementById('daftarPesananList');
    var filterBar = document.getElementById('filterPesananBar');
    if (!container) { return; }

    var semuaPesanan = [];
    var filterAktif = 'semua';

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

    function cocokFilter(item, filter) {
        if (filter === 'menunggu') return item.status === 'menunggu_pembayaran';
        if (filter === 'terkonfirmasi') return ['dibayar', 'ditugaskan', 'dikerjakan', 'selesai'].indexOf(item.status) !== -1;
        if (filter === 'dibatalkan') return item.status === 'dibatalkan';
        return true;
    }

    function perbaruiHitunganFilter() {
        if (!filterBar) return;
        var counts = {
            semua: semuaPesanan.length,
            menunggu: semuaPesanan.filter(function (i) { return cocokFilter(i, 'menunggu'); }).length,
            terkonfirmasi: semuaPesanan.filter(function (i) { return cocokFilter(i, 'terkonfirmasi'); }).length,
            dibatalkan: semuaPesanan.filter(function (i) { return cocokFilter(i, 'dibatalkan'); }).length
        };
        Object.keys(counts).forEach(function (k) {
            var span = filterBar.querySelector('[data-count="' + k + '"]');
            if (span) span.textContent = String(counts[k]);
        });
        filterBar.querySelectorAll('.filter-pesanan-btn').forEach(function (btn) {
            var aktif = btn.getAttribute('data-filter') === filterAktif;
            btn.classList.toggle('btn-primary', aktif);
            btn.classList.toggle('btn-outline-secondary', !aktif);
        });
    }

    function render() {
        perbaruiHitunganFilter();
        var items = semuaPesanan.filter(function (i) { return cocokFilter(i, filterAktif); });
        if (!items.length) {
            container.innerHTML = '<p style="text-align:center;padding:24px;color:#475569;">Tidak ada pesanan pada kategori ini.</p>';
            return;
        }

        container.innerHTML = items.map(function (item) {
            var pemesan = ekstrakPemesan(item);
            var menunggu = item.status === 'menunggu_pembayaran';
            var batal = item.status === 'dibatalkan';
            var warnaStatus = menunggu ? '#b45309' : (batal ? '#dc2626' : '#15803d');

            var btnHtml = '';
            if (menunggu) {
                btnHtml =
                    '<div class="d-flex flex-column gap-2">' +
                      '<button type="button" class="cfm-btn" data-konfirmasi-id="' + escapeHtml(item.id) + '">Konfirmasi</button>' +
                      '<button type="button" class="cfm-btn" data-tolak-id="' + escapeHtml(item.id) + '" style="background:#dc2626;border-color:#b91c1c;">Tolak</button>' +
                    '</div>';
            } else if (batal) {
                btnHtml = '<button type="button" class="cfm-btn" disabled style="opacity:0.55;cursor:not-allowed;background:#991b1b;">Dibatalkan</button>';
            } else {
                btnHtml = '<button type="button" class="cfm-btn" disabled style="opacity:0.55;cursor:not-allowed;background:#64748b;">Terkonfirmasi</button>';
            }

            return (
                '<div class="Pesanan-card-fluid d-flex px-3 gap-5 mb-4">' +
                  '<div class="informasi-card-fluid d-flex">' +
                    '<div class="profil-account">' +
                      '<img src="' + escapeHtml(item.foto_pelanggan ? (String(item.foto_pelanggan).indexOf('http') === 0 ? item.foto_pelanggan : BASE + item.foto_pelanggan) : (BASE + '/img/default-avatar.svg')) + '" alt="Foto Profil Pelanggan" style="object-fit:cover;border-radius:50%;">' +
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
                semuaPesanan = (res.b && res.b.data) || [];
                render();
            })
            .catch(function () {
                container.innerHTML = '<p style="text-align:center;padding:24px;color:#b3261e;">Tidak dapat terhubung ke server.</p>';
            });
    }

    if (filterBar) {
        filterBar.addEventListener('click', function (ev) {
            var btn = ev.target.closest('.filter-pesanan-btn');
            if (!btn) return;
            filterAktif = btn.getAttribute('data-filter') || 'semua';
            render();
        });
    }

    container.addEventListener('click', function (ev) {
        var btnKonf = ev.target.closest('[data-konfirmasi-id]');
        if (btnKonf) {
            var id = btnKonf.getAttribute('data-konfirmasi-id');
            btnKonf.disabled = true;
            btnKonf.textContent = 'Memproses...';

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
                    btnKonf.disabled = false;
                    btnKonf.textContent = 'Konfirmasi';
                    alert((res.b && res.b.message) || 'Gagal mengonfirmasi pembayaran.');
                })
                .catch(function () {
                    btnKonf.disabled = false;
                    btnKonf.textContent = 'Konfirmasi';
                    alert('Tidak dapat terhubung ke server.');
                });
            return;
        }

        var btnTolak = ev.target.closest('[data-tolak-id]');
        if (btnTolak) {
            var idTolak = btnTolak.getAttribute('data-tolak-id');
            var alasan = window.prompt('Tolak pembayaran pesanan ini?\nTuliskan alasan penolakan (opsional):', '');
            if (alasan === null) return;

            btnTolak.disabled = true;
            btnTolak.textContent = 'Memproses...';

            fetch(BASE + '/api/admin/pesanan/' + encodeURIComponent(idTolak) + '/tolak', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': CSRF
                },
                credentials: 'same-origin',
                body: JSON.stringify({ alasan: alasan.trim() })
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (res) {
                    if (res.ok) {
                        muatPesanan();
                        return;
                    }
                    btnTolak.disabled = false;
                    btnTolak.textContent = 'Tolak';
                    alert((res.b && res.b.message) || 'Gagal menolak pembayaran.');
                })
                .catch(function () {
                    btnTolak.disabled = false;
                    btnTolak.textContent = 'Tolak';
                    alert('Tidak dapat terhubung ke server.');
                });
        }
    });

    muatPesanan();
})();
