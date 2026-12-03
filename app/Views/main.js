/**
 * Kleanly - Interactive Script
 * Clean, readable vanilla JavaScript with minimal animations
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Menu Toggle
  const menuToggle = document.getElementById('menuToggle');
  const navLinks = document.querySelector('.nav-links');

  if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', () => {
      navLinks.classList.toggle('active');
    });

    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('active');
      });
    });
  }

  // 2. Active Nav Highlighting on Scroll
  const sections = document.querySelectorAll('section[id]');
  const navItems = document.querySelectorAll('.nav-links .nav-item');

  window.addEventListener('scroll', () => {
    let current = '';
    const scrollY = window.pageYOffset;

    sections.forEach(section => {
      const sectionHeight = section.offsetHeight;
      const sectionTop = section.offsetTop - 120;
      if (scrollY >= sectionTop && scrollY < sectionTop + sectionHeight) {
        current = section.getAttribute('id');
      }
    });

    navItems.forEach(item => {
      item.classList.remove('active');
      if (item.getAttribute('href') === `#${current}`) {
        item.classList.add('active');
      }
    });
  });

  // 3. Modal Dialog functionality
  const modal = document.getElementById('infoModal');
  const modalTitle = document.getElementById('modalTitle');
  const modalBody = document.getElementById('modalBody');
  const modalClose = document.getElementById('modalClose');
  const modalBackdrop = document.getElementById('modalBackdrop');
  const modalActionBtn = document.getElementById('modalActionBtn');

  function openModal(title, message) {
    if (!modal) return;
    modalTitle.textContent = title;
    modalBody.innerHTML = `<p>${message}</p>`;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (modalClose) modalClose.addEventListener('click', closeModal);
  if (modalBackdrop) modalBackdrop.addEventListener('click', closeModal);
  if (modalActionBtn) modalActionBtn.addEventListener('click', closeModal);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && modal.classList.contains('active')) {
      closeModal();
    }
  });

  // 4. Booking Buttons Trigger
  const bookingButtons = document.querySelectorAll('a[href="#booking"], .btn-nav-booking');
  bookingButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal(
        'Booking Layanan Kleanly',
        'Terima kasih telah memilih Kleanly! Sistem booking online kami siap melayani penjadwalan pembersihan rumah Anda. Silakan hubungi customer service kami atau unduh aplikasi Kleanly.'
      );
    });
  });

  // 5. Voucher Action Trigger
  const voucherBtn = document.querySelector('.voucher-action-card');
  if (voucherBtn) {
    voucherBtn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal(
        'Voucher Kleanly Anda',
        '🎉 Anda memiliki voucher potongan <strong>20% untuk Deep Cleaning</strong> dan voucher <strong>Gratis Fogging Disinfektan</strong> yang aktif!'
      );
    });
  }

  // 6. Location Buttons Trigger
  const locationButtons = document.querySelectorAll('.btn-location');
  locationButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const location = btn.dataset.location || 'Wilayah Kami';
      openModal(
        'Lokasi & Area Operasional',
        `Kleanly melayani seluruh area <strong>${location}</strong> dengan armada terdekat kami. Tim pembersih profesional kami dapat tiba dalam waktu 30-45 menit.`
      );
    });
  });
});
