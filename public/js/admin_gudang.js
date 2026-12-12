/**
 * admin_gudang.js — Dashboard Admin Gudang
 * Mendukung stepper -/+ stok bahan, tambah/hapus bahan & alat, status peminjaman penugasan, dan catatan barang.
 */
(function () {
  'use strict';

  const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const defaultImg = BASE + '/assets/imgImage5.png';

  function esc(teks) {
    return String(teks ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderAlat(items) {
    const el = document.getElementById('alatGrid');
    if (!el) return;
    if (!items || !items.length) {
      el.innerHTML = '<p style="color:#64748b;font-size:14px;grid-column:1/-1;">Belum ada data alat di database.</p>';
      return;
    }

    el.innerHTML = items.map(item => {
      const dipinjam = Number(item.sedang_dipinjam) === 1;
      const status = item.status_aset || 'aktif';
      let badge = '<span class="badge-ok">Tersedia</span>';
      if (dipinjam) {
        badge = '<span class="badge-busy">Dipinjam (Penugasan)</span>';
      } else if (status !== 'aktif') {
        badge = `<span class="badge-warn">${esc(status)}</span>`;
      }

      return `
        <div class="item-card">
          <div class="item-name">${esc(item.nama)}</div>
          <img src="${defaultImg}" alt="${esc(item.nama)}" class="item-img">
          <div style="font-size:12px;color:#64748b;font-weight:600;">${esc(item.kode_aset || '')}</div>
          ${badge}
          <select class="alat-status-select" data-alat-status="${item.id}" ${dipinjam ? 'disabled title="Sedang dipakai di penugasan aktif"' : ''}>
            <option value="aktif" ${status === 'aktif' ? 'selected' : ''}>Aktif</option>
            <option value="perawatan" ${status === 'perawatan' ? 'selected' : ''}>Perawatan</option>
            <option value="rusak" ${status === 'rusak' ? 'selected' : ''}>Rusak</option>
            <option value="hilang" ${status === 'hilang' ? 'selected' : ''}>Hilang</option>
          </select>
          <button type="button" class="btn-hapus-item" data-hapus-alat="${item.id}" data-nama="${esc(item.nama)}" ${dipinjam ? 'disabled title="Sedang dipinjam"' : ''}>Hapus</button>
        </div>
      `;
    }).join('');
  }

  function renderBahan(items) {
    const el = document.getElementById('bahanGrid');
    if (!el) return;
    if (!items || !items.length) {
      el.innerHTML = '<p style="color:#64748b;font-size:14px;grid-column:1/-1;">Belum ada data bahan di database.</p>';
      return;
    }

    el.innerHTML = items.map(item => {
      const stok = Number(item.stok ?? 0);
      const min = Number(item.stok_minimum ?? 0);
      const menipis = stok <= min;
      return `
        <div class="item-card">
          <div class="item-name">${esc(item.nama)}</div>
          <img src="${defaultImg}" alt="${esc(item.nama)}" class="item-img">
          <div>
            ${menipis
              ? `<span class="badge-warn">Stok menipis (Min ${min})</span>`
              : `<span class="badge-ok">Stok aman (Min ${min})</span>`
            }
          </div>
          <div class="stepper">
            <button type="button" class="stepper-btn" data-stok-id="${item.id}" data-stok-delta="-1" ${stok <= 0 ? 'disabled' : ''}>-</button>
            <span class="stepper-val">${stok}</span>
            <button type="button" class="stepper-btn" data-stok-id="${item.id}" data-stok-delta="1">+</button>
          </div>
          <button type="button" class="btn-hapus-item" data-hapus-bahan="${item.id}" data-nama="${esc(item.nama)}">Hapus</button>
        </div>
      `;
    }).join('');
  }

  function renderCatatan(catatanData) {
    const list = document.getElementById('catatanList');
    if (!list) return;
    if (!catatanData || !catatanData.length) {
      list.innerHTML = '<li class="catatan-item"><span style="color:#64748b;">Belum ada catatan barang.</span></li>';
      return;
    }
    list.innerHTML = catatanData.map(c => `
      <li class="catatan-item">
        <span>${esc(c.keterangan)}</span>
        <span style="color:#64748b;font-size:11px;">Periode ${esc(c.periode || '-')}</span>
      </li>
    `).join('');
  }

  async function muatGudang() {
    try {
      const res = await fetch(BASE + '/api/admin/gudang', { credentials: 'same-origin' });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal memuat data gudang');
      }
      const d = json.data || {};
      renderAlat(d.alat || []);
      renderBahan(d.bahan || []);
      renderCatatan(d.catatan || []);
    } catch (err) {
      renderAlat([]);
      renderBahan([]);
      renderCatatan([]);
    }
  }

  // Stepper -/+ stok bahan & hapus alat/bahan
  document.addEventListener('click', async function (e) {
    const hapusAlat = e.target.closest('[data-hapus-alat]');
    if (hapusAlat) {
      const id = hapusAlat.getAttribute('data-hapus-alat');
      const nama = hapusAlat.getAttribute('data-nama') || 'alat ini';
      if (!confirm(`Hapus "${nama}" dari daftar alat gudang?`)) return;

      hapusAlat.disabled = true;
      try {
        const res = await fetch(BASE + `/api/admin/gudang/alat/${encodeURIComponent(id)}/hapus`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
          body: JSON.stringify({})
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
          alert(json.message || 'Gagal menghapus alat');
          hapusAlat.disabled = false;
          return;
        }
        await muatGudang();
      } catch (err) {
        alert('Koneksi ke server bermasalah.');
        hapusAlat.disabled = false;
      }
      return;
    }

    const hapusBahan = e.target.closest('[data-hapus-bahan]');
    if (hapusBahan) {
      const id = hapusBahan.getAttribute('data-hapus-bahan');
      const nama = hapusBahan.getAttribute('data-nama') || 'bahan ini';
      if (!confirm(`Hapus "${nama}" dari daftar bahan gudang?`)) return;

      hapusBahan.disabled = true;
      try {
        const res = await fetch(BASE + `/api/admin/gudang/bahan/${encodeURIComponent(id)}/hapus`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
          body: JSON.stringify({})
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
          alert(json.message || 'Gagal menghapus bahan');
          hapusBahan.disabled = false;
          return;
        }
        await muatGudang();
      } catch (err) {
        alert('Koneksi ke server bermasalah.');
        hapusBahan.disabled = false;
      }
      return;
    }

    const btn = e.target.closest('[data-stok-id]');
    if (!btn) return;
    const id = btn.getAttribute('data-stok-id');
    const delta = Number(btn.getAttribute('data-stok-delta'));
    if (!id || !delta) return;

    btn.disabled = true;
    try {
      const res = await fetch(BASE + `/api/admin/gudang/bahan/${encodeURIComponent(id)}/stok`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ delta })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal memperbarui stok bahan');
        btn.disabled = false;
        return;
      }
      await muatGudang();
    } catch (err) {
      alert('Koneksi ke server bermasalah.');
      btn.disabled = false;
    }
  });

  // Ubah status alat
  document.addEventListener('change', async function (e) {
    const sel = e.target.closest('[data-alat-status]');
    if (!sel) return;
    const id = sel.getAttribute('data-alat-status');
    const status_aset = sel.value;

    sel.disabled = true;
    try {
      const res = await fetch(BASE + `/api/admin/gudang/alat/${encodeURIComponent(id)}/status`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ status_aset })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal memperbarui status alat');
      }
      await muatGudang();
    } catch (err) {
      alert('Koneksi ke server bermasalah.');
      await muatGudang();
    }
  });

  const formAlat = document.getElementById('formTambahAlat');
  if (formAlat) {
    formAlat.addEventListener('submit', async function (e) {
      e.preventDefault();
      const nama = document.getElementById('alatNama').value.trim();
      const tarif_pakai = Number(document.getElementById('alatTarif').value || 0);
      if (!nama) return;

      const res = await fetch(BASE + '/api/admin/gudang/alat', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ nama, tarif_pakai })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal menambah alat');
        return;
      }
      formAlat.reset();
      document.getElementById('alatTarif').value = '10000';
      await muatGudang();
    });
  }

  const formBahan = document.getElementById('formTambahBahan');
  if (formBahan) {
    formBahan.addEventListener('submit', async function (e) {
      e.preventDefault();
      const nama = document.getElementById('bahanNama').value.trim();
      const stok = Number(document.getElementById('bahanStok').value || 0);
      const stok_minimum = Number(document.getElementById('bahanMin').value || 0);
      if (!nama) return;

      const res = await fetch(BASE + '/api/admin/gudang/bahan', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ nama, stok, stok_minimum })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal menambah bahan');
        return;
      }
      formBahan.reset();
      document.getElementById('bahanStok').value = '5';
      document.getElementById('bahanMin').value = '3';
      await muatGudang();
    });
  }

  const form = document.getElementById('catatanForm');
  if (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const barang = document.getElementById('catatanBarang').value.trim();
      const ket = document.getElementById('catatanKet').value.trim();
      if (!barang || !ket) return;

      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch(BASE + '/api/admin/gudang/catatan', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF
          },
          body: JSON.stringify({ barang, keterangan: ket })
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
          alert(json.message || 'Gagal menyimpan catatan barang');
          return;
        }
        form.reset();
        await muatGudang();
      } catch (err) {
        alert('Koneksi ke server bermasalah.');
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  }

  muatGudang();
})();
