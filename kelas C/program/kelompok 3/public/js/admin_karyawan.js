/**
 * admin_karyawan.js — Dashboard Admin Karyawan & Gaji
 * Terhubung ke /api/admin/karyawan, /api/admin/karyawan/{id}, /api/admin/karyawan-gaji, potongan, dan bayar.
 */
(function () {
  'use strict';

  const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const filterPeriodeEl = document.getElementById('filterPeriode');
  const now = new Date();
  const defaultMonth = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
  if (filterPeriodeEl) filterPeriodeEl.value = defaultMonth;

  let daftarItems = [];

  function getPeriodeParam() {
    const val = filterPeriodeEl?.value || defaultMonth;
    return val.replace('-', '');
  }

  function esc(teks) {
    return String(teks ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function rupiah(n) {
    return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
  }

  function render(items, periode) {
    daftarItems = items || [];
    const list = document.getElementById('gajiList');
    if (!list) return;

    if (!daftarItems.length) {
      list.innerHTML = '<p style="color:#64748b;font-size:14px;">Belum ada data karyawan aktif. Tambahkan karyawan lewat form di atas.</p>';
      return;
    }

    list.innerHTML = daftarItems.map(k => {
      const gajiPokok = Number(k.gaji_pokok) || 0;
      const tunjTrans = Number(k.tunjangan_transport) || 0;
      const insentif = Number(k.total_insentif) || 0;
      const bonus = Number(k.total_bonus) || 0;
      const potongan = Number(k.total_potongan) || 0;
      const total = Math.max(0, gajiPokok + tunjTrans + insentif + bonus - potongan);
      const paid = k.status_slip === 'dibayar';
      const hp = k.no_hp ? ` • ${esc(k.no_hp)}` : '';

      return `
        <div class="gaji-card" data-id="${k.id}">
          <div class="gaji-emp">
            <h4>${esc(k.nama)}</h4>
            <p>${esc(k.kode_karyawan || '')}${hp}</p>
            <p>Periode ${esc(periode || '-')} • Total penugasan: ${Number(k.jumlah_tugas || 0)}</p>
          </div>
          <div class="gaji-calc">
            <div>Gaji Pokok: <strong>${rupiah(gajiPokok)}</strong></div>
            <div>Tunj. Transport: <strong>${rupiah(tunjTrans)}</strong></div>
            <div>Insentif &amp; Bonus: <strong>${rupiah(insentif + bonus)}</strong></div>
            <div>Potongan: <strong style="color:${potongan > 0 ? '#dc2626' : 'inherit'};">-${rupiah(potongan)}</strong></div>
          </div>
          <div class="gaji-total">
            <span>Nominal Gaji Diterima</span>
            <strong>${rupiah(total)}</strong>
          </div>
          <div class="gaji-actions">
            ${paid
              ? '<span class="badge-paid">Gaji diterima</span>'
              : `<button type="button" class="btn-admin" data-pay="${k.id}">Kirim Gaji</button>`
            }
            <div class="gaji-sub-actions">
              <button type="button" class="btn-admin-outline" data-edit="${k.id}">Edit</button>
              ${paid ? '' : `<button type="button" class="btn-admin-outline" data-potongan="${k.id}">+ Potongan</button>`}
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  async function muatGaji() {
    const list = document.getElementById('gajiList');
    if (list) list.innerHTML = '<p style="color:#64748b;font-size:14px;">Memuat data karyawan &amp; gaji...</p>';
    try {
      const periode = getPeriodeParam();
      const res = await fetch(BASE + `/api/admin/karyawan-gaji?periode=${encodeURIComponent(periode)}`, { credentials: 'same-origin' });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal memuat data gaji');
      }
      const d = json.data || {};
      render(d.items || [], d.periode || periode);
    } catch (err) {
      if (list) list.innerHTML = `<p style="color:#dc2626;font-size:14px;">${esc(err.message || 'Gagal memuat data.')}</p>`;
    }
  }

  if (filterPeriodeEl) {
    filterPeriodeEl.addEventListener('change', muatGaji);
  }

  const formTambah = document.getElementById('formTambahKaryawan');
  if (formTambah) {
    formTambah.addEventListener('submit', async function (e) {
      e.preventDefault();
      const nama = document.getElementById('karyawanNama').value.trim();
      const noHp = document.getElementById('karyawanHp').value.trim();
      const gajiPokok = Number(document.getElementById('karyawanGajiPokok').value || 0);
      const tunjTrans = Number(document.getElementById('karyawanTransport').value || 0);

      if (!nama) {
        alert('Nama karyawan wajib diisi.');
        return;
      }

      const btn = formTambah.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
      }
      try {
        const res = await fetch(BASE + '/api/admin/karyawan', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF
          },
          body: JSON.stringify({
            nama,
            no_hp: noHp,
            gaji_pokok: gajiPokok,
            tunjangan_transport: tunjTrans
          })
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
          alert(json.message || 'Gagal menambahkan karyawan');
          return;
        }
        formTambah.reset();
        document.getElementById('karyawanGajiPokok').value = '2500000';
        document.getElementById('karyawanTransport').value = '200000';
        await muatGaji();
      } catch (err) {
        alert('Koneksi ke server bermasalah.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.textContent = 'Tambah Karyawan';
        }
      }
    });
  }

  const formEdit = document.getElementById('formEditKaryawan');
  if (formEdit) {
    formEdit.addEventListener('submit', async function (e) {
      e.preventDefault();
      const id = document.getElementById('editId').value;
      const payload = {
        nama: document.getElementById('editNama').value.trim(),
        no_hp: document.getElementById('editHp').value.trim(),
        gaji_pokok: Number(document.getElementById('editGajiPokok').value || 0),
        tunjangan_transport: Number(document.getElementById('editTransport').value || 0),
        aktif: 1
      };

      const res = await fetch(BASE + `/api/admin/karyawan/${encodeURIComponent(id)}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify(payload)
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal memperbarui karyawan');
        return;
      }
      closeModal('modalEditKaryawan');
      await muatGaji();
    });
  }

  const btnNonaktif = document.getElementById('btnNonaktifKaryawan');
  if (btnNonaktif) {
    btnNonaktif.addEventListener('click', async function () {
      const id = document.getElementById('editId').value;
      if (!confirm('Nonaktifkan karyawan ini? Riwayat tugas & slip gaji tetap tersimpan.')) return;
      const payload = {
        nama: document.getElementById('editNama').value.trim(),
        no_hp: document.getElementById('editHp').value.trim(),
        gaji_pokok: Number(document.getElementById('editGajiPokok').value || 0),
        tunjangan_transport: Number(document.getElementById('editTransport').value || 0),
        aktif: 0
      };
      const res = await fetch(BASE + `/api/admin/karyawan/${encodeURIComponent(id)}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify(payload)
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal menonaktifkan karyawan');
        return;
      }
      closeModal('modalEditKaryawan');
      await muatGaji();
    });
  }

  const formPotongan = document.getElementById('formPotongan');
  if (formPotongan) {
    formPotongan.addEventListener('submit', async function (e) {
      e.preventDefault();
      const id = document.getElementById('potonganKaryawanId').value;
      const res = await fetch(BASE + `/api/admin/karyawan-gaji/${encodeURIComponent(id)}/potongan`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({
          periode: getPeriodeParam(),
          jenis: document.getElementById('potonganJenis').value,
          jumlah: Number(document.getElementById('potonganJumlah').value || 0),
          keterangan: document.getElementById('potonganKet').value.trim()
        })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal menyimpan potongan');
        return;
      }
      formPotongan.reset();
      closeModal('modalPotongan');
      await muatGaji();
    });
  }

  document.addEventListener('click', async function (e) {
    const closeBtn = e.target.closest('[data-close-modal]');
    if (closeBtn) {
      closeModal(closeBtn.getAttribute('data-close-modal'));
      return;
    }

    const editBtn = e.target.closest('[data-edit]');
    if (editBtn) {
      const k = daftarItems.find(item => String(item.id) === editBtn.getAttribute('data-edit'));
      if (!k) return;
      document.getElementById('editId').value = k.id;
      document.getElementById('editNama').value = k.nama || '';
      document.getElementById('editHp').value = k.no_hp || '';
      document.getElementById('editGajiPokok').value = Number(k.gaji_pokok) || 0;
      document.getElementById('editTransport').value = Number(k.tunjangan_transport) || 0;
      openModal('modalEditKaryawan');
      return;
    }

    const potBtn = e.target.closest('[data-potongan]');
    if (potBtn) {
      const k = daftarItems.find(item => String(item.id) === potBtn.getAttribute('data-potongan'));
      if (!k) return;
      document.getElementById('potonganKaryawanId').value = k.id;
      document.getElementById('potonganNama').textContent = k.nama || '';
      openModal('modalPotongan');
      return;
    }

    const btn = e.target.closest('[data-pay]');
    if (!btn) return;
    const id = btn.getAttribute('data-pay');
    if (!id) return;

    btn.disabled = true;
    btn.textContent = 'Memproses...';
    try {
      const res = await fetch(BASE + `/api/admin/karyawan-gaji/${encodeURIComponent(id)}/bayar`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': CSRF
        },
        body: JSON.stringify({ periode: getPeriodeParam() })
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        alert(json.message || 'Gagal mengirim gaji');
        btn.disabled = false;
        btn.textContent = 'Kirim Gaji';
        return;
      }
      await muatGaji();
    } catch (err) {
      alert('Koneksi ke server bermasalah.');
      btn.disabled = false;
      btn.textContent = 'Kirim Gaji';
    }
  });

  muatGaji();
})();
