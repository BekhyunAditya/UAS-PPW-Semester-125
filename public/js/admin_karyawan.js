/**
 * admin_karyawan.js — Dashboard Admin Karyawan & Gaji
 * Alur: Jadwal selesai -> Karyawan selesai -> Pemotongan gaji -> Nominal diterima -> Gaji diterima.
 */
(function () {
  'use strict';

  const karyawanData = [
    { id: 1, nama: 'Budi Santoso', jadwal: 'Senin, 8 Des 2026 (07.00 - 15.00)', lokasi: 'Kebon Jeruk, Jakarta Barat', gajiPokok: 150000, insentif: 25000, potongan: 0, paid: false },
    { id: 2, nama: 'Siti Aminah', jadwal: 'Senin, 8 Des 2026 (07.00 - 15.00)', lokasi: 'Dago, Bandung', gajiPokok: 150000, insentif: 30000, potongan: 10000, paid: false },
    { id: 3, nama: 'Andi Wijaya', jadwal: 'Minggu, 7 Des 2026 (08.00 - 16.00)', lokasi: 'Rawamangun, Jakarta Timur', gajiPokok: 150000, insentif: 20000, potongan: 0, paid: true }
  ];

  function rupiah(n) {
    return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
  }

  function render() {
    const list = document.getElementById('gajiList');
    if (!list) return;

    list.innerHTML = karyawanData.map((k, idx) => {
      const total = Math.max(0, k.gajiPokok + k.insentif);
      return `
        <div class="gaji-card" data-idx="${idx}">
          <div class="gaji-emp">
            <h4>${k.nama}</h4>
            <p>Jadwal selesai: ${k.jadwal}</p>
            <p>Lokasi: ${k.lokasi}</p>
          </div>
          <div class="gaji-calc">
            <div>Gaji Pokok: <strong>${rupiah(k.gajiPokok)}</strong></div>
            <div>Insentif: <strong>${rupiah(k.insentif)}</strong></div>
          </div>
          <div class="gaji-total">
            <span>Nominal Gaji Diterima</span>
            <strong id="total-${idx}">${rupiah(total)}</strong>
          </div>
          <div>
            ${k.paid
              ? '<span class="badge-paid">Gaji diterima</span>'
              : `<button type="button" class="btn-admin" data-pay="${idx}">Kirim Gaji</button>`
            }
          </div>
        </div>
      `;
    }).join('');
  }

  document.addEventListener('click', function (e) {
    const idx = e.target.getAttribute('data-pay');
    if (idx === null) return;
    karyawanData[Number(idx)].paid = true;
    render();
  });

  render();
})();
