document.addEventListener('DOMContentLoaded', () => {
  const menuToggle = document.getElementById('menuToggle');
  const navLinks = document.querySelector('.nav-links');

  if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', () => navLinks.classList.toggle('active'));
  }

  const modal = document.getElementById('infoModal');
  const modalClose = document.getElementById('modalClose');
  const modalBackdrop = document.getElementById('modalBackdrop');
  const modalActionBtn = document.getElementById('modalActionBtn');

  const closeModal = () => modal?.classList.remove('active');
  modalClose?.addEventListener('click', closeModal);
  modalBackdrop?.addEventListener('click', closeModal);
  modalActionBtn?.addEventListener('click', closeModal);

  document.querySelectorAll('.btn-daftar').forEach(btn => {
    btn.addEventListener('click', () => modal?.classList.add('active'));
  });
});
