/**
 * testimoni.js — Halaman Testimoni Pelanggan (terhubung ke /api/testimoni & tabel `ulasan`).
 */
(function () {
  'use strict';

  const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const form = document.getElementById('testimoniForm');
  const list = document.getElementById('testimoniList');
  const statusEl = document.getElementById('tStatus');
  const pesananSelect = document.getElementById('tPesanan');
  const submitBtn = document.getElementById('tSubmitBtn');

  function esc(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function renderStars(n) {
    const r = Math.max(1, Math.min(5, Number(n) || 5));
    return '★'.repeat(r) + '☆'.repeat(5 - r);
  }

  function parseKomentar(komentar) {
    const raw = String(komentar || '').trim();
    const lines = raw.split('\n');
    const judul = lines[0] || 'Ulasan Pelanggan';
    const pesan = lines.slice(1).join('\n').trim() || raw;
    return { judul, pesan };
  }

  function renderList(items) {
    if (!list) return;
    if (!items || !items.length) {
      list.innerHTML = '<p style="color:#64748b;font-size:14px;">Belum ada testimoni pelanggan.</p>';
      return;
    }

    list.innerHTML = items.map(item => {
      const { judul, pesan } = parseKomentar(item.komentar);
      const layanan = item.layanan_nama ? ` • ${esc(item.layanan_nama)}` : '';
      return `
        <article class="testimoni-card">
          <div style="color:#f59e0b;font-size:15px;letter-spacing:1px;margin-bottom:6px;">${renderStars(item.rating)}</div>
          <h4>${esc(judul)}</h4>
          <p>${esc(pesan)}</p>
          <div class="testimoni-author">${esc(item.nama_pelanggan || 'Pelanggan')}${layanan}</div>
        </article>
      `;
    }).join('');
  }

  function renderPesananOptions(pesananSiap) {
    if (!pesananSelect) return;
    if (!pesananSiap || !pesananSiap.length) {
      pesananSelect.innerHTML = '<option value="">Belum ada pesanan yang siap diulas</option>';
      pesananSelect.disabled = true;
      if (submitBtn) submitBtn.disabled = true;
      return;
    }
    pesananSelect.disabled = false;
    if (submitBtn) submitBtn.disabled = false;
    pesananSelect.innerHTML = '<option value="">-- Pilih Pesanan --</option>' +
      pesananSiap.map(p => `<option value="${p.id}">${esc(p.kode)} — ${esc(p.layanan_nama || 'Layanan')} (${esc(p.tanggal)})</option>`).join('');
    const targetPesanan = new URLSearchParams(window.location.search).get('pesanan');
    if (targetPesanan && pesananSiap.some(p => String(p.id) === String(targetPesanan))) {
      pesananSelect.value = String(targetPesanan);
    }
  }

  async function muatTestimoni() {
    try {
      const res = await fetch(BASE + '/api/testimoni', { credentials: 'same-origin' });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal memuat testimoni');
      }
      const d = json.data || {};
      renderList(d.items || []);
      renderPesananOptions(d.pesanan_siap || []);
    } catch (err) {
      if (list) list.innerHTML = `<p style="color:#dc2626;font-size:14px;">${esc(err.message || 'Gagal memuat testimoni.')}</p>`;
    }
  }

  if (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const pesanan_id = Number(pesananSelect?.value || 0);
      const rating = Number(document.getElementById('tRating')?.value || 5);
      const kota = document.getElementById('tKota')?.value.trim() || '';
      const judul = document.getElementById('tJudul')?.value.trim() || '';
      const pesan = document.getElementById('tPesan')?.value.trim() || '';

      if (!pesanan_id || !judul || !pesan) {
        alert('Pilih pesanan serta isi judul dan pesan testimoni.');
        return;
      }

      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await fetch(BASE + '/api/testimoni', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF
          },
          body: JSON.stringify({ pesanan_id, rating, kota, judul, pesan })
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) {
          alert(json.message || 'Gagal menyimpan testimoni');
          if (submitBtn) submitBtn.disabled = false;
          return;
        }
        form.reset();
        if (statusEl) {
          statusEl.textContent = 'Testimoni berhasil disimpan!';
          setTimeout(() => { statusEl.textContent = ''; }, 3000);
        }
        await muatTestimoni();
      } catch (err) {
        alert('Koneksi ke server bermasalah.');
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  muatTestimoni();
})();
