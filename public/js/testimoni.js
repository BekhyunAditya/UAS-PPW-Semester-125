/**
 * testimoni.js — Halaman Buat Testimoni
 */
(function () {
  'use strict';

  const items = [
    {
      nama: 'Dagruel Manulo',
      kota: 'Sydney, Australia',
      judul: 'Pelayanan cepat dan hasilnya sangat bersih',
      pesan: 'Tim Kleanly datang tepat waktu dan membersihkan seluruh ruangan dengan sangat teliti.'
    }
  ];

  const form = document.getElementById('testimoniForm');
  const list = document.getElementById('testimoniList');
  const status = document.getElementById('tStatus');

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  function render() {
    if (!list) return;
    list.innerHTML = items.map(item => `
      <article class="testimoni-card">
        <h4>${escapeHtml(item.judul)}</h4>
        <p>${escapeHtml(item.pesan)}</p>
        <div class="testimoni-author">${escapeHtml(item.nama)} — ${escapeHtml(item.kota)}</div>
      </article>
    `).join('');
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const nama = document.getElementById('tNama').value.trim();
      const kota = document.getElementById('tKota').value.trim();
      const judul = document.getElementById('tJudul').value.trim();
      const pesan = document.getElementById('tPesan').value.trim();
      if (!nama || !kota || !judul || !pesan) return;

      items.unshift({ nama, kota, judul, pesan });
      render();
      form.reset();
      if (status) {
        status.textContent = 'Testimoni berhasil ditambahkan!';
        setTimeout(() => { status.textContent = ''; }, 3000);
      }
    });
  }

  render();
})();
