// Sidebar (tablet/mobile)
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
const hamburger = document.getElementById('hamburger');

function toggleMenu(open) {
  sidebar.classList.toggle('open', open);
  overlay.classList.toggle('show', open);
  hamburger.setAttribute('aria-expanded', open);
}
hamburger.addEventListener('click', () => toggleMenu(!sidebar.classList.contains('open')));
overlay.addEventListener('click', () => toggleMenu(false));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggleMenu(false); });

// Filter dikerjakan server (GET ?page=data_peserta&id_seminar=..&status=..),
// jadi cukup kirim form otomatis saat dropdown berubah.
document.querySelectorAll('.filters select').forEach((sel) => {
  sel.addEventListener('change', () => sel.form.submit());
});
