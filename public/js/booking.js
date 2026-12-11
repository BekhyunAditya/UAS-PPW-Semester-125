/**
 * booking.js — alur booking bertahap (jenis tempat -> ukuran -> kondisi -> alamat -> konfirmasi).
 * Pilihan disimpan sementara di sessionStorage (hilang saat tab ditutup) dan ditampilkan
 * di halaman konfirmasi. Perhitungan harga dan pembuatan pesanan menyusul (lihat PesananController).
 */
(function () {
    'use strict';

    var KUNCI = 'kleanly_booking';
    var metaBase = document.querySelector('meta[name="base-url"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');

    function ambil() {
        try { return JSON.parse(sessionStorage.getItem(KUNCI)) || {}; } catch (e) { return {}; }
    }
    function simpan(data) {
        try { sessionStorage.setItem(KUNCI, JSON.stringify(data)); } catch (e) { /* penyimpanan dimatikan */ }
    }
    function pindah(tujuan) { window.location.href = BASE + tujuan; }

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
        tgl.min = tanggalISO(new Date());
        if (!tgl.value || tgl.value < tgl.min) { tgl.value = tanggalISO(besok); }

        var tersimpan = d.alamat || {};
        var nama = document.getElementById('namaPengguna');
        el('nama_pemesan').value = tersimpan.nama || (nama ? nama.textContent.trim() : '');
        if (tersimpan.telepon) { el('no_telepon').value = tersimpan.telepon; }
        if (tersimpan.alamat) { el('alamat_lengkap').value = tersimpan.alamat; }
        if (tersimpan.tanggal) { tgl.value = tersimpan.tanggal; }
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
            else if (!tgl.value || tgl.value < tgl.min) { salah = 'Pilih tanggal mulai hari ini atau sesudahnya.'; }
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

    // ---------- halaman konfirmasi ----------
    var ringkasan = document.querySelectorAll('[data-isi]');
    if (ringkasan.length) {
        var data = wajibAda(['jenis_tempat', 'ukuran', 'kondisi', 'alamat']);
        if (!data) { return; }

        var bulan = ['', '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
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

        var lanjut = document.getElementById('btnLanjut');
        var catatan = document.getElementById('catatanLanjut');
        if (lanjut && catatan) {
            lanjut.addEventListener('click', function () {
                catatan.textContent = 'Pembuatan pesanan dan pembayaran belum tersedia. Pilihan Anda sudah tersimpan di perangkat ini.';
                catatan.hidden = false;
            });
        }
    }
})();
