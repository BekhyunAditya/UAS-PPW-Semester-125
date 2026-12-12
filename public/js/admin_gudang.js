/**
 * admin_gudang.js — Dashboard Admin Gudang
 * Mudah dihubungkan ke backend (/api/admin/gudang & /api/admin/gudang/catatan).
 */
(function () {
  'use strict';

  const defaultImg = '../../../public/assets/imgImage5.png';

  const dataAlat = [
    { nama: 'Sapu', stok: 8, img: defaultImg },
    { nama: 'Pel Lantai', stok: 8, img: defaultImg },
    { nama: 'Kemoceng', stok: 8, img: defaultImg },
    { nama: 'Vacuum', stok: 8, img: defaultImg },
    { nama: 'Sikat', stok: 8, img: defaultImg },
    { nama: 'Ember', stok: 8, img: defaultImg }
  ];

  const dataBahan = [
    { nama: 'Pembersih Lantai', stok: 8, img: defaultImg },
    { nama: 'Sabun Kaca', stok: 8, img: defaultImg },
    { nama: 'Disinfektan', stok: 8, img: defaultImg },
    { nama: 'Pewangi', stok: 8, img: defaultImg },
    { nama: 'Karbol', stok: 8, img: defaultImg },
    { nama: 'Lap Microfiber', stok: 8, img: defaultImg }
  ];

  const catatanData = [
    { barang: 'Sapu', ket: 'Keluar 2 unit untuk Tim Jakarta Barat', waktu: '08.15 WIB' },
    { barang: 'Disinfektan', ket: 'Restock +5 botol dari gudang pusat', waktu: '09.00 WIB' }
  ];

  function renderGrid(containerId, items) {
    const el = document.getElementById(containerId);
    if (!el) return;
    el.innerHTML = items.map(item => `
      <div class="item-card">
        <div class="item-name">${item.nama}</div>
        <img src="${item.img}" alt="${item.nama}" class="item-img">
        <div class="item-stock">${item.stok}</div>
      </div>
    `).join('');
  }

  function renderCatatan() {
    const list = document.getElementById('catatanList');
    if (!list) return;
    list.innerHTML = catatanData.map(c => `
      <li class="catatan-item">
        <span><strong>${c.barang}</strong> — ${c.ket}</span>
        <span style="color:#64748b;font-size:12px;">${c.waktu}</span>
      </li>
    `).join('');
  }

  const form = document.getElementById('catatanForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const barang = document.getElementById('catatanBarang').value.trim();
      const ket = document.getElementById('catatanKet').value.trim();
      if (!barang || !ket) return;
      const now = new Date();
      const waktu = now.getHours().toString().padStart(2, '0') + '.' + now.getMinutes().toString().padStart(2, '0') + ' WIB';
      catatanData.unshift({ barang, ket, waktu });
      renderCatatan();
      form.reset();
    });
  }

  renderGrid('alatGrid', dataAlat);
  renderGrid('bahanGrid', dataBahan);
  renderCatatan();
})();
