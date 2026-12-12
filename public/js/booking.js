/**
 * booking.js — alur booking bertahap (jenis tempat -> ukuran -> kondisi -> alamat -> konfirmasi).
 * Pilihan disimpan sementara di sessionStorage (hilang saat tab ditutup), lalu dihitung
 * estimasinya lewat POST /api/pesanan/estimasi dan disimpan lewat POST /api/pesanan.
 */
(function () {
    'use strict';

    var KUNCI = 'kleanly_booking';
    var metaBase = document.querySelector('meta[name="base-url"]');
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');
    var CSRF = metaCsrf ? metaCsrf.getAttribute('content') || '' : '';

    function ambil() {
        try { return JSON.parse(sessionStorage.getItem(KUNCI)) || {}; } catch (e) { return {}; }
    }
    function simpan(data) {
        try { sessionStorage.setItem(KUNCI, JSON.stringify(data)); } catch (e) { /* penyimpanan dimatikan */ }
    }
    function pindah(tujuan) { window.location.href = BASE + tujuan; }

    function formatRupiah(angka) {
        var num = Number(angka) || 0;
        return 'Rp ' + num.toLocaleString('id-ID');
    }

    // Memulai ulang alur jika pilihan sebelumnya belum lengkap
    function wajibAda(kunci) {
        var d = ambil();
        for (var i = 0; i < kunci.length; i++) {
            if (!d[kunci[i]]) { pindah('/booking/rumah'); return null; }
        }
        return d;
    }

    // Dipanggil tombol pilihan: Booking.pilih('ukuran', 'kecil', 'Kecil', '/booking/kondisi')
    window.Booking = {
        pilih: function (kunci, kode, label, tujuan) {
            var d = kunci === 'jenis_tempat' ? {} : ambil();   // memilih jenis tempat = booking baru
            d[kunci] = { kode: kode, label: label };
            simpan(d);
            pindah(tujuan);
        }
    };

    function tanggalISO(d) {
        var m = String(d.getMonth() + 1).padStart(2, '0'), h = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + h;
    }

    // ---------- halaman alamat ----------
    var form = document.getElementById('formAlamat');
    if (form) {
        var d = wajibAda(['jenis_tempat', 'ukuran', 'kondisi']);
        if (!d) { return; }

        var el = function (n) { return form.elements[n]; };
        var tgl = el('tanggal_pembersihan');
        var besok = new Date(); besok.setDate(besok.getDate() + 1);
        tgl.min = tanggalISO(besok);

        var tersimpan = d.alamat || {};
        var nama = document.getElementById('namaPengguna');
        el('nama_pemesan').value = tersimpan.nama || (nama ? nama.textContent.trim() : '');
        if (tersimpan.telepon) { el('no_telepon').value = tersimpan.telepon; }
        if (tersimpan.alamat) { el('alamat_lengkap').value = tersimpan.alamat; }
        if (tersimpan.tanggal && tersimpan.tanggal >= tgl.min) {
            tgl.value = tersimpan.tanggal;
        } else {
            tgl.value = tgl.min;
        }
        if (tersimpan.waktu) { el('waktu_pembersihan').value = tersimpan.waktu; }

        // Isi nomor telepon & alamat dari profil jika belum ada
        if ((!el('no_telepon').value || !el('alamat_lengkap').value) && window.fetch) {
            fetch(BASE + '/api/profil', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (b) {
                    if (!b || !b.data) { return; }
                    if (b.data.no_hp && !el('no_telepon').value) { el('no_telepon').value = b.data.no_hp; }
                    if (b.data.alamat && !el('alamat_lengkap').value) { el('alamat_lengkap').value = b.data.alamat; }
                }).catch(function () {});
        }

        var pesan = document.createElement('p');
        pesan.setAttribute('role', 'alert');
        pesan.style.cssText = 'color:#b3261e;font-weight:600;margin:0 0 10px;text-align:center';
        pesan.hidden = true;
        form.querySelector('.booking-actions').insertBefore(pesan, form.querySelector('.booking-actions').firstChild);

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var nilai = function (n) { return el(n).value.trim(); };
            var salah = '';
            if (nilai('nama_pemesan') === '') { salah = 'Nama pemesan wajib diisi.'; }
            else if (!/^[0-9+][0-9\s-]{7,18}$/.test(nilai('no_telepon'))) { salah = 'Nomor telepon tidak valid (hanya angka, minimal 8 digit).'; }
            else if (nilai('alamat_lengkap').length < 10) { salah = 'Alamat lengkap minimal 10 karakter.'; }
            else if (!tgl.value || tgl.value < tgl.min) { salah = 'Tanggal pembersihan minimal besok (H+1).'; }
            if (salah) { pesan.textContent = salah; pesan.hidden = false; return; }

            d.alamat = {
                nama: nilai('nama_pemesan'),
                telepon: nilai('no_telepon'),
                alamat: nilai('alamat_lengkap'),
                tanggal: tgl.value,
                waktu: el('waktu_pembersihan').value
            };
            simpan(d);
            pindah('/booking/konfirmasi');
        });
    }

    // ---------- helper kartu pembayaran QRIS ----------
    function tampilkanPembayaran(pesanan, info) {
        var ringkasanCard = document.getElementById('ringkasanCard');
        var pembayaranCard = document.getElementById('pembayaranCard');
        var bayarKode = document.getElementById('bayarKode');
        var bayarNominal = document.getElementById('bayarNominal');
        var btnWa = document.getElementById('btnWaBukti');
        var judul = document.getElementById('booking-title');

        if (!ringkasanCard || !pembayaranCard) { return; }

        ringkasanCard.hidden = true;
        pembayaranCard.hidden = false;
        if (judul) { judul.textContent = 'Pembayaran Kleanly'; }
        if (bayarKode) { bayarKode.textContent = pesanan.kode || '-'; }

        if (bayarNominal) {
            bayarNominal.textContent = '';
            bayarNominal.appendChild(document.createTextNode('Total Pembayaran: '));
            var sTot = document.createElement('strong');
            sTot.textContent = formatRupiah(pesanan.total_harga);
            bayarNominal.appendChild(sTot);
        }

        if (btnWa) {
            var waNum = (pesanan.whatsapp_admin || '6281234567890').replace(/[^0-9]/g, '');
            var pesanWa = 'Halo Admin Kleanly, saya ingin mengirimkan bukti pembayaran untuk pesanan:\n' +
                'Kode: ' + (pesanan.kode || '-') + '\n' +
                'Nama: ' + (info.nama || '-') + '\n' +
                'Layanan: ' + (info.layanan || '-') + '\n' +
                'Jadwal: ' + (info.jadwal || '-') + '\n' +
                'Total Pembayaran: ' + formatRupiah(pesanan.total_harga) + '\n\n' +
                'Berikut saya lampirkan bukti pembayarannya.';
            btnWa.href = 'https://wa.me/' + waNum + '?text=' + encodeURIComponent(pesanWa);
        }
    }

    // ---------- halaman konfirmasi & pembayaran ----------
    var ringkasan = document.querySelectorAll('[data-isi]');
    if (ringkasan.length) {
        var params = new URLSearchParams(window.location.search);
        var pesananId = params.get('pesanan');

        // Jika dibuka dari Riwayat (pesanan yang masih menunggu pembayaran)
        if (pesananId) {
            var ringkasanCardInit = document.getElementById('ringkasanCard');
            var pembayaranCardInit = document.getElementById('pembayaranCard');
            var bayarNominalInit = document.getElementById('bayarNominal');
            if (ringkasanCardInit) { ringkasanCardInit.hidden = true; }
            if (pembayaranCardInit) { pembayaranCardInit.hidden = false; }
            if (bayarNominalInit) { bayarNominalInit.textContent = 'Memuat detail pembayaran...'; }

            fetch(BASE + '/api/pesanan/' + encodeURIComponent(pesananId), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (res) {
                    if (!res.ok || !res.b || !res.b.data) {
                        pindah('/profil#riwayat');
                        return;
                    }
                    var p = res.b.data;
                    if (p.status !== 'menunggu_pembayaran') {
                        pindah('/profil#riwayat');
                        return;
                    }
                    var jadwal = (p.tanggal || '-') + (p.jam_mulai ? ' ' + String(p.jam_mulai).slice(0, 5) : '');
                    tampilkanPembayaran(p, {
                        nama: p.nama_pelanggan || '-',
                        layanan: p.layanan_nama || p.jenis_tempat || '-',
                        jadwal: jadwal
                    });
                })
                .catch(function () {
                    pindah('/profil#riwayat');
                });
            return;
        }

        var data = wajibAda(['jenis_tempat', 'ukuran', 'kondisi', 'alamat']);
        if (!data) { return; }

        var nilaiTampil = {
            jenis_tempat: data.jenis_tempat.label,
            ukuran: data.ukuran.label,
            kondisi: data.kondisi.label,
            alamat: data.alamat.alamat,
            tanggal: data.alamat.tanggal.split('-').reverse().join(' - '),
            waktu: data.alamat.waktu
        };
        ringkasan.forEach(function (n) {
            var v = nilaiTampil[n.getAttribute('data-isi')];
            n.textContent = v === undefined ? '-' : v;   // textContent: input pengguna tidak dieksekusi sebagai HTML
        });

        var estimasiEl = document.getElementById('estimasiBiaya');
        if (estimasiEl && window.fetch) {
            fetch(BASE + '/api/pesanan/estimasi', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({
                    jenis_tempat: data.jenis_tempat.kode,
                    ukuran: data.ukuran.kode,
                    kondisi: data.kondisi.kode
                })
            })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                .then(function (res) {
                    if (!res.ok || !res.b || !res.b.data) {
                        estimasiEl.textContent = (res.b && res.b.message) || 'Gagal menghitung estimasi biaya.';
                        return;
                    }
                    var est = res.b.data;
                    estimasiEl.textContent = '';

                    function tambahBaris(label, nilai, besar) {
                        var p = document.createElement('p');
                        if (label) {
                            p.appendChild(document.createTextNode(label + ' '));
                        }
                        var strong = document.createElement('strong');
                        strong.textContent = nilai;
                        if (besar) {
                            strong.style.fontSize = '1.05rem';
                        }
                        p.appendChild(strong);
                        estimasiEl.appendChild(p);
                    }

                    tambahBaris('Layanan', est.layanan || '-');
                    tambahBaris('Total', formatRupiah(est.total_harga), true);

                    var info = document.createElement('p');
                    info.style.fontSize = '0.76rem';
                    info.style.opacity = '0.8';
                    info.textContent = 'Pembayaran dikonfirmasi oleh admin.';
                    estimasiEl.appendChild(info);
                })
                .catch(function () {
                    estimasiEl.textContent = 'Tidak dapat terhubung ke server untuk estimasi.';
                });
        }

        var lanjut = document.getElementById('btnLanjut');
        var catatan = document.getElementById('catatanLanjut');
        if (lanjut && catatan) {
            lanjut.addEventListener('click', function () {
                lanjut.disabled = true;
                lanjut.textContent = 'Memproses...';
                catatan.hidden = true;

                fetch(BASE + '/api/pesanan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': CSRF
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        jenis_tempat: data.jenis_tempat.kode,
                        ukuran: data.ukuran.kode,
                        kondisi: data.kondisi.kode,
                        nama_pemesan: data.alamat.nama,
                        no_telepon: data.alamat.telepon,
                        alamat: data.alamat.alamat,
                        tanggal: data.alamat.tanggal,
                        waktu: data.alamat.waktu
                    })
                })
                    .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, b: b }; }); })
                    .then(function (res) {
                        var b = res.b || {};
                        if (res.ok && b.data) {
                            try { sessionStorage.removeItem(KUNCI); } catch (e) {}
                            tampilkanPembayaran(b.data, {
                                nama: data.alamat.nama || '-',
                                layanan: (data.jenis_tempat.label || '-') + ' (' + (data.ukuran.label || '-') + ')',
                                jadwal: (data.alamat.tanggal || '-') + ' ' + (data.alamat.waktu || '')
                            });
                            return;
                        }

                        lanjut.disabled = false;
                        lanjut.textContent = 'Lanjut';
                        var errs = b.errors || {};
                        var firstErr = Object.keys(errs).length ? errs[Object.keys(errs)[0]] : '';
                        catatan.style.color = '#b3261e';
                        catatan.style.fontWeight = '600';
                        catatan.textContent = firstErr || b.message || 'Gagal membuat pesanan. Silakan coba lagi.';
                        catatan.hidden = false;
                    })
                    .catch(function () {
                        lanjut.disabled = false;
                        lanjut.textContent = 'Lanjut';
                        catatan.style.color = '#b3261e';
                        catatan.style.fontWeight = '600';
                        catatan.textContent = 'Tidak dapat terhubung ke server.';
                        catatan.hidden = false;
                    });
            });
        }
    }
})();
