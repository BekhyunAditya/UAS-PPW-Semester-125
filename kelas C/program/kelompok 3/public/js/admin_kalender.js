/**
 * admin_kalender.js — Kalender & jam digital untuk halaman Dashboard Admin
 */
(function () {
  'use strict';

  const namaBulan = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];
  const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

  const monthYearEl = document.getElementById('monthYear');
  const calendarDaysEl = document.getElementById('calendarDays');
  const prevBtn = document.getElementById('prevMonth');
  const nextBtn = document.getElementById('nextMonth');
  const tanggalEl = document.getElementById('tanggalHariIni');
  const jamEl = document.getElementById('jamSekarang');

  if (!monthYearEl || !calendarDaysEl) return;

  const hariIni = new Date();
  let bulanTampil = hariIni.getMonth();
  let tahunTampil = hariIni.getFullYear();

  function renderKalender(bulan, tahun) {
    monthYearEl.textContent = namaBulan[bulan] + ' ' + tahun;
    calendarDaysEl.innerHTML = '';

    const hariPertama = new Date(tahun, bulan, 1).getDay();
    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();

    for (let i = 0; i < hariPertama; i++) {
      const kosong = document.createElement('div');
      kosong.className = 'kalender-kosong';
      calendarDaysEl.appendChild(kosong);
    }

    for (let tgl = 1; tgl <= jumlahHari; tgl++) {
      const cell = document.createElement('div');
      cell.textContent = tgl;
      if (
        tgl === hariIni.getDate() &&
        bulan === hariIni.getMonth() &&
        tahun === hariIni.getFullYear()
      ) {
        cell.classList.add('hari-ini');
      }
      calendarDaysEl.appendChild(cell);
    }
  }

  function updateWaktu() {
    const sekarang = new Date();
    const hari = namaHari[sekarang.getDay()];
    const tgl = sekarang.getDate();
    const bln = namaBulan[sekarang.getMonth()];
    const thn = sekarang.getFullYear();
    const jam = String(sekarang.getHours()).padStart(2, '0');
    const menit = String(sekarang.getMinutes()).padStart(2, '0');
    const detik = String(sekarang.getSeconds()).padStart(2, '0');

    if (tanggalEl) tanggalEl.textContent = `Hari ini tanggal ${hari}, ${tgl} ${bln} ${thn}`;
    if (jamEl) jamEl.textContent = `${jam}:${menit}:${detik}`;
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      bulanTampil--;
      if (bulanTampil < 0) { bulanTampil = 11; tahunTampil--; }
      renderKalender(bulanTampil, tahunTampil);
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      bulanTampil++;
      if (bulanTampil > 11) { bulanTampil = 0; tahunTampil++; }
      renderKalender(bulanTampil, tahunTampil);
    });
  }

  renderKalender(bulanTampil, tahunTampil);
  updateWaktu();
  setInterval(updateWaktu, 1000);
})();
